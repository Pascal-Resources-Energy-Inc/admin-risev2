<?php

namespace App\Http\Controllers;

use App\Dealer;
use App\MegaDealer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use RealRashid\SweetAlert\Facades\Alert;

class BusinessContractAttachmentController extends Controller
{
    public function storeDealer(Request $request, $id)
    {
        return $this->storeFor($request, Dealer::findOrFail($id));
    }

    public function storeMegaDealer(Request $request, $id)
    {
        return $this->storeFor($request, MegaDealer::findOrFail($id));
    }

    public function replaceDealer(Request $request, $id, $attachmentId)
    {
        return $this->replaceFor($request, Dealer::findOrFail($id), $attachmentId);
    }

    public function replaceMegaDealer(Request $request, $id, $attachmentId)
    {
        return $this->replaceFor($request, MegaDealer::findOrFail($id), $attachmentId);
    }

    public function downloadDealer($id, $attachmentId)
    {
        return $this->downloadFor(Dealer::findOrFail($id), $attachmentId);
    }

    public function downloadMegaDealer($id, $attachmentId)
    {
        return $this->downloadFor(MegaDealer::findOrFail($id), $attachmentId);
    }

    public function viewDealer($id, $attachmentId)
    {
        return $this->viewFor(Dealer::findOrFail($id), $attachmentId);
    }

    public function viewMegaDealer($id, $attachmentId)
    {
        return $this->viewFor(MegaDealer::findOrFail($id), $attachmentId);
    }

    private function storeFor(Request $request, $owner)
    {
        if (!empty($owner->signature) || !empty($owner->contract) || $owner->contractAttachments()->exists()) {
            return redirect()->back()->withErrors([
                'attachments' => 'Attachments cannot be added after the contract is marked signed.',
            ]);
        }

        $request->validate([
            'attachments' => 'required|array|max:10',
            'attachments.*' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
        ]);

        $directory = $this->directoryFor($owner);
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

            $owner->contractAttachments()->create([
                'original_name' => $originalName,
                'file_path' => $directory . '/' . $storedName,
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
                'uploaded_by' => auth()->id(),
            ]);
        }

        Alert::success('Uploaded', 'Contract attachments uploaded successfully.')->persistent('Dismiss');
        return redirect()->back();
    }

    private function replaceFor(Request $request, $owner, $attachmentId)
    {
        $request->validate([
            'attachment' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
        ]);

        $attachment = $owner->contractAttachments()->findOrFail($attachmentId);
        $file = $request->file('attachment');
        $directory = $this->directoryFor($owner);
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

        $uploadsRoot = realpath(public_path('uploads'));
        $resolvedOldPath = realpath($oldPath);
        if ($uploadsRoot && $resolvedOldPath && strpos($resolvedOldPath, $uploadsRoot . DIRECTORY_SEPARATOR) === 0) {
            File::delete($resolvedOldPath);
        }

        Alert::success('Updated', 'Contract attachment replaced successfully.')->persistent('Dismiss');
        return redirect()->back();
    }

    private function downloadFor($owner, $attachmentId)
    {
        $attachment = $owner->contractAttachments()->findOrFail($attachmentId);
        $path = public_path($attachment->file_path);
        abort_unless(is_file($path), 404);

        return response()->download($path, $attachment->original_name);
    }

    private function viewFor($owner, $attachmentId)
    {
        $attachment = $owner->contractAttachments()->findOrFail($attachmentId);
        $path = public_path($attachment->file_path);
        abort_unless(is_file($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            return response()->download($path, $attachment->original_name);
        }

        return response()->file($path, [
            'Content-Type' => mime_content_type($path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function directoryFor($owner)
    {
        return $owner instanceof MegaDealer
            ? 'uploads/md_contracts'
            : 'uploads/dealer_contracts';
    }
}
