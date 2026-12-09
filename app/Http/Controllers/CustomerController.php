<?php

namespace App\Http\Controllers;
use App\Stove;
use App\User;
use App\TransactionDetail;
use Illuminate\Http\Request;
use App\Client;
use App\ClientContractAttachment;
use App\Center;
use App\DmsArea;
use App\DmsAreaGeographicCoverage;
use RealRashid\SweetAlert\Facades\Alert;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    //
    public function index(Request $request)
    {   
        $activeCustomers = Client::where('status', 'Active')->count();
        $inactiveCustomers = Client::where('status', 'Inactive')->count();

        $centers = Center::get();
        $areas = $this->salesTerritoryOptions();
        $mfis = $this->mfiOptions();
        $stoves = Stove::where('client_id',null)->get();
        return view('customers',
            array(
                'stoves' => $stoves,
                'centers' => $centers,
                'areas' => $areas,
                'mfis' => $mfis,
                'activeCustomers' => $activeCustomers,
                'inactiveCustomers' => $inactiveCustomers
            )
        );
    }

    public function datatable(Request $request)
    {
        $pointTotals = \App\TransactionDetail::query()
            ->select('client_id', DB::raw('COALESCE(SUM(points_client), 0) as total_points'))
            ->whereNotNull('client_id')
            ->groupBy('client_id');

        $query = Client::query()
            ->with('serial')
            ->leftJoinSub($pointTotals, 'customer_point_totals', function ($join) {
                $join->on('customer_point_totals.client_id', '=', 'clients.id');
            })
            ->select('clients.*', 'customer_point_totals.total_points');

        if (in_array($request->input('status'), ['Active', 'Inactive'], true)) {
            $query->where('clients.status', $request->input('status'));
        }

        return \Yajra\DataTables\Facades\DataTables::eloquent($query)
            ->addColumn('reference', function ($customer) {
                return '<span class="customer-reference">' . e($customer->client_reference ?: '—') . '</span>';
            })
            ->addColumn('customer_name', function ($customer) {
                return '<a class="customer-name" href="' . route('client.view', $customer->id) . '">' . e(strtoupper($customer->name)) . '</a>';
            })
            ->addColumn('serial_number', function ($customer) {
                return e(optional($customer->serial)->serial_number ?: '—');
            })
            ->editColumn('number', function ($customer) {
                return e($customer->number ?: '—');
            })
            ->editColumn('email_address', function ($customer) {
                return e(strtoupper($customer->email_address ?: '—'));
            })
            ->addColumn('address', function ($customer) {
                $address = implode(', ', array_filter([
                    $customer->street_address,
                    $customer->location_barangay,
                    $customer->location_city,
                    $customer->location_province,
                ]));

                return e(strtoupper(trim($address . ' ' . $customer->postal_code) ?: '—'));
            })
            ->addColumn('points', function ($customer) {
                return number_format((float) $customer->total_points, 0);
            })
            ->editColumn('center', function ($customer) {
                return e(strtoupper($customer->center ?: '—'));
            })
            ->editColumn('spo', function ($customer) {
                return e(strtoupper($customer->spo ?: '—'));
            })
            ->addColumn('status_badge', function ($customer) {
                $class = $customer->status === 'Active' ? 'active' : 'inactive';

                return '<span class="customer-status-pill ' . $class . '">' . e($customer->status) . '</span>';
            })
            ->rawColumns(['reference', 'customer_name', 'status_badge'])
            ->toJson();
    }
    public function view(Request $request,$id)
    {
        $transactions = TransactionDetail::where('client_id',$id)->orderBy('id','desc')->get();
        $customer = Client::with(['user', 'serial', 'contractAttachments'])->findOrfail($id);
        $centers = Center::get();
        $areas = $this->salesTerritoryOptions();
        $mfis = $this->mfiOptions();
        $stoves = Stove::whereNull('client_id')
            ->orWhere('client_id', $customer->id)
            ->get();

        return view('customer',
            array(
                'customer' => $customer,
                'transactions' => $transactions,
                'centers' => $centers,
                'areas' => $areas,
                'mfis' => $mfis,
                'stoves' => $stoves,
                
            )
        );
    }
    public function show(Request $request)
    {
        return view('customer-dashboard');
    }

    public function territoriesForLocation(Request $request)
    {
        $location = [
            'region' => trim((string) $request->input('region')),
            'province' => trim((string) $request->input('province')),
            'city' => trim((string) $request->input('city')),
            'barangay' => trim((string) $request->input('barangay')),
        ];

        if (in_array('', $location, true)) {
            return response()->json(['ready' => false, 'territories' => []]);
        }

        $territories = DmsAreaGeographicCoverage::with('area.areaAd.distributor')
            ->get()
            ->filter(function ($coverage) use ($location) {
                return $this->sameLocation($coverage->region, $location['region'])
                    && $this->sameLocation($coverage->province, $location['province'])
                    && $this->sameLocation($coverage->city_municipality, $location['city'])
                    && $this->sameLocation($coverage->barangay, $location['barangay']);
            })
            ->map(function ($coverage) {
                $area = $coverage->area;

                return [
                    'name' => $area ? $area->name : null,
                    'owner' => optional(optional(optional($area)->areaAd)->distributor)->name ?: 'No User',
                ];
            })
            ->filter(function ($area) {
                return !empty($area['name']);
            })
            ->unique('name')
            ->values();

        return response()->json([
            'ready' => true,
            'territories' => $territories,
        ]);
    }
    public function newCustomer(Request $request)
    {
        $stoves = Stove::where('client_id',null)->get();
        $areas = $this->salesTerritoryOptions();
        $mfis = $this->mfiOptions();
        return view('new-customer',
            array(
                'stoves' => $stoves,
                'areas' => $areas,
                'mfis' => $mfis
            )
        );
    }

    public function saveCustomer(Request $request)
    {
        $request->validate([
            'area' => 'required|string|max:255',
            'mfi' => 'required|string|max:100|exists:dms.mfis,name',
        ]);
        abort_unless(\App\Support\MfiAccess::allows($request->mfi), 403, 'You do not have access to this MFI.');

        $fullName = trim(collect([
            $request->first_name,
            $request->middle_name,
            $request->last_name,
        ])->filter()->implode(' '));

        // The current users table keeps a single name column. The standalone
        // customer form submits `name`, while the modal submits split fields.
        $fullName = $fullName ?: trim((string) $request->name);

        $user = new User;
        $user->name = $fullName;
        $user->email = $request->email_address;
        $user->role = 'Client';
        $user->password = bcrypt('12345678');
        $user->save();

        // Generate Client Reference
        $latestClient = Client::withoutGlobalScope('assigned_mfis')->orderBy('id', 'desc')->first();

        if ($latestClient && $latestClient->client_reference) {
            $number = intval(substr($latestClient->client_reference, 3)) + 1;
        } else {
            $number = 1;
        }

        $client_reference = 'PRC' . str_pad($number, 5, '0', STR_PAD_LEFT);

        $customer = new Client;
        $customer->client_reference = $client_reference;
        $customer->user_id = $user->id;
        $customer->name = $fullName;
        $customer->email_address = $request->email_address;
        $customer->number = $request->phone_number;
        $customer->facebook = $request->facebook;
        $customer->address = $request->address;
        $customer->serial_number = $request->serial_number;
        $customer->location_region = $request->location_region;
        $customer->location_province = $request->location_province;
        $customer->location_city = $request->location_city;
        $customer->location_barangay = $request->location_barangay;
        $customer->postal_code = $request->postal_code;
        $customer->street_address = $request->street_address;
        $customer->spo = $request->spo;
        $customer->center = $request->center;
        $customer->mfi = $request->mfi;
        $customer->area = $request->area;
        $customer->status = $request->status;
        if (Schema::hasColumn('clients', 'latitude')) {
            $customer->latitude = $request->latitude;
        }
        if (Schema::hasColumn('clients', 'longitude')) {
            $customer->longitude = $request->longitude;
        }
        $customer->save();

        $serial_number = Stove::findOrfail($request->serial_number);
        $serial_number->client_id = $customer->id;
        $serial_number->save();


        Alert::success('Successfully encoded')->persistent('Dismiss');
        return redirect('view-client/' . $customer->id);
    }

    public function update(Request $request, $id)
    {
        $customer = Client::findOrFail($id);
        $emailRule = Rule::unique('users', 'email');
        if ($customer->user_id) {
            $emailRule->ignore($customer->user_id);
        }

        $request->validate([
            'area' => 'required|string|max:255',
            'mfi' => 'required|string|max:100|exists:dms.mfis,name',
            'email_address' => ['nullable', 'email', 'max:255', $emailRule],
            'status' => 'required|in:Active,Inactive',
        ]);
        abort_unless(\App\Support\MfiAccess::allows($request->mfi), 403, 'You do not have access to this MFI.');

        $fullName = trim(collect([
            $request->first_name,
            $request->middle_name,
            $request->last_name,
        ])->filter()->implode(' '));
        $fullName = $fullName ?: trim((string) $request->name);

        DB::transaction(function () use ($request, $customer, $fullName) {
            $newSerialId = $request->serial_number;
            if ($newSerialId && (int) $newSerialId !== (int) $customer->serial_number) {
                if ($customer->serial_number) {
                    $oldSerial = Stove::find($customer->serial_number);
                    if ($oldSerial && (int) $oldSerial->client_id === (int) $customer->id) {
                        $oldSerial->client_id = null;
                        $oldSerial->save();
                    }
                }

                $newSerial = Stove::findOrFail($newSerialId);
                $newSerial->client_id = $customer->id;
                $newSerial->save();
                $customer->serial_number = $newSerialId;
            }

            $customer->name = $fullName ?: $customer->name;
            if ($request->filled('email_address')) {
                $customer->email_address = $request->email_address;
            }
            $customer->number = $request->number;
            $customer->facebook = $request->facebook;
            $customer->address = $request->address;
            $customer->location_region = $request->location_region;
            $customer->location_province = $request->location_province;
            $customer->location_city = $request->location_city;
            $customer->location_barangay = $request->location_barangay;
            $customer->postal_code = $request->postal_code;
            $customer->street_address = $request->street_address;
            $customer->spo = $request->spo;
            $customer->center = $request->center;
            $customer->mfi = $request->mfi;
            $customer->area = $request->area;
            $customer->status = $request->status;
            if (Schema::hasColumn('clients', 'latitude')) {
                $customer->latitude = $request->latitude;
            }
            if (Schema::hasColumn('clients', 'longitude')) {
                $customer->longitude = $request->longitude;
            }
            $customer->save();

            if ($customer->user_id) {
                $userUpdate = [
                    'name' => $customer->name,
                ];
                if ($request->filled('email_address')) {
                    $userUpdate['email'] = $request->email_address;
                }
                if (Schema::hasColumn('users', 'status')) {
                    $userUpdate['status'] = $customer->status;
                }
                User::where('id', $customer->user_id)->update($userUpdate);
            }
        });

        Alert::success('Success', 'Customer updated successfully!')->persistent('Dismiss');
        return redirect()->back();
    }
    
    public function changeAvatar(Request $request, $id)
    {
        $customer = Client::findOrfail($id);
        
        $imageData = $request->image_data;
        
        if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $matches)) {
            $imageType = $matches[1];
            $imageData = substr($imageData, strpos($imageData, ',') + 1);
        } else {
            Alert::error('Invalid image format')->persistent('Dismiss');
            return back();
        }
        
        $imageData = base64_decode($imageData);
        
        if ($imageData === false) {
            Alert::error('Failed to decode image')->persistent('Dismiss');
            return back();
        }
        
        $directory = public_path('avatar-client');
        if (!file_exists($directory)) {
            mkdir($directory, 0755, true);
        }
        
        $fileName = 'avatar_' . $customer->id . '_' . time() . '.png';
        $filePath = $directory . '/' . $fileName;
        
        if (file_put_contents($filePath, $imageData)) {
            if ($customer->avatar && 
                $customer->avatar !== url('design/assets/images/profile/user-1.png') && 
                file_exists(public_path(str_replace(url('/'), '', $customer->avatar)))) {
                unlink(public_path(str_replace(url('/'), '', $customer->avatar)));
            }
            
            $customer->avatar = 'avatar-client/' . $fileName;
            $customer->save();
            
            Alert::success('Successfully Uploaded')->persistent('Dismiss');
        } else {
            Alert::error('Failed to save image')->persistent('Dismiss');
        }
        
        return back();
    }
    public function uploadValidId(Request $request,$id)
    {
        // dd($request->all());
        $customer = Client::findOrfail($id);
        $customer->valid_id = $request->valid_id_type;
        $customer->valid_id_number = $request->id_number;

        $attachment = $request->file('id_file');
        $original_name = $attachment->getClientOriginalName();
        $name = time().'_'.$attachment->getClientOriginalName();
        $attachment->move(public_path().'/valid_ids/', $name);
        $file_name = '/valid_ids/'.$name;

        $customer->valid_file = $file_name;
        $customer->save();

        Alert::success('Successfully Uploaded')->persistent('Dismiss');
        return back();
    }
    public function contractSign(Request $request,$id)
    {
        // dd($request->all());

        $customer = Client::findOrfail($id);

        $attachment = $request->file('contract_signature');
        $original_name = $attachment->getClientOriginalName();
        $name = time().'_'.$attachment->getClientOriginalName();
        $attachment->move(public_path().'/signatures/', $name);
        $file_name = '/signatures/'.$name;
        $customer->signature = $file_name;

        $customer->save();

        Alert::success('Successfully Uploaded')->persistent('Dismiss');
       return redirect()->to('view-client/' . $customer->id);
    }

    public function uploadContractAttachments(Request $request, $id)
    {
        $request->validate([
            'attachments' => 'required|array|max:10',
            'attachments.*' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
        ]);

        $customer = Client::findOrFail($id);
        if (!empty($customer->signature) || $customer->contractAttachments()->exists()) {
            return redirect()->to('view-client/' . $customer->id)->withErrors([
                'attachments' => 'Attachments cannot be added after the contract is marked signed.',
            ]);
        }

        $directory = 'uploads/customer-contract-attachments';
        $absoluteDirectory = public_path($directory);
        if (!File::isDirectory($absoluteDirectory)) {
            File::makeDirectory($absoluteDirectory, 0755, true);
        }

        foreach ($request->file('attachments', []) as $file) {
            $originalName = basename($file->getClientOriginalName());
            $extension = strtolower($file->getClientOriginalExtension());
            $mimeType = $file->getClientMimeType();
            $fileSize = (int) $file->getSize();
            $storedName = str_random(40) . ($extension ? '.' . $extension : '');
            $file->move($absoluteDirectory, $storedName);

            $customer->contractAttachments()->create([
                'original_name' => $originalName,
                'file_path' => $directory . '/' . $storedName,
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
                'uploaded_by' => auth()->id(),
            ]);
        }

        Alert::success('Uploaded', 'Contract attachments uploaded successfully.')->persistent('Dismiss');
        return redirect()->to('view-client/' . $customer->id);
    }

    public function downloadContractAttachment($id, $attachmentId)
    {
        $attachment = ClientContractAttachment::where('client_id', $id)->findOrFail($attachmentId);
        $path = public_path($attachment->file_path);
        abort_unless(is_file($path), 404);

        return response()->download($path, $attachment->original_name);
    }

    public function replaceContractAttachment(Request $request, $id, $attachmentId)
    {
        $request->validate([
            'attachment' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
        ]);

        $customer = Client::findOrFail($id);
        $attachment = $customer->contractAttachments()->findOrFail($attachmentId);
        $file = $request->file('attachment');
        $directory = 'uploads/customer-contract-attachments';
        $absoluteDirectory = public_path($directory);

        if (!File::isDirectory($absoluteDirectory)) {
            File::makeDirectory($absoluteDirectory, 0755, true);
        }

        $originalName = basename($file->getClientOriginalName());
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getClientMimeType();
        $fileSize = (int) $file->getSize();
        $storedName = str_random(40) . ($extension ? '.' . $extension : '');
        $file->move($absoluteDirectory, $storedName);

        $oldPath = public_path($attachment->file_path);
        $attachment->update([
            'original_name' => $originalName,
            'file_path' => $directory . '/' . $storedName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'uploaded_by' => auth()->id(),
        ]);

        $resolvedDirectory = realpath($absoluteDirectory);
        $resolvedOldPath = realpath($oldPath);
        if ($resolvedDirectory && $resolvedOldPath && strpos($resolvedOldPath, $resolvedDirectory . DIRECTORY_SEPARATOR) === 0) {
            File::delete($resolvedOldPath);
        }

        Alert::success('Updated', 'Contract attachment replaced successfully.')->persistent('Dismiss');
        return redirect()->to('view-client/' . $customer->id);
    }

    public function viewContractAttachment($id, $attachmentId)
    {
        $attachment = ClientContractAttachment::where('client_id', $id)->findOrFail($attachmentId);
        $path = public_path($attachment->file_path);
        abort_unless(is_file($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            return response()->download($path, $attachment->original_name);
        }

        $headers = [
            'Content-Type' => mime_content_type($path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ];

        return response()->file($path, $headers);
    }

  public function getUser($id)
{
   $serials = Stove::where('serial_number', 'like', '%' . $id . '%')->first();
   if($serials)
   {
   $client = Client::findOrfail($serials->client_id);
    $user = User::find($client->user_id);

    if ($user) {
        return response()->json([
            'success' => true,
            'user' => [
                'id' => $client->id,
                'name' => $user->name
            ]
        ]);
    } else {
        return response()->json(['success' => false], 404);
    }
       }
       else

       {
         return response()->json(['success' => false], 404);
       }
       
}
    public function sign($id)
    {
        $customer = Client::findOrfail($id);

        return view('signature',
        array(
        'customer' => $customer
        ));
    }

    public function regions()
    {
        try {
            return response()->json($this->psgcGet('regions'));
        } catch (\Exception $e) {
            return response()->json([], 500);
        }
    }

    public function provinces($region)
    {
        try {
            $regionCode = $this->resolvePsgcCode('regions', $region);

            return response()->json($this->psgcGet("regions/{$regionCode}/provinces"));
        } catch (\Exception $e) {
            return response()->json([], 500);
        }
    }

    public function regionCities($region)
    {
        try {
            $regionCode = $this->resolvePsgcCode('regions', $region);

            return response()->json($this->psgcGet("regions/{$regionCode}/cities-municipalities"));
        } catch (\Exception $e) {
            return response()->json([], 500);
        }
    }

    public function cities($province)
    {
        try {
            $provinceCode = $this->resolvePsgcCode('provinces', $province);

            return response()->json($this->psgcGet("provinces/{$provinceCode}/cities-municipalities"));
        } catch (\Exception $e) {
            return response()->json([], 500);
        }
    }

    public function barangays($city)
    {
        try {
            $cityCode = $this->resolvePsgcCode('cities-municipalities', $city);

            return response()->json($this->psgcGet("cities-municipalities/{$cityCode}/barangays"));
        } catch (\Exception $e) {
            return response()->json([], 500);
        }
    }

    private function psgcGet($path)
    {
        $client = new GuzzleClient([
            'base_uri' => 'https://psgc.cloud/api/',
            'timeout' => 10,
        ]);

        $response = $client->get($path);

        return json_decode($response->getBody()->getContents(), true);
    }

    private function resolvePsgcCode($endpoint, $value)
    {
        if (preg_match('/^\d+$/', $value)) {
            return $value;
        }

        $normalize = function ($text) {
            $text = preg_replace('/\s+/', ' ', trim((string) $text));
            $text = preg_replace('/^(city|municipality)\s+of\s+/i', '', $text);

            return mb_strtolower($text);
        };

        $normalizedValue = $normalize($value);
        $items = $this->psgcGet($endpoint);
        $match = collect($items)->first(function ($item) use ($normalizedValue, $normalize) {
            return $normalize($item['name'] ?? '') === $normalizedValue;
        });

        return $match['code'] ?? $value;
    }

    private function salesTerritoryOptions()
    {
        return DmsArea::with('areaAd.distributor')
            ->whereNotNull('name')
            ->orderBy('name')
            ->get();
    }

    private function mfiOptions()
    {
        if (!Schema::connection('dms')->hasTable('mfis')) {
            return collect();
        }

        return \App\Support\MfiAccess::options(DB::connection('dms')->table('mfis'))
            ->whereNotNull('name')
            ->orderBy('name')
            ->pluck('name');
    }

    private function sameLocation($first, $second)
    {
        return $this->normalizeLocationValue($first) === $this->normalizeLocationValue($second);
    }

    private function normalizeLocationValue($value)
    {
        $value = preg_replace('/\s+/', ' ', trim((string) $value));
        $value = preg_replace('/^(city|municipality)\s+of\s+/i', '', $value);

        return mb_strtolower($value);
    }
}
