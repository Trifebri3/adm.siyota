<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Undangan Sistem E-TTD YOTA</title>
</head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
        <tr>
            <td style="background:#0f172a;padding:28px 32px;text-align:center;">
                <div style="color:#bef264;font-size:11px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;">YOTA ADIWIDYA CENTER</div>
                <h1 style="color:#ffffff;margin:8px 0 0;font-size:20px;">Undangan Akses Sistem E-TTD</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:32px;">
                <p style="margin:0 0 14px;font-size:14px;">Halo <strong>{{ $invitation->name }}</strong>,</p>
                <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#334155;">
                    Anda telah diundang oleh <strong>{{ $inviterName }}</strong> untuk mengakses sistem persuratan &amp; Tanda Tangan Digital (E-TTD) Kriptografi YOTA Adiwidya Center.
                </p>

                <table width="100%" cellpadding="10" cellspacing="0" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:22px;font-size:13px;">
                    <tr>
                        <td style="color:#64748b;width:38%;">Email Login</td>
                        <td><strong>{{ $invitation->email }}</strong></td>
                    </tr>
                    <tr>
                        <td style="color:#64748b;">Jabatan</td>
                        <td><strong>{{ $invitation->position }}</strong></td>
                    </tr>
                    <tr>
                        <td style="color:#64748b;">Role Akses</td>
                        <td><strong>{{ strtoupper($invitation->role) }}</strong></td>
                    </tr>
                </table>

                <div style="text-align:center;margin:26px 0;">
                    <a href="{{ $inviteUrl }}" style="display:inline-block;background:#0f172a;color:#bef264;text-decoration:none;font-weight:bold;font-size:14px;padding:14px 28px;border-radius:12px;">
                        🔐 AKTIFKAN AKUN &amp; BUAT PASSWORD
                    </a>
                </div>

                <div style="background:#fef3c7;border:1px solid #fde68a;border-radius:10px;padding:12px 14px;font-size:12px;color:#92400e;line-height:1.5;">
                    <strong>KETENTUAN KEAMANAN TAUTAN:</strong><br>
                    @if($invitation->single_click)
                        Tautan undangan ini berlaku <strong>satu kali klik</strong> dan aktif selama <strong>{{ $invitation->duration_label }}</strong> (hingga <strong>{{ $invitation->expires_at->format('d/m/Y H:i') }}</strong>). Jangan bagikan tautan ini kepada pihak lain.
                    @else
                        Tautan undangan ini aktif selama <strong>{{ $invitation->duration_label }}</strong> (hingga <strong>{{ $invitation->expires_at->format('d/m/Y H:i') }}</strong>) dan akan otomatis tidak berlaku setelah akun diaktifkan.
                    @endif
                </div>

                <p style="margin:20px 0 0;font-size:11px;color:#94a3b8;word-break:break-all;">
                    Jika tombol di atas tidak berfungsi, salin tautan berikut:<br>
                    {{ $inviteUrl }}
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
