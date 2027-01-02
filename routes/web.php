<?php

use App\Http\Controllers\Admin\PdfSignController;
use App\Http\Controllers\Admin\SecurityDoubleCheckController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\YotaCoreSsoController;
use App\Http\Controllers\DocumentAttachmentController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\InvitationAcceptController;
use App\Http\Controllers\LetterBuilderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicVerificationController;
use App\Http\Controllers\QrSignatureController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

// --- PUBLIC ROUTES (Tanpa Login) ---
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    // Jika dibuka tanpa parameter ?local=1, arahkan ke SIYOTA Access agar tim cukup 1x login
    if (! request()->boolean('local')) {
        return redirect()->away(rtrim((string) config('yota.access_url', 'https://access.siyota.or.id'), '/').'/?next=adm');
    }

    return view('auth.login');
});

// Alamat Login Khusus Admin (akses langsung tanpa redirect ke SIYOTA Access)
Route::get('/admin/login', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('auth.login', ['adminPortal' => true]);
})->name('admin.login');

Route::redirect('/masuk-admin', '/admin/login');

// SIYOTA Internal Workspace SSO (Core OIDC + PKCE S256) & Internal Status API
Route::get('/auth/yota/redirect', [YotaCoreSsoController::class, 'redirect'])->name('adm.sso.redirect');
Route::get('/auth/yota/callback', [YotaCoreSsoController::class, 'callback'])->name('adm.sso.callback');
Route::post('/auth/backchannel-logout', [YotaCoreSsoController::class, 'backchannelLogout'])->name('adm.sso.backchannel-logout');
Route::get('/api/v1/internal/status', [YotaCoreSsoController::class, 'internalStatus'])->name('adm.internal.status');

// Route Aktivasi Undangan Email (Berlaku 1 Kali Klik)
Route::get('/invite/{token}', [InvitationAcceptController::class, 'show'])->name('invitation.show');
Route::post('/invite/{token}', [InvitationAcceptController::class, 'accept'])->name('invitation.accept');

// Route Verifikasi QR Online + File Integrity
Route::get('/verify/{token}', [PublicVerificationController::class, 'verify'])->name('verify');
Route::post('/verify/file-check/{token}', [PublicVerificationController::class, 'checkFileIntegrity'])->name('verify.file-check');

// Route Verifikasi Kriptografi Lampiran PDF
Route::get('/verify-lampiran/{token}', [PublicVerificationController::class, 'verifyAttachment'])->name('verify.attachment');
Route::post('/verify-lampiran/file-check/{token}', [PublicVerificationController::class, 'checkAttachmentFileIntegrity'])->name('verify.attachment.file-check');

// Route Verifikasi Stiker TTD QR (Tanpa Upload Dokumen & TTD Global Announcement)
Route::get('/verify-stiker/{token}', [QrSignatureController::class, 'verify'])->name('verify.sticker');
Route::post('/verify-stiker/{token}/unlock', [QrSignatureController::class, 'unlock'])->name('verify.sticker.unlock');

// Route Verifikasi QR Abadi (Offline Cryptographic Verifier & Public Key)
Route::match(['get', 'post'], '/verify-offline', [PublicVerificationController::class, 'offlineVerifier'])->name('verify.offline');
Route::get('/verify-public-key', [PublicVerificationController::class, 'publicKey'])->name('verify.public-key');
Route::get('/verify-offline-tool', [PublicVerificationController::class, 'downloadOfflineVerifier'])->name('verify.offline-tool');

// --- PROTECTED ROUTES (Harus Login & Akun Aktif) ---
Route::middleware(['auth', 'active', 'verified'])->group(function () {

    // Dashboard Utama
    Route::view('dashboard', 'dashboard')->name('dashboard');

    // Grouping Fitur Administrasi Surat (Terisolasi per User)
    Route::prefix('surat')->group(function () {
        Volt::route('/arsip', 'pages.surat.arsip-surat')->name('admin.arsip');

        Route::middleware(['can:access-signature'])->group(function () {
            Volt::route('/buat', 'pages.surat.buat-surat')->name('surat.buat');
            Volt::route('/atur-posisi/{document}', 'pages.surat.atur-posisi')->name('surat.atur-posisi');
        });
    });

    // Profile Management
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Protected Document Upload, Multi-Page PDF Editor, & Stage 2 Ultra Secret (Terisolasi per User)
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/pdf-editor/{id}', [PdfSignController::class, 'edit'])->name('pdf.editor');
    Route::get('/pdf-editor/{id}/source', [PdfSignController::class, 'streamSource'])->name('pdf.source');
    Route::post('/pdf-sign/{id}', [PdfSignController::class, 'process'])->name('pdf.process');
    Route::post('/pdf-editor/{document}/collaborators', [PdfSignController::class, 'inviteCollaborator'])->name('pdf.collaborators.invite');
    Route::delete('/pdf-editor/{document}/collaborators/{collaborator}', [PdfSignController::class, 'removeCollaborator'])->name('pdf.collaborators.remove');

    Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
    Route::post('/documents/store', [DocumentController::class, 'store'])->name('documents.store');

    // Menu Lampiran PDF (Terkoneksi ke Surat, Kompresi Otomatis & Verifikasi Kriptografi Ed25519)
    Route::get('/lampiran', [DocumentAttachmentController::class, 'index'])->name('attachments.index');
    Route::post('/lampiran', [DocumentAttachmentController::class, 'store'])->name('attachments.store');
    Route::get('/lampiran/{attachment}/download', [DocumentAttachmentController::class, 'download'])->name('attachments.download');
    Route::delete('/lampiran/{attachment}', [DocumentAttachmentController::class, 'destroy'])->name('attachments.destroy');

    // Pembuat Surat Resmi Otomatis (Word-like Editor + 30 Template + PDF A4 Resmi + Export CSV)
    Route::get('/letters/create', [LetterBuilderController::class, 'create'])->name('letters.create');
    Route::post('/letters/preview', [LetterBuilderController::class, 'preview'])->name('letters.preview');
    Route::post('/letters/store', [LetterBuilderController::class, 'store'])->name('letters.store');
    Route::get('/letters/export-csv', [LetterBuilderController::class, 'exportCsv'])->name('letters.export-csv');

    // Halaman Upload Ulang untuk Double Check (Tahap 2 Ultra Secret)
    Route::get('/verify-step-2/{document}', [SecurityDoubleCheckController::class, 'show'])->name('documents.double-check');
    Route::post('/verify-step-2/{document}', [SecurityDoubleCheckController::class, 'verifyAndWatermark'])->name('documents.process-step-2');

    // Pembuat Stiker TTD QR Downloadable (Dokumen Sekret & TTD Global Announcement)
    Route::get('/ttd-qr', [QrSignatureController::class, 'index'])->name('qr-signatures.index');
    Route::post('/ttd-qr', [QrSignatureController::class, 'store'])->name('qr-signatures.store');
    Route::get('/ttd-qr/{qrSignature}/download-svg', [QrSignatureController::class, 'downloadSvg'])->name('qr-signatures.download-svg');
    Route::patch('/ttd-qr/{qrSignature}/toggle', [QrSignatureController::class, 'toggleStatus'])->name('qr-signatures.toggle');
    Route::delete('/ttd-qr/{qrSignature}', [QrSignatureController::class, 'destroy'])->name('qr-signatures.destroy');
});

// --- ADMIN PANEL (Manajemen User, Undangan Email 1x Klik, Penomoran Surat, & Status Akun) ---
Route::middleware(['auth', 'active', 'can:manage-users'])->prefix('admin/users')->name('admin.users.')->group(function () {
    Route::get('/', [UserManagementController::class, 'index'])->name('index');
    Route::post('/letter-numbering', [UserManagementController::class, 'updateLetterNumbering'])->name('letter-numbering');
    Route::post('/invite', [UserManagementController::class, 'invite'])->name('invite');
    Route::patch('/{user}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('toggle-status');
    Route::patch('/{user}/role-position', [UserManagementController::class, 'updateRolePosition'])->name('update-role');
    Route::post('/invitations/{invitation}/resend', [UserManagementController::class, 'resendInvite'])->name('invitations.resend');
    Route::delete('/invitations/{invitation}/revoke', [UserManagementController::class, 'revokeInvite'])->name('invitations.revoke');
});

require __DIR__.'/auth.php';
