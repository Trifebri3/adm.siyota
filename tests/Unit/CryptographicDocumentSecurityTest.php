<?php

use App\Models\Document;
use App\Models\Official;
use App\Models\User;
use App\Services\CryptoKeyService;
use App\Services\EternalQrService;
use App\Services\PdfCompressionService;
use App\Services\PdfSignatureService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use setasign\Fpdi\Fpdi;

uses(Tests\TestCase::class);

beforeEach(function () {
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => ':memory:',
    ]);
    \Illuminate\Support\Facades\DB::purge('sqlite');
    \Illuminate\Support\Facades\DB::reconnect('sqlite');

    // Pastikan tabel dasar tersedia untuk in-memory SQLite testing
    if (!Schema::hasTable('documents')) {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('official_id')->nullable();
            $table->string('title');
            $table->string('doc_type')->default('Surat Resmi');
            $table->string('original_file_path');
            $table->string('signed_file_path')->nullable();
            $table->string('checksum')->nullable();
            $table->string('hash_final')->nullable();
            $table->string('chain_root_hash', 128)->nullable();
            $table->text('ed25519_signature')->nullable();
            $table->string('verification_token')->unique();
            $table->float('pos_x')->default(20);
            $table->float('pos_y')->default(20);
            $table->float('qr_size')->default(35);
            $table->unsignedInteger('total_pages')->default(1);
            $table->unsignedBigInteger('original_size_bytes')->nullable();
            $table->unsignedBigInteger('compressed_size_bytes')->nullable();
            $table->string('watermark_text')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('officials')) {
        Schema::create('officials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('name');
            $table->string('position')->nullable();
            $table->string('signature_img')->nullable();
            $table->string('stamp_img')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('document_encryptions')) {
        Schema::create('document_encryptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id');
            $table->string('original_hash')->nullable();
            $table->string('sealed_hash');
            $table->string('algorithm')->default('sha256');
            $table->unsignedInteger('total_pages')->default(1);
            $table->json('page_hashes')->nullable();
            $table->json('page_lock_keys')->nullable();
            $table->string('chain_root_hash', 128)->nullable();
            $table->text('ed25519_signature')->nullable();
            $table->string('public_key_fingerprint', 64)->nullable();
            $table->timestamp('sealed_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('document_signatures')) {
        Schema::create('document_signatures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id');
            $table->foreignId('official_id');
            $table->unsignedBigInteger('signed_by_user_id')->nullable();
            $table->string('signer_label', 100)->nullable();
            $table->unsignedInteger('page_number')->default(1);
            $table->float('pos_x')->default(20);
            $table->float('pos_y')->default(20);
            $table->float('qr_size')->default(35);
            $table->uuid('signature_uuid')->unique();
            $table->text('eternal_qr_payload')->nullable();
            $table->text('ed25519_signature')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();
        });
    }
});

function createSampleMultiPagePdf(string $path, int $pages = 3): void
{
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }

    $pdf = new \FPDF();
    $pdf->SetCompression(false); // Sengaja tidak dikompresi untuk menguji kompresor
    for ($i = 1; $i <= $pages; $i++) {
        $pdf->AddPage('P', 'A4');
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 12, "YOTA ADIWIDYA CENTER - HALAMAN {$i} DARI {$pages}", 0, 1, 'C');
        $pdf->SetFont('Arial', '', 11);
        $pdf->MultiCell(0, 7, str_repeat("Isi dokumen resmi rahasia halaman {$i}. ", 25));
    }
    $pdf->Output('F', $path);
}

test('Ed25519 page-lock chain detects any single-page tampering', function () {
    $crypto = app(CryptoKeyService::class);

    $hashesOriginal = [
        1 => hash('sha256', 'page-1-content'),
        2 => hash('sha256', 'page-2-content'),
        3 => hash('sha256', 'page-3-content'),
    ];

    $chain1 = $crypto->buildPageChain('doc-uuid-123', hash('sha256', 'orig'), $hashesOriginal);

    expect($chain1['pages'])->toHaveCount(3);
    expect($chain1['pages'][1]['lock_key'])->toStartWith('YK-P1-');
    expect($chain1['pages'][2]['lock_key'])->toStartWith('YK-P2-');
    expect($chain1['pages'][3]['lock_key'])->toStartWith('YK-P3-');

    // Modifikasi 1 byte di halaman 1 -> harus mengubah chain halaman 1, 2, 3, dan Master Root Hash!
    $hashesTampered = $hashesOriginal;
    $hashesTampered[1] = hash('sha256', 'page-1-TAMPERED');
    $chain2 = $crypto->buildPageChain('doc-uuid-123', hash('sha256', 'orig'), $hashesTampered);

    expect($chain2['pages'][1]['lock_key'])->not->toBe($chain1['pages'][1]['lock_key']);
    expect($chain2['pages'][2]['chain_hash'])->not->toBe($chain1['pages'][2]['chain_hash']);
    expect($chain2['chain_root_hash'])->not->toBe($chain1['chain_root_hash']);
});

test('Eternal QR generates valid local PNG and verifies offline with tamper detection', function () {
    $eternalQr = app(EternalQrService::class);
    $crypto = app(CryptoKeyService::class);

    $official = Official::create(['name' => 'Dr. Tri Febriansyah', 'position' => 'Direktur']);
    $doc = Document::create([
        'official_id'        => $official->id,
        'title'              => 'Surat Keputusan Kolaborasi Strategis',
        'doc_type'           => 'Surat Keputusan',
        'original_file_path' => 'documents/originals/dummy.pdf',
        'status'             => 'pending',
    ]);

    $sig = $doc->signatures()->create([
        'official_id'  => $official->id,
        'signer_label' => 'Menyetujui',
        'page_number'  => 3,
        'pos_x'        => 140,
        'pos_y'        => 210,
        'qr_size'      => 35,
        'signed_at'    => now(),
    ]);

    $built = $eternalQr->buildEternalQrPayload($doc, $sig, $official, hash('sha256', 'root'), 3);

    // 1. Verifikasi offline (tanpa DB) harus VALID
    $verified = $eternalQr->verifyEternalToken($built['qr_content'], $crypto->getPublicKeyBase64Url());
    expect($verified['valid'])->toBeTrue();
    expect($verified['payload']['pg'])->toBe('3/3');
    expect($verified['payload']['Penandatangan'])->toContain('Tri Febriansyah');

    // 2. Modifikasi 1 karakter pada payload -> harus TIDAK VALID
    $tampered = substr($built['eternal_token'], 0, 15) . 'X' . substr($built['eternal_token'], 16);
    $failed = $eternalQr->verifyEternalToken($tampered, $crypto->getPublicKeyBase64Url());
    expect($failed['valid'])->toBeFalse();

    // 3. Render PNG lokal (tanpa API eksternal) harus menghasilkan header PNG valid
    $png = $eternalQr->generateQrPng($built['qr_content'], 400, public_path('logo-yota.png'), 'Q');
    expect(substr($png, 0, 4))->toBe("\x89PNG");
});

test('PDF compression reduces uncompressed PDF size and preserves page count', function () {
    $compressor = app(PdfCompressionService::class);
    $tmpPdf = storage_path('app/public/documents/originals/test_compress_' . uniqid() . '.pdf');

    createSampleMultiPagePdf($tmpPdf, 3);

    try {
        $result = $compressor->compress($tmpPdf);
        expect($result['total_pages'])->toBe(3);
        expect($result['compressed_size'])->toBeLessThan($result['original_size']);
        expect($result['saved_percent'])->toBeGreaterThan(0);
    } finally {
        if (file_exists($tmpPdf)) {
            @unlink($tmpPdf);
        }
    }
});

test('Multi-page multi-TTD signing locks preceding pages and embeds unique Eternal QRs', function () {
    $signerService = app(PdfSignatureService::class);
    $eternalQr = app(EternalQrService::class);

    $official1 = Official::create(['name' => 'Ketua Yayasan', 'position' => 'Ketua']);
    $official2 = Official::create(['name' => 'Sekretaris Umum', 'position' => 'Sekretaris']);

    $relPath = 'documents/originals/test_multi_' . uniqid() . '.pdf';
    $fullOrigPath = storage_path('app/public/' . $relPath);
    createSampleMultiPagePdf($fullOrigPath, 3);

    $doc = Document::create([
        'official_id'        => $official1->id,
        'title'              => 'MoU Kerjasama Multi Pihak 2026',
        'doc_type'           => 'MOU',
        'original_file_path' => $relPath,
        'checksum'           => hash_file('sha256', $fullOrigPath),
        'status'             => 'pending',
    ]);

    try {
        // 3 TTD: 1 di halaman 2, 2 di halaman 3 (kiri & kanan)
        $signedDoc = $signerService->signDocument($doc, [
            [
                'official_id'  => $official1->id,
                'signer_label' => 'Paraf Halaman 2',
                'page_number'  => 2,
                'pos_x'        => 150,
                'pos_y'        => 230,
                'qr_size'      => 28,
            ],
            [
                'official_id'  => $official1->id,
                'signer_label' => 'Pihak Pertama',
                'page_number'  => 3,
                'pos_x'        => 30,
                'pos_y'        => 200,
                'qr_size'      => 35,
            ],
            [
                'official_id'  => $official2->id,
                'signer_label' => 'Pihak Kedua',
                'page_number'  => 3,
                'pos_x'        => 140,
                'pos_y'        => 200,
                'qr_size'      => 35,
            ],
        ]);

        expect($signedDoc->status)->toBe('signed');
        expect($signedDoc->total_pages)->toBe(3);
        expect($signedDoc->signatures)->toHaveCount(3);
        expect($signedDoc->chain_root_hash)->not->toBeNull();
        expect($signedDoc->ed25519_signature)->not->toBeNull();

        // Setiap TTD harus memiliki UUID unik & QR Abadi valid offline
        $uuids = $signedDoc->signatures->pluck('signature_uuid')->unique();
        expect($uuids)->toHaveCount(3);

        foreach ($signedDoc->signatures as $sig) {
            $check = $eternalQr->verifyEternalToken($sig->eternal_qr_payload);
            expect($check['valid'])->toBeTrue();
        }

        // Encryption record harus menyimpan kunci kriptografi untuk SEMUA 3 halaman
        $enc = $signedDoc->encryption;
        expect($enc)->not->toBeNull();
        expect($enc->page_lock_keys)->toHaveCount(3);
        expect($enc->page_lock_keys[1]['lock_key'])->toStartWith('YK-P1-');
        expect($enc->page_lock_keys[2]['lock_key'])->toStartWith('YK-P2-');
        expect($enc->page_lock_keys[3]['lock_key'])->toStartWith('YK-P3-');

        // File PDF hasil TTD harus valid, 3 halaman, dan hash cocok 100%
        $signedFullPath = storage_path('app/public/' . $signedDoc->signed_file_path);
        expect(file_exists($signedFullPath))->toBeTrue();
        expect(hash_file('sha256', $signedFullPath))->toBe($signedDoc->hash_final);

        $fpdi = new Fpdi();
        expect($fpdi->setSourceFile($signedFullPath))->toBe(3);
    } finally {
        if (file_exists($fullOrigPath)) {
            @unlink($fullOrigPath);
        }
        if ($doc->fresh()?->signed_file_path) {
            $p = storage_path('app/public/' . $doc->fresh()->signed_file_path);
            if (file_exists($p)) {
                @unlink($p);
            }
        }
    }
});
