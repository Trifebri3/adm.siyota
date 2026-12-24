<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Permintaan TTD Bersama | YOTA Center</title>
</head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
        <tr>
            <td style="background:#0f172a;padding:26px 32px;text-align:center;">
                <div style="color:#bef264;font-size:11px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;">YOTA ADIWIDYA CENTER • MULTI-TTD</div>
                <h1 style="color:#ffffff;margin:8px 0 0;font-size:19px;">Undangan Tanda Tangan Bersama</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:30px 32px;">
                <p style="margin:0 0 12px;font-size:14px;">Halo <strong>{{ $collaborator->user->name }}</strong>,</p>
                <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#334155;">
                    <strong>{{ $inviterName }}</strong> mengundang Anda untuk membubuhkan Tanda Tangan Digital (E-TTD Kriptografi Ed25519) pada dokumen berikut:
                </p>

                <table width="100%" cellpadding="10" cellspacing="0" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:22px;font-size:13px;">
                    <tr>
                        <td style="color:#64748b;width:36%;">Judul Dokumen</td>
                        <td><strong>{{ $document->title }}</strong></td>
                    </tr>
                    <tr>
                        <td style="color:#64748b;">Jenis Surat</td>
                        <td><strong>{{ $document->doc_type }}</strong></td>
                    </tr>
                    @if($collaborator->signer_label)
                    <tr>
                        <td style="color:#64748b;">Peran TTD</td>
                        <td><strong>{{ $collaborator->signer_label }}</strong></td>
                    </tr>
                    @endif
                </table>

                <div style="text-align:center;margin:24px 0;">
                    <a href="{{ $editorUrl }}" style="display:inline-block;background:#0f172a;color:#bef264;text-decoration:none;font-weight:bold;font-size:14px;padding:14px 28px;border-radius:12px;">
                        ✍ BUKA EDITOR &amp; TTD DOKUMEN
                    </a>
                </div>

                <p style="margin:16px 0 0;font-size:11px;color:#64748b;">
                    Anda juga dapat melihat dokumen ini di menu <strong>Arsip Surat</strong> setelah login dengan akun Anda.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
