<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\UserInvitationMail;
use App\Models\AppSetting;
use App\Models\Official;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class UserManagementController extends Controller
{
    public const PRESET_POSITIONS = [
        'Direktur',
        'Kepala Bidang',
        'Project Officer',
        'Manager Program',
        'Sekretaris',
        'Bendahara',
        'Koordinator Lapangan',
        'Staff Administrasi',
    ];

    public const AVAILABLE_ROLES = [
        'otoritas' => 'Otoritas / Pejabat TTD (Terisolasi)',
        'staff'    => 'Staff / Officer (Terisolasi)',
        'pemohon'  => 'Pemohon / User (Terisolasi)',
        'admin'    => 'Administrator (Akses Penuh)',
    ];

    public function index()
    {
        $users = User::withCount('documents')
            ->orderByDesc('created_at')
            ->get();

        $invitations = UserInvitation::with('inviter')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        $nextLetterNumber = AppSetting::getNextLetterNumber();
        $letterPadding = AppSetting::getLetterPadding();

        return view('admin.users.index', [
            'users'             => $users,
            'invitations'       => $invitations,
            'presetPositions'   => self::PRESET_POSITIONS,
            'availableRoles'    => self::AVAILABLE_ROLES,
            'nextLetterNumber'  => $nextLetterNumber,
            'letterPadding'     => $letterPadding,
            'formattedNextSeq'  => AppSetting::formatLetterSequence($nextLetterNumber),
        ]);
    }

    /**
     * Admin mengatur mulai nomor urut surat keluar berikutnya & digit padding.
     */
    public function updateLetterNumbering(Request $request)
    {
        $request->validate([
            'next_number' => ['required', 'integer', 'min:1', 'max:999999'],
            'padding'     => ['required', 'integer', 'min:2', 'max:6'],
        ]);

        AppSetting::setValue(AppSetting::KEY_LETTER_NEXT_NUMBER, (int) $request->next_number);
        AppSetting::setValue(AppSetting::KEY_LETTER_PADDING, (int) $request->padding);

        $preview = AppSetting::formatLetterSequence((int) $request->next_number);

        return back()->with('success', "Nomor urut surat berikutnya berhasil diset ke {$preview} (otomatis berlanjut ke surat selanjutnya).");
    }

    /**
     * Buat undangan 1-kali-klik & kirim ke email tujuan.
     */
    public function invite(Request $request)
    {
        $request->validate([
            'name'             => ['required', 'string', 'min:2', 'max:150'],
            'email'            => ['required', 'email', 'max:190'],
            'role'             => ['required', 'in:admin,otoritas,staff,pemohon'],
            'position'         => ['required', 'string', 'max:120'],
            'custom_position'  => ['nullable', 'string', 'max:120'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:10080'],
            'custom_minutes'   => ['nullable', 'integer', 'min:1', 'max:10080'],
            'access_mode'      => ['nullable', 'in:single_click,duration_only'],
        ]);

        $email = strtolower(trim($request->email));

        if (User::where('email', $email)->exists()) {
            return back()->withInput()->with('error', "Email {$email} sudah terdaftar sebagai pengguna aktif/tersimpan.");
        }

        $position = $request->position === '__custom__'
            ? trim((string) $request->custom_position)
            : trim((string) $request->position);

        if ($position === '') {
            return back()->withInput()->with('error', 'Jabatan wajib diisi.');
        }

        $durationMinutes = $request->filled('custom_minutes')
            ? (int) $request->input('custom_minutes')
            : (int) ($request->input('duration_minutes') ?: 60);
        $durationMinutes = max(1, min(10080, $durationMinutes));

        $singleClick = $request->input('access_mode', 'single_click') === 'single_click';

        // Batalkan undangan lama yang belum digunakan untuk email yang sama
        UserInvitation::where('email', $email)
            ->whereNull('used_at')
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $rawToken = bin2hex(random_bytes(32));
        $invitation = UserInvitation::create([
            'name'             => trim($request->name),
            'email'            => $email,
            'role'             => $request->role,
            'position'         => $position,
            'token_hash'       => UserInvitation::hashToken($rawToken),
            'single_click'     => $singleClick,
            'duration_minutes' => $durationMinutes,
            'invited_by'       => $request->user()->id,
            'expires_at'       => now()->addMinutes($durationMinutes),
        ]);

        $inviteUrl = route('invitation.show', $rawToken);
        $mailSent = true;
        $mailWarning = null;

        try {
            Mail::to($invitation->email)->send(new UserInvitationMail(
                $invitation,
                $inviteUrl,
                $request->user()->name
            ));
        } catch (\Throwable $e) {
            $mailSent = false;
            $mailWarning = $e->getMessage();
            Log::warning('Gagal mengirim email undangan: ' . $e->getMessage());
        }

        $modeDesc = ($singleClick ? '1x klik, ' : '') . 'aktif ' . $invitation->duration_label;

        if ($mailSent) {
            return back()
                ->with('success', "Undangan ({$modeDesc}) berhasil dikirim ke {$invitation->email} ({$invitation->position}).")
                ->with('last_invite_url', $inviteUrl)
                ->with('last_invite_email', $invitation->email);
        }

        return back()
            ->with('warning', "Undangan ({$modeDesc}) berhasil dibuat, namun pengiriman email SMTP gagal ({$mailWarning}). Anda tetap dapat menyalin tautan di bawah ini.")
            ->with('last_invite_url', $inviteUrl)
            ->with('last_invite_email', $invitation->email);
    }

    /**
     * Aktifkan / Matikan status akun user.
     */
    public function toggleStatus(Request $request, User $user)
    {
        if ((int) $user->id === (int) $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->is_active = !$user->isActive();
        $user->save();

        $statusLabel = $user->is_active ? 'DIAKTIFKAN' : 'DINONAKTIFKAN';

        return back()->with('success', "Status akun {$user->name} ({$user->email}) berhasil {$statusLabel}.");
    }

    /**
     * Ubah Role & Jabatan user secara langsung + sinkronkan ke Official.
     */
    public function updateRolePosition(Request $request, User $user)
    {
        $request->validate([
            'role'     => ['required', 'in:admin,otoritas,staff,pemohon'],
            'position' => ['required', 'string', 'max:120'],
        ]);

        if ((int) $user->id === (int) $request->user()->id && $request->role !== 'admin') {
            return back()->with('error', 'Anda tidak dapat menurunkan role Admin milik Anda sendiri.');
        }

        $user->update([
            'role'     => $request->role,
            'position' => trim($request->position),
        ]);

        Official::updateOrCreate(
            ['user_id' => $user->id],
            [
                'name'     => $user->name,
                'position' => $user->position,
            ]
        );

        return back()->with('success', "Role & jabatan {$user->name} diperbarui menjadi {$user->position} ({$user->role}).");
    }

    /**
     * Kirim ulang undangan dengan token 1-kali-klik BARU (yang lama otomatis hangus).
     */
    public function resendInvite(Request $request, UserInvitation $invitation)
    {
        if ($invitation->isUsed()) {
            return back()->with('error', 'Undangan ini sudah digunakan untuk aktivasi akun.');
        }

        $invitation->update(['revoked_at' => now()]);

        $durationMinutes = max(1, (int) ($invitation->duration_minutes ?: 60));
        $rawToken = bin2hex(random_bytes(32));
        $newInvite = UserInvitation::create([
            'name'             => $invitation->name,
            'email'            => $invitation->email,
            'role'             => $invitation->role,
            'position'         => $invitation->position,
            'token_hash'       => UserInvitation::hashToken($rawToken),
            'single_click'     => $invitation->single_click,
            'duration_minutes' => $durationMinutes,
            'invited_by'       => $request->user()->id,
            'expires_at'       => now()->addMinutes($durationMinutes),
        ]);

        $inviteUrl = route('invitation.show', $rawToken);

        try {
            Mail::to($newInvite->email)->send(new UserInvitationMail(
                $newInvite,
                $inviteUrl,
                $request->user()->name
            ));
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim ulang email undangan: ' . $e->getMessage());
            return back()
                ->with('warning', 'Token undangan baru dibuat, namun pengiriman email SMTP gagal. Salin tautan di bawah.')
                ->with('last_invite_url', $inviteUrl)
                ->with('last_invite_email', $newInvite->email);
        }

        return back()
            ->with('success', "Undangan 1x klik baru telah dikirim ulang ke {$newInvite->email}.")
            ->with('last_invite_url', $inviteUrl)
            ->with('last_invite_email', $newInvite->email);
    }

    /**
     * Batalkan undangan yang belum digunakan.
     */
    public function revokeInvite(UserInvitation $invitation)
    {
        if (!$invitation->isUsed()) {
            $invitation->update(['revoked_at' => now()]);
        }

        return back()->with('success', "Undangan untuk {$invitation->email} telah dibatalkan.");
    }
}
