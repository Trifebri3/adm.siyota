<?php

namespace App\Http\Controllers;

use App\Models\Official;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class InvitationAcceptController extends Controller
{
    /**
     * Tampilkan halaman aktivasi akun.
     * STRICT 1-TIME CLICK: Begitu link diklik 1x, langsung dikunci di DB ke sesi browser ini saja.
     * Klik kedua dari tab/browser lain langsung ditolak (410 Gone).
     */
    public function show(Request $request, string $token)
    {
        $tokenHash = UserInvitation::hashToken($token);
        $invitation = UserInvitation::where('token_hash', $tokenHash)->first();

        if (!$invitation) {
            return response()->view('auth.invitation-invalid', [
                'reason' => 'Tautan undangan tidak valid atau tidak ditemukan.',
            ], 410);
        }

        if ($invitation->isUsed()) {
            return response()->view('auth.invitation-invalid', [
                'reason' => 'Tautan undangan ini sudah digunakan untuk aktivasi akun.',
            ], 410);
        }

        if ($invitation->isRevoked()) {
            return response()->view('auth.invitation-invalid', [
                'reason' => 'Tautan undangan ini telah dibatalkan oleh Administrator.',
            ], 410);
        }

        if ($invitation->isExpired()) {
            return response()->view('auth.invitation-invalid', [
                'reason' => 'Tautan undangan telah kedaluwarsa. Minta Administrator mengirim undangan baru.',
            ], 410);
        }

        if ($invitation->single_click) {
            // MODE 1 KALI KLIK: Kunci secara atomik pada klik pertama
            $claimedFirstClick = UserInvitation::where('id', $invitation->id)
                ->whereNull('clicked_at')
                ->whereNull('used_at')
                ->whereNull('revoked_at')
                ->update(['clicked_at' => now()]);

            if ($claimedFirstClick === 1) {
                $request->session()->put('active_invite_hash', $tokenHash);
            } else {
                if ($request->session()->get('active_invite_hash') !== $tokenHash) {
                    return response()->view('auth.invitation-invalid', [
                        'reason' => 'Tautan undangan ini hanya berlaku satu kali klik dan telah dibuka sebelumnya. Silakan hubungi Administrator untuk mengirim ulang undangan.',
                    ], 410);
                }
            }
        } else {
            // MODE DURASI: Dapat dibuka berulang kali selama belum kedaluwarsa & belum digunakan
            if (!$invitation->isClicked()) {
                $invitation->update(['clicked_at' => now()]);
            }
            $request->session()->put('active_invite_hash', $tokenHash);
        }

        return view('auth.accept-invitation', [
            'invitation' => $invitation,
            'token'      => $token,
        ]);
    }

    /**
     * Proses pembuatan password, aktivasi akun User + Official, dan langsung login.
     */
    public function accept(Request $request, string $token)
    {
        $tokenHash = UserInvitation::hashToken($token);
        $invitation = UserInvitation::where('token_hash', $tokenHash)->first();

        if (!$invitation || $invitation->isUsed() || $invitation->isRevoked() || $invitation->isExpired()) {
            return response()->view('auth.invitation-invalid', [
                'reason' => 'Tautan undangan sudah tidak berlaku.',
            ], 410);
        }

        if ($request->session()->get('active_invite_hash') !== $tokenHash) {
            return response()->view('auth.invitation-invalid', [
                'reason' => 'Sesi undangan tidak valid atau tautan sudah digunakan di perangkat lain.',
            ], 410);
        }

        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = DB::transaction(function () use ($invitation, $request) {
            // Kunci ulang undangan agar tidak bisa dipakai ganda secara konkuren
            $locked = UserInvitation::where('id', $invitation->id)
                ->whereNull('used_at')
                ->whereNull('revoked_at')
                ->lockForUpdate()
                ->first();

            if (!$locked) {
                abort(410, 'Undangan sudah digunakan.');
            }

            $user = User::updateOrCreate(
                ['email' => $locked->email],
                [
                    'name'              => $locked->name,
                    'password'          => Hash::make($request->password),
                    'role'              => $locked->role,
                    'position'          => $locked->position,
                    'is_active'         => true,
                    'invited_by'        => $locked->invited_by,
                    'activated_at'      => now(),
                    'email_verified_at' => now(),
                ]
            );

            // Otomatis sinkronkan sebagai Pejabat Penandatangan (Official) agar langsung bisa TTD surat
            Official::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'name'     => $user->name,
                    'position' => $user->position,
                ]
            );

            $locked->update(['used_at' => now()]);

            return $user;
        });

        $request->session()->forget('active_invite_hash');

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', "Selamat datang, {$user->name} ({$user->position})! Akun Anda telah aktif.");
    }
}
