<?php

namespace App\Http\Controllers;
use App\Transaction;
use App\Dealer;
use App\OrderDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use App\Client;
use Illuminate\Support\Collection;
use App\TransactionDetail;
use Illuminate\Http\Request;
use App\Product;
use App\InventoryTransfer;
use App\User;
use App\RedeemedHistory;
use App\AdPurchaseOrderItem;
use App\AdPurchaseOrder;
use App\Voucher;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request)
    {
        $dealer = "";
        $customer = "";
        $user = auth()->user();
        $role = $user->role;
        
        $requestedYear = $request->get('year', Carbon::now()->year);
        $selectedYear = is_numeric($requestedYear) && (int) $requestedYear >= 1900 && (int) $requestedYear <= Carbon::now()->year + 1
            ? (int) $requestedYear
            : Carbon::now()->year;
        $requestedMonth = $request->get('month');
        $selectedMonth = is_numeric($requestedMonth) && (int) $requestedMonth >= 1 && (int) $requestedMonth <= 12
            ? (int) $requestedMonth
            : null;
        $viewType = $selectedMonth ? 'monthly' : 'yearly';
        $periodStart = Carbon::create($selectedYear, $selectedMonth ?: 1, 1)->startOfMonth();
        $periodEnd = $selectedMonth
            ? $periodStart->copy()->endOfMonth()
            : Carbon::create($selectedYear, 12, 31)->endOfDay();
        if ($periodEnd->gt(Carbon::now())) {
            $periodEnd = Carbon::now()->endOfDay();
        }

        $applyPeriod = function ($query) use ($selectedYear, $selectedMonth) {
            $query->whereYear('created_at', $selectedYear);
            if ($selectedMonth) {
                $query->whereMonth('created_at', $selectedMonth);
            }

            return $query;
        };

        $adUser = optional($user->ad)->id;
        $pendingOrdersCount = $applyPeriod(OrderDetail::where('ad_id', $adUser))
            ->where('status', 'Pending')
            ->count();

        $transactionDetailsQuery = $applyPeriod(TransactionDetail::with(['customer', 'dealer']))->latest('id');
        if ($role === 'Dealer') {
            $dealer = Dealer::where('user_id', $user->id)->first();
            $transactionDetailsQuery->where('dealer_id', $user->id);
            $dealerAvailablePoints = (float) $applyPeriod(TransactionDetail::where('dealer_id', $user->id))->sum('points_dealer')
                - abs((float) RedeemedHistory::where('user_id', $user->id)->sum('points_amount'));
        } elseif ($role === 'Client') {
            $customer = Client::where('user_id', $user->id)->first();
            $transactionDetailsQuery->where('client_id', optional($customer)->id ?: 0);
            $customerAvailablePoints = (float) $applyPeriod(TransactionDetail::where('client_id', optional($customer)->id ?: 0))->sum('points_client')
                - abs((float) RedeemedHistory::where('user_id', $user->id)->sum('points_amount'));
        }
        $transactions_details = $transactionDetailsQuery->limit(50)->get();

        $total_sales = (float) $applyPeriod(TransactionDetail::query())->selectRaw('COALESCE(SUM(price * qty), 0) as total')->value('total');
        $totalProductsSold = (float) $applyPeriod(TransactionDetail::query())->sum('qty');
        $customerCount = Client::whereHas('transactions', function ($query) use ($applyPeriod) {
            $applyPeriod($query);
        })->count();
        $totalDealers = $applyPeriod(TransactionDetail::whereNotNull('dealer_id'))
            ->distinct()
            ->count('dealer_id');

        // Get chart data based on view type
        if ($viewType === 'monthly') {
            $chartData = $this->getDailyData($selectedYear, $selectedMonth);
        } else {
            $chartData = $this->getMonthlyData($selectedYear);
        }
        
        $categories = $chartData['categories'];
        $qty = $chartData['qty'];

        // Get available years and months for dropdowns
        $availableYears = $this->getAvailableYears();
        $availableMonths = $this->getAvailableMonths($selectedYear);

        $dealers = TransactionDetail::select(
                'dealer_id',
                DB::raw('SUM(points_dealer) as total_points'),
                DB::raw('MAX(date) as latest_transaction')
            )
            ->with('dealer')
            ->whereNotNull('dealer_id')
            ->whereYear('created_at', $selectedYear)
            ->when($selectedMonth, function ($query) use ($selectedMonth) {
                $query->whereMonth('created_at', $selectedMonth);
            })
            ->groupBy('dealer_id')
            ->orderByDesc('total_points')
            ->limit(10)
            ->get();

        $top_customers = TransactionDetail::select(
            'client_id',
            DB::raw('SUM(points_client) as total_points'),
            DB::raw('MAX(created_at) as latest_transaction')
        )
        ->with('customer')
        ->whereNotNull('client_id')
        ->whereYear('created_at', $selectedYear)
        ->when($selectedMonth, function ($query) use ($selectedMonth) {
            $query->whereMonth('created_at', $selectedMonth);
        })
        ->groupBy('client_id')
        ->orderByDesc('total_points')
        ->limit(10)
        ->get();

        $salesTrend = $this->calculateSalesTrend();
        $qtyTrend = $this->calculateQtyTrend();

        $inactiveSince = $periodEnd->copy()->subDays(3);
        $latestDealerSales = $applyPeriod(TransactionDetail::select('dealer_id', DB::raw('MAX(created_at) as last_transaction_date')))
            ->whereNotNull('dealer_id')
            ->groupBy('dealer_id');
        $dealers_inactive = Dealer::query()
            ->joinSub($latestDealerSales, 'latest_dealer_sales', function ($join) {
                $join->on('latest_dealer_sales.dealer_id', '=', 'dealers.user_id');
            })
            ->where('dealers.status', 'Active')
            ->where('latest_dealer_sales.last_transaction_date', '<', $inactiveSince)
            ->select('dealers.*', 'latest_dealer_sales.last_transaction_date')
            ->orderBy('latest_dealer_sales.last_transaction_date')
            ->limit(50)
            ->get()
            ->each(function ($inactiveDealer) use ($periodEnd) {
                $inactiveDealer->days_since_transaction = Carbon::parse($inactiveDealer->last_transaction_date)->diffInDays($periodEnd);
            });

        $mapData = $this->getPhilippineMapData($selectedYear, $selectedMonth);

        return view('home',
            array(
                'transactions_details' => $transactions_details,
                'dealers' => $dealers,
                'categories' =>  $categories,
                'qty' =>  $qty,
                'dealer' =>  $dealer,
                'customer' =>  $customer,
                'customerCount' => $customerCount,
                'totalDealers' => $totalDealers,
                'total_products_sold' => $totalProductsSold,
                'total_sales' => $total_sales,
                'top_customers' => $top_customers,
                'sales_trend' => $salesTrend,
                'qty_trend' => $qtyTrend,
                'available_years' => $availableYears,
                'available_months' => $availableMonths,
                'selected_year' => $selectedYear,
                'selected_month' => $selectedMonth,
                'view_type' => $viewType,
                'dealer_available_points' => $dealerAvailablePoints ?? 0,
                'customer_available_points' => $customerAvailablePoints ?? 0,
                'dealers_inactive' => $dealers_inactive,
                'map_data' => $mapData,
                'pendingOrdersCount' => $pendingOrdersCount
            )
        );
    }

    public function liveOverview(Request $request)
    {
        abort_unless(auth()->user()->role === 'Admin', 403);

        $requestedYear = $request->get('year', Carbon::now()->year);
        $year = is_numeric($requestedYear) && (int) $requestedYear >= 1900 && (int) $requestedYear <= Carbon::now()->year + 1
            ? (int) $requestedYear
            : Carbon::now()->year;
        $requestedMonth = $request->get('month');
        $month = is_numeric($requestedMonth) && (int) $requestedMonth >= 1 && (int) $requestedMonth <= 12
            ? (int) $requestedMonth
            : null;
        $periodStart = Carbon::create($year, $month ?: 1, 1)->startOfMonth();
        $periodEnd = $month
            ? $periodStart->copy()->endOfMonth()
            : Carbon::create($year, 12, 31)->endOfDay();
        if ($periodEnd->gt(Carbon::now())) {
            $periodEnd = Carbon::now()->endOfDay();
        }

        $periodQuery = function ($query) use ($year, $month) {
            $query->whereYear('created_at', $year);
            if ($month) {
                $query->whereMonth('created_at', $month);
            }

            return $query;
        };

        $periodSales = (float) $periodQuery(TransactionDetail::query())
            ->selectRaw('COALESCE(SUM(price * qty), 0) as total')
            ->value('total');
        $periodTransactions = (int) $periodQuery(TransactionDetail::query())->count();
        $periodUnits = (float) $periodQuery(TransactionDetail::query())->sum('qty');
        $refillQuery = function () use ($periodQuery) {
            return $periodQuery(TransactionDetail::whereRaw('LOWER(COALESCE(item, ?)) LIKE ?', ['', '%refill%']));
        };
        $refillSales = (float) $refillQuery()->selectRaw('COALESCE(SUM(price * qty), 0) as total')->value('total');
        $refillUnits = (float) $refillQuery()->sum('qty');
        $activeDealers = (int) $periodQuery(TransactionDetail::whereNotNull('dealer_id'))
            ->where('dealer_id', '>', 0)
            ->distinct()
            ->count('dealer_id');
        $activeCustomers = (int) $periodQuery(TransactionDetail::whereNotNull('client_id'))
            ->where('client_id', '>', 0)
            ->distinct()
            ->count('client_id');

        $groupColumn = $month ? 'DAY(created_at)' : 'MONTH(created_at)';
        $groupedRows = $periodQuery(TransactionDetail::selectRaw(
                $groupColumn . ' as period_number, COALESCE(SUM(price * qty), 0) as sales, COALESCE(SUM(qty), 0) as units'
            ))
            ->groupBy(DB::raw($groupColumn))
            ->orderBy('period_number')
            ->get()
            ->keyBy('period_number');
        $periodNumbers = $month
            ? range(1, Carbon::create($year, $month, 1)->daysInMonth)
            : range(1, 12);
        $salesTrend = collect($periodNumbers)->map(function ($periodNumber) use ($year, $month, $groupedRows) {
            $row = $groupedRows->get($periodNumber);
            $label = $month
                ? (string) $periodNumber
                : Carbon::create($year, $periodNumber, 1)->format('M');

            return [
                'date' => $label,
                'sales' => $row ? round((float) $row->sales, 2) : 0,
                'units' => $row ? (float) $row->units : 0,
            ];
        })->values();

        $dealerOrderStatuses = $periodQuery(OrderDetail::selectRaw('status, COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');
        $adOrderStatuses = Schema::hasTable((new AdPurchaseOrder())->getTable())
            ? $periodQuery(AdPurchaseOrder::selectRaw('status, COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status')
            : collect();
        $statusNames = $dealerOrderStatuses->keys()
            ->merge($adOrderStatuses->keys())
            ->filter()
            ->unique()
            ->values();
        $orderStatuses = $statusNames->map(function ($status) use ($dealerOrderStatuses, $adOrderStatuses) {
            return [
                'status' => $status,
                'total' => (int) ($dealerOrderStatuses->get($status, 0) + $adOrderStatuses->get($status, 0)),
            ];
        })->sortByDesc('total')->values();

        $recentTransactions = $periodQuery(TransactionDetail::with(['dealer', 'customer']))
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'customer' => optional($transaction->customer)->name ?: 'Walk-in customer',
                    'dealer' => optional($transaction->dealer)->name ?: 'Unassigned',
                    'item' => $transaction->item ?: 'Product',
                    'amount' => round((float) $transaction->price * (float) $transaction->qty, 2),
                    'quantity' => (float) $transaction->qty,
                    'time' => optional($transaction->created_at)->diffForHumans(),
                ];
            });

        return response()->json([
            'generated_at' => now()->toIso8601String(),
            'year' => $year,
            'month' => $month,
            'view_type' => $month ? 'monthly' : 'yearly',
            'kpis' => [
                'period_sales' => $periodSales,
                'period_transactions' => $periodTransactions,
                'average_transaction' => $periodTransactions > 0 ? $periodSales / $periodTransactions : 0,
                'refill_sales' => $refillSales,
                'refill_units' => $refillUnits,
                'total_units' => $periodUnits,
                'active_dealers' => $activeDealers,
                'active_customers' => $activeCustomers,
            ],
            'sales_trend' => $salesTrend,
            'order_statuses' => $orderStatuses,
            'recent_transactions' => $recentTransactions,
        ]);
    }
    private function getPhilippineMapData($year = null, $month = null)
    {
        $transactions = TransactionDetail::whereNotNull('client_address')
            ->where('client_address', '!=', '')
            ->when($year, function ($query) use ($year) {
                $query->whereYear('created_at', $year);
            })
            ->when($month, function ($query) use ($month) {
                $query->whereMonth('created_at', $month);
            })
            ->get();
        
        if ($transactions->isEmpty()) {
            return [];
        }
        
        $provinceMapping = [
            'PH-SOR' => ['SORSOGON'],
            'PH-ABR' => ['ABRA'],
            'PH-AGN' => ['AGUSAN DEL NORTE', 'AGUSAN NORTE'],
            'PH-AGS' => ['AGUSAN DEL SUR', 'AGUSAN SUR'],
            'PH-AKL' => ['AKLAN'],
            'PH-ALB' => ['ALBAY'],
            'PH-ANT' => ['ANTIQUE'],
            'PH-APA' => ['APAYAO'],
            'PH-AUR' => ['AURORA'],
            'PH-BAS' => ['BASILAN'],
            'PH-BAN' => ['BATAAN'],
            'PH-BTG' => ['BATANGAS'],
            'PH-BTN' => ['BATANES'],
            'PH-BEN' => ['BENGUET'],
            'PH-BIL' => ['BILIRAN'],
            'PH-BOH' => ['BOHOL'],
            'PH-BUK' => ['BUKIDNON'],
            'PH-BUL' => ['BULACAN'],
            'PH-CAG' => ['CAGAYAN'],
            'PH-CAN' => ['CAMARINES NORTE', 'CAM. NORTE'],
            'PH-CAS' => ['CAMARINES SUR', 'CAM. SUR'],
            'PH-CAM' => ['CAMIGUIN'],
            'PH-CAP' => ['CAPIZ'],
            'PH-CAT' => ['CATANDUANES'],
            'PH-CAV' => ['CAVITE'],
            'PH-CEB' => ['CEBU'],
            'PH-COM' => ['COMPOSTELA VALLEY', 'DAVAO DE ORO'],
            'PH-NCO' => ['COTABATO', 'NORTH COTABATO'],
            'PH-DAV' => ['DAVAO DEL NORTE', 'DAVAO NORTE'],
            'PH-DAS' => ['DAVAO DEL SUR', 'DAVAO SUR'],
            'PH-DAO' => ['DAVAO ORIENTAL'],
            'PH-DIN' => ['DINAGAT', 'DINAGAT ISLANDS'],
            'PH-EAS' => ['EASTERN SAMAR', 'EAST SAMAR'],
            'PH-GUI' => ['GUIMARAS'],
            'PH-IFU' => ['IFUGAO'],
            'PH-ILN' => ['ILOCOS NORTE'],
            'PH-ILS' => ['ILOCOS SUR'],
            'PH-ILI' => ['ILOILO'],
            'PH-ISA' => ['ISABELA'],
            'PH-KAL' => ['KALINGA'],
            'PH-LUN' => ['LA UNION'],
            'PH-LAG' => ['LAGUNA'],
            'PH-LAN' => ['LANAO DEL NORTE', 'LANAO NORTE'],
            'PH-LAS' => ['LANAO DEL SUR', 'LANAO SUR'],
            'PH-LEY' => ['LEYTE'],
            'PH-MG' => ['MAGUINDANAO'],
            'PH-MAD' => ['MARINDUQUE'],
            'PH-MAS' => ['MASBATE'],
            'PH-MNL' => ['MANILA', 'METRO MANILA', 'NCR', 'MAKATI', 'QUEZON CITY', 'PASIG', 'TAGUIG', 'PARANAQUE', 'MUNTINLUPA', 'CALOOCAN', 'MANDALUYONG'],
            'PH-MDC' => ['MINDORO OCCIDENTAL', 'OCCIDENTAL MINDORO'],
            'PH-MDR' => ['MINDORO ORIENTAL', 'ORIENTAL MINDORO'],
            'PH-MSC' => ['MISAMIS OCCIDENTAL'],
            'PH-MSR' => ['MISAMIS ORIENTAL'],
            'PH-MOU' => ['MOUNTAIN PROVINCE'],
            'PH-NEC' => ['NEGROS OCCIDENTAL'],
            'PH-NER' => ['NEGROS ORIENTAL'],
            'PH-NSA' => ['NORTHERN SAMAR', 'NORTH SAMAR'],
            'PH-NUE' => ['NUEVA ECIJA'],
            'PH-NUV' => ['NUEVA VIZCAYA'],
            'PH-PAM' => ['PAMPANGA'],
            'PH-PAN' => ['PANGASINAN'],
            'PH-PLW' => ['PALAWAN'],
            'PH-QUE' => ['QUEZON'],
            'PH-QUI' => ['QUIRINO'],
            'PH-RIZ' => ['RIZAL'],
            'PH-ROM' => ['ROMBLON'],
            'PH-WSA' => ['SAMAR', 'WESTERN SAMAR'],
            'PH-SAR' => ['SARANGANI'],
            'PH-SIG' => ['SIQUIJOR'],
            'PH-SCO' => ['SOUTH COTABATO'],
            'PH-SLE' => ['SOUTHERN LEYTE'],
            'PH-SUK' => ['SULTAN KUDARAT'],
            'PH-SLU' => ['SULU'],
            'PH-SUN' => ['SURIGAO DEL NORTE', 'SURIGAO NORTE'],
            'PH-SUR' => ['SURIGAO DEL SUR', 'SURIGAO SUR'],
            'PH-TAR' => ['TARLAC'],
            'PH-TAW' => ['TAWI-TAWI'],
            'PH-ZMB' => ['ZAMBALES'],
            'PH-ZAN' => ['ZAMBOANGA DEL NORTE', 'ZAMBOANGA NORTE'],
            'PH-ZAS' => ['ZAMBOANGA DEL SUR', 'ZAMBOANGA SUR'],
            'PH-ZSI' => ['ZAMBOANGA SIBUGAY'],
        ];
        
        $totalBarangaysPerProvince = [
            'PH-SOR' => 541,
            'PH-ABR' => 27,
            'PH-AGN' => 343,
            'PH-AGS' => 333,
            'PH-AKL' => 327,
            'PH-ALB' => 720,
            'PH-ANT' => 590,
            'PH-APA' => 133,
            'PH-AUR' => 151,
            'PH-BAS' => 414,
            'PH-BAN' => 237,
            'PH-BTG' => 1078,
            'PH-BTN' => 29,
            'PH-BEN' => 140,
            'PH-BIL' => 132,
            'PH-BOH' => 1109,
            'PH-BUK' => 464,
            'PH-BUL' => 569,
            'PH-CAG' => 820,
            'PH-CAN' => 282,
            'PH-CAS' => 1063,
            'PH-CAM' => 58,
            'PH-CAP' => 473,
            'PH-CAT' => 315,
            'PH-CAV' => 829,
            'PH-CEB' => 1066,
            'PH-COM' => 330,
            'PH-NCO' => 543,
            'PH-DAV' => 407,
            'PH-DAS' => 545,
            'PH-DAO' => 183,
            'PH-DIN' => 100,
            'PH-EAS' => 597,
            'PH-GUI' => 98,
            'PH-IFU' => 175,
            'PH-ILN' => 557,
            'PH-ILS' => 768,
            'PH-ILI' => 1721,
            'PH-ISA' => 1018,
            'PH-KAL' => 152,
            'PH-LUN' => 576,
            'PH-LAG' => 674,
            'PH-LAN' => 615,
            'PH-LAS' => 1156,
            'PH-LEY' => 1641,
            'PH-MG' => 508,
            'PH-MAD' => 218,
            'PH-MAS' => 550,
            'PH-MNL' => 1710,
            'PH-MDC' => 213,
            'PH-MDR' => 426,
            'PH-MSC' => 482,
            'PH-MSR' => 482,
            'PH-MOU' => 144,
            'PH-NEC' => 662,
            'PH-NER' => 557,
            'PH-NSA' => 569,
            'PH-NUE' => 849,
            'PH-NUV' => 275,
            'PH-PAM' => 538,
            'PH-PAN' => 1364,
            'PH-PLW' => 433,
            'PH-QUE' => 1242,
            'PH-QUI' => 132,
            'PH-RIZ' => 188,
            'PH-ROM' => 279,
            'PH-WSA' => 1201,
            'PH-SAR' => 140,
            'PH-SIG' => 107,
            'PH-SCO' => 218,
            'PH-SLE' => 500,
            'PH-SUK' => 253,
            'PH-SLU' => 410,
            'PH-SUN' => 342,
            'PH-SUR' => 309,
            'PH-TAR' => 511,
            'PH-TAW' => 276,
            'PH-ZMB' => 247,
            'PH-ZAN' => 691,
            'PH-ZAS' => 681,
            'PH-ZSI' => 402,
        ];
        
        $provinceBarangays = [];
        
        foreach ($transactions as $transaction) {
            $address = strtoupper(trim($transaction->client_address));
            
            foreach ($provinceMapping as $pathId => $provinceNames) {
                foreach ($provinceNames as $provinceName) {
                    if (strpos($address, $provinceName) !== false) {
                        if (!isset($provinceBarangays[$pathId])) {
                            $provinceBarangays[$pathId] = [];
                        }
                        
                        $barangay = $this->extractBarangay($address);
                        $provinceBarangays[$pathId][$barangay] = true;
                        
                        break 2;
                    }
                }
            }
        }
        
        if (empty($provinceBarangays)) {
            return [];
        }
        
        $result = [];
        
        foreach ($provinceBarangays as $pathId => $barangays) {
            $reachedBarangays = count($barangays);
            $totalBarangays = $totalBarangaysPerProvince[$pathId] ?? 100;
            
            $percentage = round(($reachedBarangays / $totalBarangays) * 100, 2);
            
            if ($percentage >= 50) {
                $level = 'high';
            } elseif ($percentage >= 20) {
                $level = 'average';
            } else {
                $level = 'low';
            }
            
            $result[$pathId] = [
                'count' => $reachedBarangays,
                'total' => $totalBarangays,
                'level' => $level,
                'percentage' => $percentage
            ];
        }
        
        return $result;
    }

    private function extractBarangay($address)
    {
        $patterns = [
            '/BRGY\.?\s+([A-Z\s]+?)(?:,|$)/i',
            '/BARANGAY\s+([A-Z\s]+?)(?:,|$)/i',
            '/BARIO\s+([A-Z\s]+?)(?:,|$)/i',
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $address, $matches)) {
                return trim($matches[1]);
            }
        }
        
        $parts = explode(',', $address);
        return trim($parts[0]);
    }

    public function getProvinceDetails(Request $request)
    {
        $provinceName = $request->get('province');
        
        $transactions = TransactionDetail::whereNotNull('client_address')
            ->where('client_address', 'LIKE', "%{$provinceName}%")
            ->with(['customer', 'dealer'])
            ->get();
        
        $locationData = [];
        
        foreach ($transactions as $transaction) {
            $address = $transaction->client_address;
            
            $location = $this->extractLocation($address, $provinceName);
            
            if (!isset($locationData[$location])) {
                $locationData[$location] = [
                    'location' => $location,
                    'full_address' => $address,
                    'transaction_count' => 0,
                    'total_qty' => 0,
                    'total_amount' => 0,
                    'customer_ids' => [],
                    'dealer_ids' => []
                ];
            }
            
            $locationData[$location]['transaction_count']++;
            $locationData[$location]['total_qty'] += $transaction->qty;
            $locationData[$location]['total_amount'] += ($transaction->qty * $transaction->price);
            $locationData[$location]['customer_ids'][] = $transaction->client_id;
            $locationData[$location]['dealer_ids'][] = $transaction->dealer_id;
        }
        
        $locations = collect($locationData)->map(function($item) {
            return [
                'location' => $item['location'],
                'full_address' => $item['full_address'],
                'transaction_count' => $item['transaction_count'],
                'total_qty' => $item['total_qty'],
                'total_amount' => number_format($item['total_amount'], 2, '.', ''),
                'customer_count' => count(array_unique($item['customer_ids'])),
                'dealer_count' => count(array_unique($item['dealer_ids']))
            ];
        })->sortByDesc('transaction_count')->values();
        
        $summary = [
            'total_transactions' => $transactions->count(),
            'total_qty' => $transactions->sum('qty'),
            'total_amount' => number_format($transactions->sum(function($t) {
                return $t->qty * $t->price;
            }), 2, '.', ''),
            'unique_customers' => $transactions->pluck('client_id')->unique()->count(),
            'active_dealers' => $transactions->pluck('dealer_id')->unique()->count(),
            'total_locations' => count($locationData)
        ];
        
        return response()->json([
            'province' => $provinceName,
            'summary' => $summary,
            'locations' => $locations
        ]);
    }

    private function extractLocation($address, $provinceName)
    {
        $location = str_replace($provinceName, '', strtoupper($address));
        $location = trim($location, ', ');
        
        if (empty($location)) {
            return $provinceName . ' (Main)';
        }
        
        return $location;
    }
    
    public function getChartDataAjax(Request $request)
    {
        $year = $request->get('year', Carbon::now()->year);
        $month = $request->get('month', null);
        $viewType = $month ? 'monthly' : 'yearly';
        
        if (!is_numeric($year) || $year < 1900 || $year > Carbon::now()->year + 10) {
            return response()->json(['error' => 'Invalid year'], 400);
        }
        
        if ($month !== null && (!is_numeric($month) || $month < 1 || $month > 12)) {
            return response()->json(['error' => 'Invalid month'], 400);
        }
        
        $availableMonths = $this->getAvailableMonths($year);
        $now = Carbon::now();
        $selectedYear = (int) $year;
        $selectedMonth = $month ? (int) $month : null;
        $periodStart = Carbon::create($selectedYear, $selectedMonth ?: 1, 1)->startOfDay();
        $groupColumn = $month ? 'DAY(created_at)' : 'MONTH(created_at)';
        $refillRows = \App\TransactionDetail::query()
            ->selectRaw($groupColumn . ' as period_number, COALESCE(SUM(qty), 0) as refills')
            ->whereYear('created_at', $year)
            ->where('created_at', '<=', $now)
            ->when($month, function ($query) use ($month) {
                return $query->whereMonth('created_at', $month);
            })
            ->whereRaw('LOWER(COALESCE(item, ?)) LIKE ?', ['', '%refill%'])
            ->groupBy(DB::raw($groupColumn))
            ->orderBy('period_number')
            ->get()
            ->keyBy('period_number');

        $beneficiaryRows = \App\Client::query()
            ->selectRaw($groupColumn . ' as period_number, COUNT(*) as beneficiaries')
            ->whereYear('created_at', $year)
            ->where('created_at', '<=', $now)
            ->when($month, function ($query) use ($month) {
                return $query->whereMonth('created_at', $month);
            })
            ->groupBy(DB::raw($groupColumn))
            ->orderBy('period_number')
            ->get()
            ->keyBy('period_number');

        if ($selectedYear > (int) $now->year) {
            $periodNumbers = [];
        } elseif ($selectedMonth) {
            if ($selectedYear === (int) $now->year && $selectedMonth > (int) $now->month) {
                $periodNumbers = [];
            } else {
                $lastPeriod = $selectedYear === (int) $now->year && $selectedMonth === (int) $now->month
                    ? (int) $now->day
                    : Carbon::create($selectedYear, $selectedMonth, 1)->daysInMonth;
                $periodNumbers = range(1, $lastPeriod);
            }
        } else {
            $lastPeriod = $selectedYear === (int) $now->year ? (int) $now->month : 12;
            $periodNumbers = range(1, $lastPeriod);
        }

        $runningBeneficiaries = \App\Client::query()
            ->whereNotNull('created_at')
            ->where('created_at', '<', $periodStart)
            ->count();

        $periods = collect($periodNumbers)->map(function ($periodNumber) use ($month, $year, $refillRows, $beneficiaryRows, &$runningBeneficiaries) {
            $row = $refillRows->get($periodNumber);
            $beneficiaryRow = $beneficiaryRows->get($periodNumber);
            $refills = $row ? (float) $row->refills : 0;
            $runningBeneficiaries += $beneficiaryRow ? (int) $beneficiaryRow->beneficiaries : 0;
            $beneficiaries = $runningBeneficiaries;
            $label = $month
                ? (string) $periodNumber
                : Carbon::create((int) $year, (int) $periodNumber, 1)->format('M y');

            return [
                'label' => $label,
                'refills' => $refills,
                'beneficiaries' => $beneficiaries,
                'average' => $beneficiaries > 0 ? round($refills / $beneficiaries, 1) : 0,
            ];
        })->values();
        
        return response()->json([
            'categories' => $periods->pluck('label'),
            'qty' => $periods->pluck('refills'),
            'periods' => $periods,
            'year' => (int) $year,
            'month' => $month ? (int) $month : null,
            'view_type' => $viewType,
            'available_months' => $availableMonths,
            'total_records' => $periods->sum('refills'),
        ]);
    }

    private function getMonthlyData($year)
    {
        $year = (int) $year;
        
        $sales = \App\TransactionDetail::query()
            ->selectRaw('MONTH(created_at) as month_number, MONTHNAME(created_at) as month_name, SUM(qty) as total_qty')
            ->whereYear('created_at', $year)
            ->whereNotNull('created_at')
            ->groupBy(DB::raw('MONTH(created_at), MONTHNAME(created_at)'))
            ->orderBy('month_number')
            ->get();

        $salesData = $sales->keyBy('month_number');

        $allMonths = collect(range(1, 12))->map(function ($monthNumber) use ($salesData) {
            $monthData = $salesData->get($monthNumber);
            return [
                'month' => Carbon::create()->month($monthNumber)->format('F'),
                'total_qty' => $monthData ? (int) $monthData->total_qty : 0,
            ];
        });

        $categories = $allMonths->pluck('month')->toArray();
        $qty = $allMonths->pluck('total_qty')->toArray();

        return [
            'categories' => $categories,
            'qty' => $qty
        ];
    }

    private function getDailyData($year, $month)
    {
        $year = (int) $year;
        $month = (int) $month;
        
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;
        
        $sales = \App\TransactionDetail::query()
            ->selectRaw('DAY(created_at) as day_number, SUM(qty) as total_qty')
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->whereNotNull('created_at')
            ->groupBy(DB::raw('DAY(created_at)'))
            ->orderBy('day_number')
            ->get();

        $salesData = $sales->keyBy('day_number');

        $allDays = collect(range(1, $daysInMonth))->map(function ($dayNumber) use ($salesData) {
            $dayData = $salesData->get($dayNumber);
            return [
                'day' => $dayNumber,
                'total_qty' => $dayData ? (int) $dayData->total_qty : 0,
            ];
        });

        $categories = $allDays->pluck('day')->toArray();
        $qty = $allDays->pluck('total_qty')->toArray();

        return [
            'categories' => $categories,
            'qty' => $qty
        ];
    }

    private function getAvailableYears()
    {
        $years = \App\TransactionDetail::query()
            ->selectRaw('DISTINCT YEAR(created_at) as year')
            ->whereNotNull('created_at')
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->toArray();

        $years[] = (int) Carbon::now()->year;
        $years = array_values(array_unique(array_map('intval', $years)));
        rsort($years, SORT_NUMERIC);

        return $years;
    }

    private function getAvailableMonths($year)
    {
        $months = \App\TransactionDetail::query()
            ->selectRaw('DISTINCT MONTH(created_at) as month_number, MONTHNAME(created_at) as month_name')
            ->whereYear('created_at', $year)
            ->whereNotNull('created_at')
            ->orderBy('month_number')
            ->get()
            ->map(function ($month) {
                return [
                    'number' => $month->month_number,
                    'name' => $month->month_name
                ];
            })
            ->toArray();

        return $months;
    }

    private function calculateSalesTrend()
    {
        // $currentYear = Carbon::now()->year;
        // $currentMonth = Carbon::now()->month;
        
        // $currentYearTransactions = TransactionDetail::whereYear('created_at', $currentYear)->count();
        
        // $targetTransactions = 12 * $currentMonth;
        
        // if ($targetTransactions == 0) {
        //     return [
        //         'percentage' => 0,
        //         'trend' => 'neutral',
        //         'icon' => 'ti-minus'
        //     ];
        // }
        
        // $percentageAchieved = ($currentYearTransactions / $targetTransactions) * 100;
        
        // return [
        //     'percentage' => round($percentageAchieved, 2),
        //     'trend' => $percentageAchieved >= 100 ? 'up' : ($percentageAchieved >= 80 ? 'neutral' : 'down'),
        //     'icon' => $percentageAchieved >= 100 ? 'ti-trending-up' : ($percentageAchieved >= 80 ? 'ti-minus' : 'ti-trending-down')
        // ];
    }


    private function calculateQtyTrend()
    {
        // $currentYear = Carbon::now()->year;
        // $currentMonth = Carbon::now()->month;
        
        // $currentYearQty = TransactionDetail::whereYear('created_at', $currentYear)->sum('qty');
        
        // $targetQty = 12 * $currentMonth;
        
        // if ($targetQty == 0) {
        //     return [
        //         'percentage' => 0,
        //         'trend' => 'neutral',
        //         'icon' => 'ti-minus'
        //     ];
        // }
        
        // $percentageAchieved = ($currentYearQty / $targetQty) * 100;
        
        // return [
        //     'percentage' => round($percentageAchieved, 2),
        //     'trend' => $percentageAchieved >= 100 ? 'up' : ($percentageAchieved >= 80 ? 'neutral' : 'down'),
        //     'icon' => $percentageAchieved >= 100 ? 'ti-trending-up' : ($percentageAchieved >= 80 ? 'ti-minus' : 'ti-trending-down')
        // ];
    }

    public function about()
    {
        return view('about');
    }
    
    public function storelocation()
    {
        $dealers = $this->getFormattedDealers();
        $customers = $this->getFormattedCustomers();
        $locations = $dealers->concat($customers);
        return view('storelocation', compact('locations'));
    }

    public function getLocationsForMap()
    {
        $dealers = $this->getFormattedDealers(true);
        $customers = $this->getFormattedCustomers(true);
        $locations = $dealers->concat($customers);
        return response()->json($locations);
    }

    public function getLocationDetails($id, $type)
    {
        $location = null;

        if ($type === 'dealer') {
            $location = Dealer::select('id', 'name', 'address', 'store_name', 'store_type', 'number', 'email_address', 'latitude', 'longitude')
                ->where('id', $id)
                ->where('status', 'Active')
                ->first();

            if ($location) {
                $location->location_type = 'dealer';
            }
        } elseif ($type === 'customer') {
            $location = Client::select('id', 'name', 'address', 'number', 'email_address')
                ->where('id', $id)
                ->first();

            if ($location) {
                $location->store_name = $location->name;
                $location->store_type = null;
                $location->location_type = 'customer';
                $location->latitude = null;
                $location->longitude = null;
            }
        }

        if (!$location) {
            return response()->json(['error' => 'Location not found'], 404);
        }

        return response()->json($location);
    }

    private function getFormattedDealers($withCoordinates = false)
    {
        $columns = ['id', 'name', 'address', 'store_name', 'store_type', 'number', 'email_address'];

        if ($withCoordinates) {
            $columns[] = 'latitude';
            $columns[] = 'longitude';
        }

        return Dealer::select($columns)
            ->where('status', 'Active')
            ->whereNotNull('address')
            ->get()
            ->map(function ($dealer) {
                $dealer->location_type = 'dealer';
                return $dealer;
            });
    }

    private function getFormattedCustomers($withCoordinates = false)
    {
        $customers = Client::select('id', 'name', 'address', 'number', 'email_address')
            ->whereNotNull('address')
            ->get()
            ->map(function ($customer) use ($withCoordinates) {
                $customer->store_name = $customer->name;
                $customer->store_type = null;
                $customer->location_type = 'customer';

                if ($withCoordinates) {
                    $customer->latitude = null;
                    $customer->longitude = null;
                }

                return $customer;
            });

        return $customers;
    }
    
    // Partner
    public function adDashboard(Request $request)
    {

        $user = auth()->user();
        $adId = optional($user->ad)->id; 

        $areas = optional($user->ad)
            ->areas
            ? $user->ad->areas->pluck('area_name')->toArray()
            : [];

        $orders = OrderDetail::with('ad')
            ->where('ad_id', $adId)
            ->where('status', 'Completed')
            ->whereDate('date', Carbon::today())
            ->get();
        
        $product_sold = OrderDetail::with('ad')
            ->where('ad_id', $adId)
            ->where('status', 'Completed')
            ->get();
        $products = Product::where('ad_user_id', $user->id)->where('status', 'Activate')->whereNotNull('price')->get();
        $adVouchers = Voucher::whereIn('name', array_filter([optional($user->ad)->store_code, $user->name]))->get();
        $usedVoucherCount = $adVouchers->filter(function ($voucher) {
            return (int) $voucher->used_count > 0;
        })->count();
        $unusedVoucherCount = $adVouchers->filter(function ($voucher) {
            return (int) $voucher->used_count === 0;
        })->count();
        // dd($products);
        $adUser = optional(auth()->user()->ad)->id;
        $pendingOrdersCount = OrderDetail::where('ad_id', $adUser)
            ->where('status', 'Pending')
            ->count();
        $dealer = "";
        $customer = "";
        $threeDaysAgo = Carbon::now()->subDays(7)->toDateString();
        $user = auth()->user();
        $areas = $user->ad->areas->pluck('area_name')->toArray();
        
        $selectedYear = $request->get('year', Carbon::now()->year);
        $selectedMonth = $request->get('month', null);
        $viewType = $selectedMonth ? 'monthly' : 'yearly';
        
        // Monthly Sales Overview
        $sales = OrderDetail::select(
                DB::raw("MONTH(created_at) as month"),
                DB::raw("SUM(price * qty) as total")
            )
            ->where('status', 'Completed')
            ->where('ad_id', $adId)
            ->whereYear('created_at', $selectedYear)
            ->groupBy(DB::raw("MONTH(created_at)"))
            ->pluck('total', 'month');

        $months = [];
        $totals = [];

        for ($i = 1; $i <= 12; $i++) {

            $months[] = date("F", mktime(0, 0, 0, $i, 1));

            $totals[] = isset($sales[$i]) ? (float) $sales[$i] : 0;

        }

        // Map

        $dealers = Dealer::whereIn('area', $areas)->get();

        $mapDealers = [];

        foreach ($dealers as $d) {

            if (!$d->latitude || !$d->longitude) continue;

            $mapDealers[] = [
                'name' => $d->name,
                'email' => $d->email,
                'status' => $d->status,
                'region' => $d->location_region,
                'lat' => (float) $d->latitude,
                'lng' => (float) $d->longitude,
            ];
        }
        
        $customers_less = Client::where('status', 'Active')->whereDoesntHave('latestTransaction', function ($q) use ($threeDaysAgo) {
            $q->where('date', '>=', $threeDaysAgo);
        })
        ->whereHas('latestTransaction')
        ->orderBy(
            DB::raw('(SELECT date FROM transaction_details WHERE transaction_details.client_id = clients.id ORDER BY date DESC LIMIT 1)'),
            'desc'
        )
        ->get();

        $customers = Client::whereHas('transactions')->get();
        $transactions = Transaction::orderBy('id','desc')->get();
        
        $adDealers = Dealer::whereIn('area', $areas)->get();
        $transactions_details = TransactionDetail::orderBy('id','desc')->get();
        $adDealerUserIds = $adDealers->pluck('user_id')->filter()->values();

        $adSalesTransactions = TransactionDetail::whereIn('dealer_id', $adDealerUserIds)->get();
        $totalProductsSoldQty = $adSalesTransactions->sum('qty');
        $soldItemCount = $adSalesTransactions->pluck('item')->filter()->unique()->count();
        $avgProductSales = $soldItemCount > 0 ? ($totalProductsSoldQty / $soldItemCount) : 0;
        $totalRefill = $adSalesTransactions->filter(function ($transaction) {
            return stripos((string) $transaction->item, 'refill') !== false;
        })->sum('qty');

        $topDealers = TransactionDetail::select(
                'dealer_id',
                DB::raw('SUM(qty) as total_qty'),
                DB::raw('SUM(price * qty) as total_sales'),
                DB::raw('MAX(date) as latest_transaction')
            )
            ->with('dealer')
            ->whereIn('dealer_id', $adDealerUserIds)
            ->groupBy('dealer_id')
            ->orderByDesc('total_sales')
            ->limit(10)
            ->get();

        $orderedByItem = OrderDetail::select('item', DB::raw('SUM(qty) as ordered_qty'))
            ->where('ad_id', $adId)
            ->where('status', 'Completed')
            ->groupBy('item')
            ->pluck('ordered_qty', 'item');
      
        // $inventoryInByItem = InventoryTransfer::select(
        //         'item_name',
        //         DB::raw('MAX(sku) as sku'),
        //         DB::raw('SUM(qty) as stock_qty')
        //     )
        //     ->where('movement_type', '!=', 'transfer')
        //     ->where('ad_id', $adId)
        //     ->groupBy('item_name')
        //     ->get()
        //     ->keyBy('item_name');

        $inventoryInByItem = AdPurchaseOrderItem::select(
                'product_name as item_name',
                DB::raw('MAX(sku) as sku'),
                DB::raw('SUM(qty) as stock_qty')
            )
            ->whereHas('purchaseOrder', function ($query) use ($adId) {
                $query->where('ad_id', $adId)
                      ->where('status', 'Completed');
            })
            ->groupBy('item_name')
            ->get()
            ->keyBy('item_name');   
         

        $outByItem = InventoryTransfer::select('item_name', DB::raw('SUM(qty) as out_qty'))
            ->where('ad_id', $adId)
            ->where('movement_type', 'out')
            ->groupBy('item_name')
            ->pluck('out_qty', 'item_name');

        $stockLevels = $orderedByItem->keys()
            ->merge($inventoryInByItem->keys())
            ->merge($outByItem->keys())
            ->filter()
            ->unique()
            ->map(function ($item) use ($inventoryInByItem, $orderedByItem, $outByItem) {
                $inventory = $inventoryInByItem->get($item);
                $stockQty = $inventory ? (float) $inventory->stock_qty : 0;
                $orderedQty = (float) ($orderedByItem[$item] ?? 0);
                $outQty = (float) ($outByItem[$item] ?? 0);

                return (object) [
                    'item' => $item,
                    'sku' => $inventory ? $inventory->sku : null,
                    'stock_qty' => $stockQty,
                    'sold_qty' => $orderedQty,
                    'out_qty' => $outQty,
                    'remaining_qty' => $stockQty - $orderedQty - $outQty,
                ];
            })
            ->sortBy('item')
            ->values();
        // dd($stockLevels);
        $thirtyDaysAgo = Carbon::today()->subDays(29);
        $last30DaysSoldByItem = OrderDetail::select('item', DB::raw('SUM(qty) as sold_qty'))
            ->whereIn('dealer_id', $adDealerUserIds)
            ->whereDate('date', '>=', $thirtyDaysAgo)
            ->groupBy('item')
            ->pluck('sold_qty', 'item');

        $stockInventoryRows = $stockLevels->map(function ($stock) use ($last30DaysSoldByItem) {
            $endingInventory = (float) $stock->remaining_qty;
            $last30DaysSoldQty = (float) ($last30DaysSoldByItem[$stock->item] ?? 0);
            $averageSalesVolume = $last30DaysSoldQty / 30;
            $fourteenDayStockLevel = $averageSalesVolume * 14;
            $endingInventoryPercent = $fourteenDayStockLevel > 0
                ? ($endingInventory / $fourteenDayStockLevel) * 100
                : 0;
            $inventoryDays = $averageSalesVolume > 0
                ? ($endingInventory / $averageSalesVolume)
                : 0;
           
            return (object) [
                'item' => $stock->item,
                'sku' => $stock->sku,
                'ending_inventory' => $endingInventory,
                'average_sales_volume' => $averageSalesVolume,
                'fourteen_day_stock_level' => $fourteenDayStockLevel,
                'ending_inventory_percent' => $endingInventoryPercent,
                'inventory_days' => $inventoryDays,
            ];
        })->values();
        
       
        if(auth()->user()->role == "Dealer")
        {
            $dealer = Dealer::with('sales')->where('user_id',auth()->user()->id)->first();
            $transactions_details = TransactionDetail::where('dealer_id',auth()->user()->id)->orderBy('id','desc')->get();
            $total_sales = TransactionDetail::where('dealer_id',auth()->user()->id)->sum('price');

            $totalEarnedPointsDealer = $dealer->sales->sum('points_dealer');
            $redeemedPointsDealer = abs(RedeemedHistory::where('user_id', auth()->user()->id)->sum('points_amount'));
            $dealerAvailablePoints = $totalEarnedPointsDealer - $redeemedPointsDealer;
        }
        if(auth()->user()->role == "Client")
        {
            $customer = Client::where('user_id',auth()->user()->id)->first();
            $transactions_details = TransactionDetail::where('client_id',$customer->id)->orderBy('id','desc')->get();
            $total_sales = TransactionDetail::where('client_id',$customer->id)->sum('price');

            $totalEarnedPointsCustomer = $customer->transactions->sum('points_client');
            $redeemedPointsCustomer = abs(RedeemedHistory::where('user_id', auth()->user()->id)->sum('points_amount'));
            $customerAvailablePoints = $totalEarnedPointsCustomer - $redeemedPointsCustomer;
        }

        $total_sales = TransactionDetail::get()->sum(function($transaction) {
            return $transaction->price * $transaction->qty;
        });

        // Get chart data based on view type
        if ($viewType === 'monthly') {
            $chartData = $this->getDailyData($selectedYear, $selectedMonth);
        } else {
            $chartData = $this->getMonthlyData($selectedYear);
        }
        
        $categories = $chartData['categories'];
        $qty = $chartData['qty'];

        // Get available years and months for dropdowns
        $availableYears = $this->getAvailableYears();
        $availableMonths = $this->getAvailableMonths($selectedYear);

        $dealers = TransactionDetail::select(
            'dealer_id',
            DB::raw('SUM(points_dealer) as total_points'),
            DB::raw('MAX(date) as latest_transaction')
        )
        ->with('dealer')
        ->groupBy('dealer_id')
        ->orderByDesc('total_points')
        ->get();

        $top_customers = TransactionDetail::select(
            'client_id',
            DB::raw('SUM(points_client) as total_points'),
            DB::raw('MAX(created_at) as latest_transaction')
        )
        ->with('customer')
        ->whereNotNull('client_id')
        ->groupBy('client_id')
        ->orderByDesc('total_points')
        ->limit(10)
        ->get();

        $salesTrend = $this->calculateSalesTrend();
        $qtyTrend = $this->calculateQtyTrend();

        $threeDaysAgo = Carbon::now()->subDays(3)->toDateString();

        $dealers_inactive = Dealer::whereDoesntHave('sales', function ($q) use ($threeDaysAgo) {
            $q->where('created_at', '>=', $threeDaysAgo);
        })
        ->where('status', 'Active')
        ->whereHas('sales')
        ->get()
        ->map(function($dealer) {
            $lastTransaction = TransactionDetail::where('dealer_id', $dealer->user_id)
                ->orderBy('created_at', 'desc')
                ->first();
            
            $dealer->last_transaction_date = $lastTransaction ? $lastTransaction->created_at : null;
            $dealer->days_since_transaction = $lastTransaction 
                ? \Carbon\Carbon::parse($lastTransaction->created_at)->diffInDays(\Carbon\Carbon::now()) 
                : null;
            return $dealer;
        })
        ->sortByDesc('days_since_transaction');

        $mapData = $this->getPhilippineMapData();

        return view('area_distributor.home',
            array(
                'transactions' => $transactions,
                'transactions_details' => $transactions_details,
                'dealers' => $dealers,
                'categories' =>  $categories,
                'qty' =>  $qty,
                'customers' =>  $customers,
                'dealer' =>  $dealer,
                'customer' =>  $customer,
                'customers_less' =>  $customers_less,
                'total_sales' => $total_sales,
                'top_customers' => $top_customers,
                'sales_trend' => $salesTrend,
                'qty_trend' => $qtyTrend,
                'available_years' => $availableYears,
                'available_months' => $availableMonths,
                'selected_year' => $selectedYear,
                'selected_month' => $selectedMonth,
                'view_type' => $viewType,
                'dealer_available_points' => $dealerAvailablePoints ?? 0,
                'customer_available_points' => $customerAvailablePoints ?? 0,
                'dealers_inactive' => $dealers_inactive,
                'map_data' => $mapData,
                'adDealers' => $adDealers,
                'orders' => $orders,
                'products' => $products,
                'usedVoucherCount' => $usedVoucherCount,
                'unusedVoucherCount' => $unusedVoucherCount,
                'pendingOrdersCount' => $pendingOrdersCount,
                'months' => $months,
                'totals' => $totals,
                'product_sold' => $product_sold,
                'mapDealers' => $mapDealers,
                'avgProductSales' => $avgProductSales,
                'topDealers' => $topDealers,
                'stockLevels' => $stockLevels,
                'totalRefill' => $totalRefill,
                'totalProductsSoldQty' => $totalProductsSoldQty,
                'managedAreas' => $areas,
                'stockInventoryRows' => $stockInventoryRows,
            )
        );
    }

    
}
