<?php

use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\Official;
use App\Models\User;
use App\Services\EternalQrService;
use Illuminate\Http\UploadedFile;

function makeSamplePdfContent(int $pages = 2): string
{
    $pdf = new \FPDF();
    $pdf->SetCompression(false); // Sengaja tanpa kompresi agar kompresor bisa mengecilkan ukurannya
    for ($i = 1; $i <= $pages; $i++) {
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', 'B', 14);
        $pdf->Cell(0, 10, "Lampiran Uji Halaman {$i}", 0, 1);
        $pdf->SetFont('Helvetica', '', 11);
        $pdf->MultiCell(0, 6, str_repeat("Isi dokumen lampiran resmi Yota Adiwidya Center halaman {$i}. ", 25));
    }

    return $pdf->Output('S');
}

function createSampleDocument(User $owner): Document
{
    $official = Official::create([
        'user_id'  => $owner->id,
        'name'     => 'Dr. Budi Santoso',
        'position' => 'Direktur Eksekutif',
    ]);

    return Document::create([
        'user_id'            => $owner->id,
        'official_id'        => $official->id,
        'title'              => 'Surat Keputusan Program Beasiswa 2026',
        'letter_number'      => '001/SK/YOTA/XII/2026',
        'doc_type'           => 'Surat Keputusan',
        'original_file_path' => 'documents/originals/dummy.pdf',
        'checksum'           => hash('sha256', 'dummy-surat-' . uniqid()),
        'status'             => 'signed',
    ]);
}

it('can open menu lampiran and upload a PDF attachment connected to a surat with compression and Ed25519 verification', function () {
    $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
    $document = createSampleDocument($user);

    $this->actingAs($user)
        ->get(route('attachments.index'))
        ->assertOk()
        ->assertSee('Menu Lampiran Surat')
        ->assertSee($document->letter_number)
        ->assertSee($document->title);

    $pdfBytes = makeSamplePdfContent(2);
    $uploaded = UploadedFile::fake()->createWithContent('daftar-peserta.pdf', $pdfBytes);

    $response = $this->actingAs($user)->post(route('attachments.store'), [
        'document_id' => $document->id,
        'title'       => 'Lampiran I - Daftar Peserta',
        'description' => 'Daftar resmi penerima beasiswa',
        'file'        => $uploaded,
    ]);

    $response->assertRedirect(route('attachments.index'));
    $response->assertSessionHas('success');

    $attachment = DocumentAttachment::where('document_id', $document->id)->first();
    expect($attachment)->not->toBeNull();
    expect($attachment->title)->toBe('Lampiran I - Daftar Peserta');
    expect($attachment->total_pages)->toBe(2);
    expect($attachment->original_size_bytes)->toBeGreaterThan(0);
    expect($attachment->compressed_size_bytes)->toBeGreaterThan(0);
    expect($attachment->chain_root_hash)->not->toBeEmpty();
    expect($attachment->ed25519_signature)->not->toBeEmpty();
    expect($attachment->page_lock_keys)->toHaveCount(2);

    $storedPath = storage_path('app/public/' . $attachment->file_path);
    expect(file_exists($storedPath))->toBeTrue();
    expect(hash_file('sha256', $storedPath))->toBe($attachment->sealed_hash);

    // Verifikasi offline token Eternal QR lampiran
    $eternalQr = app(EternalQrService::class);
    $verifyToken = $eternalQr->verifyEternalToken($attachment->eternal_qr_payload);
    expect($verifyToken['valid'])->toBeTrue();

    // Halaman verifikasi publik lampiran
    $this->get(route('verify.attachment', $attachment->verification_token))
        ->assertOk()
        ->assertSee('Lampiran Terverifikasi')
        ->assertSee('Lampiran I - Daftar Peserta')
        ->assertSee($document->title)
        ->assertSee('VALID');

    // Halaman verifikasi surat induk ikut menampilkan lampiran terhubung
    $this->get(route('verify', $document->verification_token))
        ->assertOk()
        ->assertSee('Lampiran I - Daftar Peserta');

    // Cek integritas file PDF lampiran (cocok & tidak cocok)
    $sealedUpload = UploadedFile::fake()->createWithContent('sealed.pdf', file_get_contents($storedPath));
    $this->post(route('verify.attachment.file-check', $attachment->verification_token), [
        'document_file' => $sealedUpload,
    ])->assertSessionHas('integrity_status', 'match');

    $tamperedUpload = UploadedFile::fake()->createWithContent('tampered.pdf', makeSamplePdfContent(1));
    $this->post(route('verify.attachment.file-check', $attachment->verification_token), [
        'document_file' => $tamperedUpload,
    ])->assertSessionHas('integrity_status', 'mismatch');

    // Verifikasi via pusat verifikasi offline (upload PDF lampiran langsung)
    $sealedUpload2 = UploadedFile::fake()->createWithContent('sealed2.pdf', file_get_contents($storedPath));
    $this->post(route('verify.offline'), [
        'pdf_file' => $sealedUpload2,
    ])->assertOk()->assertSee('Lampiran PDF Asli &amp; Terverifikasi', false);

    // Download lampiran
    $this->actingAs($user)
        ->get(route('attachments.download', $attachment->id))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    // Hapus lampiran & bersihkan file
    $this->actingAs($user)
        ->delete(route('attachments.destroy', $attachment->id))
        ->assertRedirect();

    expect(DocumentAttachment::find($attachment->id))->toBeNull();
    expect(file_exists($storedPath))->toBeFalse();
});

it('rejects non-PDF files and spoofed PDF files for attachments', function () {
    $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
    $document = createSampleDocument($user);

    // 1. Tolak file gambar / teks
    $txtFile = UploadedFile::fake()->createWithContent('catatan.txt', 'Halo bukan PDF');
    $this->actingAs($user)
        ->post(route('attachments.store'), [
            'document_id' => $document->id,
            'title'       => 'Lampiran Salah Format',
            'file'        => $txtFile,
        ])
        ->assertSessionHasErrors('file');

    // 2. Tolak file berekstensi .pdf tapi bukan header %PDF- (spoofed)
    $fakePdf = UploadedFile::fake()->createWithContent('palsu.pdf', 'NOT A REAL PDF FILE');
    $this->actingAs($user)
        ->post(route('attachments.store'), [
            'document_id' => $document->id,
            'title'       => 'Lampiran PDF Palsu',
            'file'        => $fakePdf,
        ])
        ->assertSessionHasErrors('file');

    expect(DocumentAttachment::count())->toBe(0);
});

it('enforces workspace isolation between non-admin users', function () {
    $owner = User::factory()->create(['role' => 'user', 'is_active' => true]);
    $otherUser = User::factory()->create(['role' => 'user', 'is_active' => true]);
    $document = createSampleDocument($owner);

    $pdfUpload = UploadedFile::fake()->createWithContent('unauthorized.pdf', makeSamplePdfContent(1));

    $this->actingAs($otherUser)
        ->post(route('attachments.store'), [
            'document_id' => $document->id,
            'title'       => 'Lampiran Ilegal',
            'file'        => $pdfUpload,
        ])
        ->assertForbidden();
});
