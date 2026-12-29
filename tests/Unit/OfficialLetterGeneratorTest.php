<?php

use App\Models\AppSetting;
use App\Models\Document;
use App\Models\Official;
use App\Models\User;
use App\Services\LetterTemplateLibrary;
use App\Services\OfficialLetterPdfService;
use App\Services\PdfSignatureService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use setasign\Fpdi\Fpdi;

uses(Tests\TestCase::class);

beforeEach(function () {
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => ':memory:',
    ]);
    DB::purge('sqlite');
    DB::reconnect('sqlite');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->string('role')->default('otoritas');
        $table->string('position', 120)->nullable();
        $table->boolean('is_active')->default(true);
        $table->unsignedBigInteger('invited_by')->nullable();
        $table->timestamp('activated_at')->nullable();
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('officials', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('name');
        $table->string('position')->nullable();
        $table->string('signature_img')->nullable();
        $table->string('stamp_img')->nullable();
        $table->timestamps();
    });

    Schema::create('documents', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->unsignedBigInteger('official_id')->nullable();
        $table->string('title');
        $table->string('letter_number', 120)->nullable();
        $table->string('recipient', 255)->nullable();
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

    Schema::create('document_signatures', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('document_id');
        $table->unsignedBigInteger('official_id');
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

    Schema::create('document_encryptions', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('document_id');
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

    Schema::create('app_settings', function (Blueprint $table) {
        $table->id();
        $table->string('key', 100)->unique();
        $table->text('value')->nullable();
        $table->timestamps();
    });

    Schema::create('document_collaborators', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('document_id');
        $table->unsignedBigInteger('user_id');
        $table->unsignedBigInteger('invited_by')->nullable();
        $table->string('signer_label', 100)->nullable();
        $table->string('status', 30)->default('pending');
        $table->timestamp('signed_at')->nullable();
        $table->timestamps();
    });
});

test('LetterTemplateLibrary provides 30 templates and formats Indonesian date & Roman month', function () {
    $templates = LetterTemplateLibrary::all();
    expect($templates)->toHaveCount(30);
    expect(LetterTemplateLibrary::toRomanMonth(12))->toBe('XII');
    expect(LetterTemplateLibrary::formatIndonesianDate(new DateTimeImmutable('2026-12-22')))->toBe('22 Desember 2026');
});

test('OfficialLetterPdfService sanitizes XSS and generates FPDI-compatible multi-page PDF ready for E-TTD', function () {
    $service = app(OfficialLetterPdfService::class);
    $signerService = app(PdfSignatureService::class);

    $sanitized = $service->sanitizeBodyHtml('<p onclick="alert(1)">Halo <strong>Yota</strong></p><script>evil()</script>');
    expect($sanitized)->toContain('<p>Halo <strong>Yota</strong></p>');
    expect($sanitized)->not->toContain('<script>');
    expect($sanitized)->not->toContain('onclick');

    $user = User::create([
        'name'              => 'Tri Febriansah',
        'email'             => 'tri@siyota.or.id',
        'password'          => Hash::make('password123'),
        'role'              => 'otoritas',
        'position'          => 'Direktur Eksekutif',
        'is_active'         => true,
        'email_verified_at' => now(),
    ]);
    $official = Official::create([
        'user_id'  => $user->id,
        'name'     => 'Tri Febriansah',
        'position' => 'Direktur Eksekutif',
    ]);

    // Buat isi surat panjang (2 halaman) memakai template pertama
    $tpl = LetterTemplateLibrary::all()[0];
    $longBody = $tpl['body_html'] . str_repeat('<p>Pembahasan lanjutan mengenai tata kelola kolaborasi, keamanan data, infrastruktur digital, dan implementasi program pemberdayaan masyarakat berbasis teknologi tepat guna di lingkungan Yota Adiwidya Center.</p>', 8);

    $this->withoutExceptionHandling();
    $response = $this->actingAs($user)->post(route('letters.store'), [
        'letter_date'     => '2026-12-22',
        'city'            => 'Bandung',
        'nomor_surat'     => '0109/YAC/B-040/ADM/XII/2026',
        'lampiran'        => '-',
        'perihal'         => 'Tanggapan dan Penerimaan Prinsip Penawaran Kolaborasi',
        'recipient'       => 'Pimpinan Bumiwarga Indonesia',
        'recipient_place' => 'Di tempat',
        'salutation'      => 'Salam Inovasi dan Pengetahuan,',
        'body_html'       => $longBody,
        'doc_type'        => 'Surat Resmi',
        'official_id'     => $official->id,
        'signer_name'     => 'Tri Febriansah',
        'signer_position' => 'Direktur Eksekutif',
        'submit_mode'     => 'sign',
    ]);

    $doc = Document::first();
    expect($doc)->not->toBeNull();
    expect($doc->user_id)->toBe($user->id);
    expect($doc->total_pages)->toBeGreaterThanOrEqual(2);
    $response->assertRedirect(route('pdf.editor', $doc->id));

    $origFull = storage_path('app/public/' . $doc->original_file_path);
    expect(file_exists($origFull))->toBeTrue();

    // Pastikan PDF hasil DomPDF 100% terbaca FPDI dan bisa langsung disegel dengan Page-Lock Chain + QR Abadi!
    $fpdi = new Fpdi();
    expect($fpdi->setSourceFile($origFull))->toBe($doc->total_pages);

    $signed = $signerService->signDocument($doc, [[
        'official_id'       => $official->id,
        'signed_by_user_id' => $user->id,
        'signer_label'      => 'Direktur Eksekutif',
        'page_number'       => $doc->total_pages,
        'pos_x'             => 25,
        'pos_y'             => 185,
        'qr_size'           => 30,
    ]]);

    expect($signed->status)->toBe('signed');
    expect($signed->encryption->page_lock_keys)->toHaveCount($doc->total_pages);

    // Bersihkan file test
    if (file_exists($origFull)) {
        @unlink($origFull);
    }
    if ($signed->signed_file_path) {
        $sp = storage_path('app/public/' . $signed->signed_file_path);
        if (file_exists($sp)) {
            @unlink($sp);
        }
    }
});

test('Admin can set custom starting letter number and export outgoing letters recap as CSV', function () {
    $admin = User::create([
        'name'              => 'Admin YOTA',
        'email'             => 'admin-csv@siyota.or.id',
        'password'          => Hash::make('password123'),
        'role'              => 'admin',
        'position'          => 'Administrator',
        'is_active'         => true,
        'email_verified_at' => now(),
    ]);
    $official = Official::create(['user_id' => $admin->id, 'name' => 'Tri Febriansah', 'position' => 'Direktur']);

    // 1. Admin set nomor surat mulai dari 250 (4 digit -> 0250)
    $this->actingAs($admin)
        ->post(route('admin.users.letter-numbering'), [
            'next_number' => 250,
            'padding'     => 4,
        ])
        ->assertSessionHas('success');

    expect(AppSetting::getNextLetterNumber())->toBe(250);
    expect(AppSetting::formatLetterSequence(AppSetting::getNextLetterNumber()))->toBe('0250');

    // 2. Buat surat keluar baru -> counter otomatis maju ke 251
    $this->actingAs($admin)->post(route('letters.store'), [
        'letter_date'     => '2026-12-24',
        'city'            => 'Bandung',
        'nomor_surat'     => '0250/YAC/B/ADM/XII/2026',
        'lampiran'        => '-',
        'perihal'         => 'Permohonan Izin Kegiatan Riset',
        'recipient'       => 'Kepala Dinas Pendidikan',
        'recipient_place' => 'Di tempat',
        'salutation'      => 'Salam Inovasi dan Pengetahuan,',
        'body_html'       => '<p>Dengan ini kami mengajukan permohonan izin kegiatan riset.</p>',
        'doc_type'        => 'Surat Izin',
        'official_id'     => $official->id,
        'signer_name'     => 'Tri Febriansah',
        'signer_position' => 'Direktur',
        'submit_mode'     => 'sign',
    ]);

    expect(AppSetting::getNextLetterNumber())->toBe(251);

    // 3. Export CSV Rekapan Surat Keluar
    $csvResp = $this->actingAs($admin)->get(route('letters.export-csv'));
    $csvResp->assertOk();
    expect($csvResp->headers->get('content-type'))->toContain('text/csv');

    $csvContent = $csvResp->streamedContent();
    expect(str_starts_with($csvContent, "\xEF\xBB\xBF"))->toBeTrue();
    expect($csvContent)->toContain('0250/YAC/B/ADM/XII/2026');
    expect($csvContent)->toContain('Permohonan Izin Kegiatan Riset');
    expect($csvContent)->toContain('Kepala Dinas Pendidikan');

    // Cleanup file test
    $doc = Document::first();
    if ($doc?->original_file_path) {
        $p = storage_path('app/public/' . $doc->original_file_path);
        if (file_exists($p)) {
            @unlink($p);
        }
    }
});
