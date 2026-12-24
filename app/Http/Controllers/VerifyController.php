<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VerifyController extends Controller
{
    public function check($token)
    {
        // 1. Cari dokumen berdasarkan token unik di QR
        $document = Document::with('official')->where('verification_token', $token)->firstOrFail();

        // 2. Cek integritas file (Kriptografi)
        $filePath = storage_path('app/public/' . $document->signed_file_path);
        $isValid = false;

        if (file_exists($filePath)) {
            $currentHash = hash_file('sha256', $filePath);
            // Bandingkan hash saat ini dengan hash saat pertama kali ditandatangani
            $isValid = ($currentHash === $document->hash_final);
        }

        return view('verify-result', compact('document', 'isValid'));
    }
}
