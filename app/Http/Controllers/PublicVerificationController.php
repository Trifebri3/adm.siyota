<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\CryptoKeyService;
use App\Services\EternalQrService;
use Illuminate\Http\Request;

class PublicVerificationController extends Controller
{
    public function verify($token, CryptoKeyService $crypto)
    {
        $document = Document::with(['official', 'signatures.official', 'encryption'])
            ->where('verification_token', $token)
            ->firstOrFail();

        $validationLevel = ($document->status === 'ultra_secret') ? 2 : 1;
        $publicKeyFingerprint = $crypto->getPublicKeyFingerprint();
        $publicKeyBase64Url = $crypto->getPublicKeyBase64Url();

        return view('public.verify-result', compact(
            'document',
            'validationLevel',
            'publicKeyFingerprint',
            'publicKeyBase64Url'
        ));
    }

    public function checkFileIntegrity(Request $request, $token)
    {
        $request->validate([
            'document_file' => 'required|mimes:pdf|max:20480',
        ]);

        $document = Document::with('encryption')->where('verification_token', $token)->firstOrFail();

        $uploadedFileHash = hash_file('sha256', $request->file('document_file')->getRealPath());

        // Cocokkan dengan hash file final/tersegel (Level 2 Ultra Secret maupun Level 1 Signed)
        $expectedHash = null;
        if ($document->status === 'ultra_secret' && $document->encryption?->sealed_hash) {
            $expectedHash = $document->encryption->sealed_hash;
        } elseif ($document->hash_final) {
            $expectedHash = $document->hash_final;
        } elseif ($document->encryption?->sealed_hash) {
            $expectedHash = $document->encryption->sealed_hash;
        } else {
            $expectedHash = $document->checksum;
        }

        if ($expectedHash && hash_equals($expectedHash, $uploadedFileHash)) {
            return back()->with('integrity_status', 'match');
        }

        return back()->with('integrity_status', 'mismatch');
    }

    /**
     * Halaman Verifikasi QR Abadi secara Offline / Cryptographic-Only (tanpa cek DB).
     */
    public function offlineVerifier(Request $request, EternalQrService $eternalQr, CryptoKeyService $crypto)
    {
        $result = null;
        $rawInput = $request->input('qr_token', '');

        if ($request->isMethod('post') && !empty(trim((string) $rawInput))) {
            $customPubKey = $request->filled('public_key') ? trim((string) $request->input('public_key')) : null;
            $result = $eternalQr->verifyEternalToken($rawInput, $customPubKey);
        }

        return view('public.verify-offline', [
            'result'               => $result,
            'rawInput'             => $rawInput,
            'publicKeyBase64Url'   => $crypto->getPublicKeyBase64Url(),
            'publicKeyFingerprint' => $crypto->getPublicKeyFingerprint(),
        ]);
    }

    /**
     * Endpoint JSON Public Key Ed25519 resmi YOTA untuk diarsipkan publik / auditor.
     */
    public function publicKey(CryptoKeyService $crypto)
    {
        return response()->json([
            'issuer'              => 'YOTA Adiwidya Center',
            'algorithm'           => 'Ed25519',
            'protocol'            => EternalQrService::PROTOCOL_PREFIX,
            'public_key_b64url'   => $crypto->getPublicKeyBase64Url(),
            'public_key_hex'      => $crypto->getPublicKeyHex(),
            'fingerprint_sha256'  => $crypto->getPublicKeyFingerprint(),
            'note'                => 'Simpan Public Key ini untuk memverifikasi QR Abadi YOTA secara 100% offline selamanya.',
        ]);
    }

    /**
     * Download alat verifikasi HTML tunggal (100% offline, tanpa server, tanpa internet).
     */
    public function downloadOfflineVerifier(CryptoKeyService $crypto)
    {
        $pubKeyB64Url = $crypto->getPublicKeyBase64Url();
        $fingerprint = $crypto->getPublicKeyFingerprint();

        $html = view('public.offline-tool-standalone', [
            'publicKeyBase64Url'   => $pubKeyB64Url,
            'publicKeyFingerprint' => $fingerprint,
        ])->render();

        return response($html, 200, [
            'Content-Type'        => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="YOTA-Eternal-QR-Verifier-Offline.html"',
        ]);
    }
}
