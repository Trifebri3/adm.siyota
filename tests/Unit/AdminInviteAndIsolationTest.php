<?php

use App\Mail\DocumentCoSignInviteMail;
use App\Mail\UserInvitationMail;
use App\Models\Document;
use App\Models\DocumentCollaborator;
use App\Models\Official;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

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
        $table->string('role')->default('pemohon');
        $table->string('position', 120)->nullable();
        $table->boolean('is_active')->default(true);
        $table->unsignedBigInteger('invited_by')->nullable();
        $table->timestamp('activated_at')->nullable();
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('user_invitations', function (Blueprint $table) {
        $table->id();
        $table->string('name', 150);
        $table->string('email', 190)->index();
        $table->string('role', 50)->default('otoritas');
        $table->string('position', 120);
        $table->string('token_hash', 64)->unique();
        $table->boolean('single_click')->default(true);
        $table->unsignedInteger('duration_minutes')->default(2880);
        $table->unsignedBigInteger('invited_by')->nullable();
        $table->timestamp('expires_at');
        $table->timestamp('clicked_at')->nullable();
        $table->timestamp('used_at')->nullable();
        $table->timestamp('revoked_at')->nullable();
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
});

test('Admin can send 1-time-click email invitation and invited user activates with Official profile', function () {
    Mail::fake();

    $admin = User::create([
        'name'              => 'Super Admin',
        'email'             => 'admin@siyota.or.id',
        'password'          => Hash::make('password123'),
        'role'              => 'admin',
        'position'          => 'Administrator',
        'is_active'         => true,
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($admin)->post(route('admin.users.invite'), [
        'name'     => 'Rina Kusuma',
        'email'    => 'rina@siyota.or.id',
        'role'     => 'otoritas',
        'position' => 'Project Officer',
    ]);

    $response->assertSessionHas('success');
    $inviteUrl = session('last_invite_url');
    expect($inviteUrl)->not->toBeNull();

    // Email undangan benar-benar terkirim
    Mail::assertSent(UserInvitationMail::class, function ($mail) {
        return $mail->hasTo('rina@siyota.or.id')
            && $mail->invitation->position === 'Project Officer';
    });

    // Logout admin agar simulasi user penerima klik link undangan
    auth()->logout();

    // KLIK PERTAMA: harus berhasil (200 OK)
    $firstClick = $this->get($inviteUrl);
    $firstClick->assertOk();
    $firstClick->assertSee('Project Officer');

    // Simpan session cookie klik pertama
    $firstSessionHash = session('active_invite_hash');
    expect($firstSessionHash)->not->toBeNull();

    // KLIK KEDUA dari sesi lain (simulasi orang lain/tab baru membuka link yang sama) -> WAJIB 410 GONE!
    $this->flushSession();
    $secondClick = $this->get($inviteUrl);
    $secondClick->assertStatus(410);

    // Sesi pertama menyelesaikan aktivasi password -> WAJIB BERHASIL
    $acceptResp = $this->withSession(['active_invite_hash' => $firstSessionHash])
        ->post($inviteUrl, [
            'password'              => 'RahasiaKuat123!',
            'password_confirmation' => 'RahasiaKuat123!',
        ]);

    $acceptResp->assertRedirect(route('dashboard'));

    $createdUser = User::where('email', 'rina@siyota.or.id')->first();
    expect($createdUser)->not->toBeNull();
    expect($createdUser->position)->toBe('Project Officer');
    expect($createdUser->role)->toBe('otoritas');
    expect($createdUser->isActive())->toBeTrue();

    // Otomatis tersinkronisasi sebagai Official untuk TTD
    $official = Official::where('user_id', $createdUser->id)->first();
    expect($official)->not->toBeNull();
    expect($official->position)->toBe('Project Officer');

    // Setelah dipakai, klik lagi dari sesi manapun -> WAJIB 410 GONE
    $this->flushSession();
    $this->get($inviteUrl)->assertStatus(410);
});

test('Admin can deactivate user account which immediately blocks login and active session', function () {
    $admin = User::create([
        'name'              => 'Admin',
        'email'             => 'admin2@siyota.or.id',
        'password'          => Hash::make('password123'),
        'role'              => 'admin',
        'position'          => 'Admin',
        'is_active'         => true,
        'email_verified_at' => now(),
    ]);

    $staff = User::create([
        'name'              => 'Dedi Pratama',
        'email'             => 'dedi@siyota.or.id',
        'password'          => Hash::make('staffpass123'),
        'role'              => 'staff',
        'position'          => 'Kepala Bidang',
        'is_active'         => true,
        'email_verified_at' => now(),
    ]);

    // Admin mematikan akun staff
    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-status', $staff->id))
        ->assertSessionHas('success');

    expect($staff->fresh()->isActive())->toBeFalse();

    // Staff yang dinonaktifkan mencoba mengakses dashboard -> langsung ditendang ke login
    $this->actingAs($staff->fresh())
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    // Staff yang dinonaktifkan mencoba login ulang -> ditolak
    $this->post('/login', [
        'email'    => 'dedi@siyota.or.id',
        'password' => 'staffpass123',
    ])->assertSessionHasErrors('email');
});

test('Users are strictly isolated from other users documents while Admin has full access', function () {
    $admin = User::create([
        'name'              => 'Admin',
        'email'             => 'admin3@siyota.or.id',
        'password'          => Hash::make('password123'),
        'role'              => 'admin',
        'position'          => 'Direktur',
        'is_active'         => true,
        'email_verified_at' => now(),
    ]);

    $userA = User::create([
        'name'              => 'User A',
        'email'             => 'a@siyota.or.id',
        'password'          => Hash::make('password123'),
        'role'              => 'otoritas',
        'position'          => 'Project Officer',
        'is_active'         => true,
        'email_verified_at' => now(),
    ]);

    $userB = User::create([
        'name'              => 'User B',
        'email'             => 'b@siyota.or.id',
        'password'          => Hash::make('password123'),
        'role'              => 'otoritas',
        'position'          => 'Kepala Bidang',
        'is_active'         => true,
        'email_verified_at' => now(),
    ]);

    $docA = Document::create([
        'user_id'            => $userA->id,
        'title'              => 'Surat Rahasia User A',
        'doc_type'           => 'Surat Resmi',
        'original_file_path' => 'documents/originals/a.pdf',
        'status'             => 'pending',
    ]);

    $docB = Document::create([
        'user_id'            => $userB->id,
        'title'              => 'Surat Rahasia User B',
        'doc_type'           => 'Surat Resmi',
        'original_file_path' => 'documents/originals/b.pdf',
        'status'             => 'pending',
    ]);

    // Scope isolasi
    expect(Document::visibleTo($userA)->pluck('id')->all())->toBe([$docA->id]);
    expect(Document::visibleTo($userB)->pluck('id')->all())->toBe([$docB->id]);
    expect(Document::visibleTo($admin)->count())->toBe(2);

    // User A mencoba membuka PDF Editor dokumen milik User B -> 403 Forbidden!
    $this->actingAs($userA)
        ->get(route('pdf.editor', $docB->id))
        ->assertForbidden();

    // User A mencoba mengakses Panel Admin -> 403 Forbidden!
    $this->actingAs($userA)
        ->get(route('admin.users.index'))
        ->assertForbidden();

    // Admin bisa membuka Panel Admin -> 200 OK
    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk();
});

test('Owner can invite registered user to co-sign same document while preserving existing signatures and isolating uninvited users', function () {
    Mail::fake();

    $owner = User::create([
        'name'              => 'Andi Officer',
        'email'             => 'andi@siyota.or.id',
        'password'          => Hash::make('password123'),
        'role'              => 'otoritas',
        'position'          => 'Project Officer',
        'is_active'         => true,
        'email_verified_at' => now(),
    ]);
    $ownerOfficial = Official::create(['user_id' => $owner->id, 'name' => $owner->name, 'position' => $owner->position]);

    $coSigner = User::create([
        'name'              => 'Ibu Direktur',
        'email'             => 'direktur@siyota.or.id',
        'password'          => Hash::make('password123'),
        'role'              => 'otoritas',
        'position'          => 'Direktur',
        'is_active'         => true,
        'email_verified_at' => now(),
    ]);
    Official::create(['user_id' => $coSigner->id, 'name' => $coSigner->name, 'position' => $coSigner->position]);

    $outsider = User::create([
        'name'              => 'User Luar',
        'email'             => 'luar@siyota.or.id',
        'password'          => Hash::make('password123'),
        'role'              => 'staff',
        'position'          => 'Staff',
        'is_active'         => true,
        'email_verified_at' => now(),
    ]);

    // Buat PDF 2 halaman asli
    $relPath = 'documents/originals/test_cosign_' . uniqid() . '.pdf';
    $fullOrigPath = storage_path('app/public/' . $relPath);
    if (!is_dir(dirname($fullOrigPath))) {
        mkdir(dirname($fullOrigPath), 0775, true);
    }
    $pdf = new \FPDF();
    for ($p = 1; $p <= 2; $p++) {
        $pdf->AddPage('P', 'A4');
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, "Dokumen TTD Bersama Halaman {$p}", 0, 1);
    }
    $pdf->Output('F', $fullOrigPath);

    $doc = Document::create([
        'user_id'            => $owner->id,
        'official_id'        => $ownerOfficial->id,
        'title'              => 'Surat Keputusan Bersama 2026',
        'doc_type'           => 'Surat Keputusan',
        'original_file_path' => $relPath,
        'checksum'           => hash_file('sha256', $fullOrigPath),
        'status'             => 'pending',
    ]);

    try {
        // 1. Owner membubuhkan TTD #1
        $this->actingAs($owner)->post(route('pdf.process', $doc->id), [
            'signatures_json' => json_encode([[
                'official_id'  => $ownerOfficial->id,
                'signer_label' => 'Project Officer',
                'page_number'  => 2,
                'pos_x'        => 30,
                'pos_y'        => 200,
                'qr_size'      => 32,
            ]]),
        ])->assertRedirect(route('admin.arsip'));

        expect($doc->fresh()->signatures)->toHaveCount(1);

        // 2. Owner mengundang User Terdaftar (Direktur) untuk TTD bersama
        $this->actingAs($owner)->post(route('pdf.collaborators.invite', $doc->id), [
            'user_id'      => $coSigner->id,
            'signer_label' => 'Menyetujui - Direktur',
        ])->assertSessionHas('success');

        Mail::assertSent(DocumentCoSignInviteMail::class, fn ($m) => $m->hasTo('direktur@siyota.or.id'));

        // 3. Outsider tetap diblokir (403) dan tidak melihat dokumen
        expect(Document::visibleTo($outsider)->count())->toBe(0);
        $this->actingAs($outsider)->get(route('pdf.editor', $doc->id))->assertForbidden();

        // 4. Co-Signer melihat dokumen di Arsip & bisa membuka PDF Editor
        expect(Document::visibleTo($coSigner)->pluck('id')->all())->toBe([$doc->id]);
        $this->actingAs($coSigner)->get(route('pdf.editor', $doc->id))->assertOk();

        // 5. Co-Signer membubuhkan TTD #2 (bahkan jika payload hanya mengirim TTD miliknya, TTD Owner WAJIB tetap terjaga!)
        $this->actingAs($coSigner)->post(route('pdf.process', $doc->id), [
            'signatures_json' => json_encode([[
                'signer_label' => 'Menyetujui - Direktur',
                'page_number'  => 2,
                'pos_x'        => 140,
                'pos_y'        => 200,
                'qr_size'      => 32,
                'locked'       => false,
            ]]),
        ])->assertRedirect(route('admin.arsip'));

        $doc->refresh()->load('signatures');
        expect($doc->signatures)->toHaveCount(2);

        $collab = DocumentCollaborator::where('document_id', $doc->id)->where('user_id', $coSigner->id)->first();
        expect($collab->status)->toBe('signed');
        expect($collab->signed_at)->not->toBeNull();
    } finally {
        if (file_exists($fullOrigPath)) {
            @unlink($fullOrigPath);
        }
        if ($doc->fresh()?->signed_file_path) {
            $sp = storage_path('app/public/' . $doc->fresh()->signed_file_path);
            if (file_exists($sp)) {
                @unlink($sp);
            }
        }
    }
});

test('Admin can set custom minute duration and duration-only mode for invitation link', function () {
    Mail::fake();

    $admin = User::create([
        'name'              => 'Admin Durasi',
        'email'             => 'admin-durasi@siyota.or.id',
        'password'          => Hash::make('password123'),
        'role'              => 'admin',
        'position'          => 'Administrator',
        'is_active'         => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($admin)->post(route('admin.users.invite'), [
        'name'           => 'Sari Melati',
        'email'          => 'sari@siyota.or.id',
        'role'           => 'staff',
        'position'       => 'Project Officer',
        'custom_minutes' => 15,
        'access_mode'    => 'duration_only',
    ])->assertSessionHas('success');

    $inviteUrl = session('last_invite_url');
    $inv = UserInvitation::where('email', 'sari@siyota.or.id')->first();
    expect($inv->single_click)->toBeFalse();
    expect($inv->duration_minutes)->toBe(15);
    expect($inv->duration_label)->toBe('15 Menit');

    auth()->logout();

    // Mode duration_only: klik ke-1 dan klik ke-2 dari sesi lain tetap bisa dibuka selama belum kedaluwarsa
    $this->get($inviteUrl)->assertOk();
    $this->flushSession();
    $this->get($inviteUrl)->assertOk();

    // Setelah melewati batas durasi (kedaluwarsa) -> wajib ditolak 410 Gone
    $inv->update(['expires_at' => now()->subMinute()]);
    $this->flushSession();
    $this->get($inviteUrl)->assertStatus(410);
});
