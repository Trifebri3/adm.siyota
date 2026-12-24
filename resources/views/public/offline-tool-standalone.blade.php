<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YOTA Eternal QR — Standalone Offline Verifier (Zero-Server)</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: #020617; color: #f8fafc; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
        .card { max-width: 680px; width: 100%; background: #0f172a; border: 1px solid #1e293b; border-radius: 24px; padding: 28px; box-shadow: 0 25px 60px rgba(0,0,0,0.5); }
        h1 { margin: 4px 0 6px; font-size: 22px; }
        .tag { color: #bef264; font-size: 11px; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; }
        .muted { color: #94a3b8; font-size: 12px; margin-bottom: 16px; }
        .keybox { background: #020617; border: 1px solid #1e293b; border-radius: 12px; padding: 12px; font-family: monospace; font-size: 11px; margin-bottom: 16px; word-break: break-all; color: #34d399; }
        textarea { width: 100%; background: #020617; border: 1px solid #334155; color: #d9f99d; border-radius: 14px; padding: 12px; font-family: monospace; font-size: 12px; min-height: 105px; }
        button { margin-top: 12px; width: 100%; padding: 14px; border-radius: 14px; border: none; background: #bef264; color: #0f172a; font-weight: 900; font-size: 13px; cursor: pointer; }
        .res { margin-top: 16px; padding: 16px; border-radius: 14px; font-size: 12px; display: none; }
        .res.ok { background: rgba(16,185,129,0.14); border: 1px solid #10b981; color: #a7f3d0; }
        .res.err { background: rgba(239,68,68,0.14); border: 1px solid #ef4444; color: #fecaca; }
        pre { margin: 10px 0 0; background: #020617; padding: 12px; border-radius: 10px; overflow-x: auto; font-size: 11px; color: #e2e8f0; }
    </style>
</head>
<body>
<div class="card">
    <div class="tag">YOTA ADIWIDYA CENTER • STANDALONE OFFLINE VERIFIER</div>
    <h1>Verifikasi QR Abadi (100% Tanpa Server)</h1>
    <div class="muted">File HTML ini berdiri sendiri dan menggunakan Web Crypto API (Ed25519). Tetap berfungsi selamanya meskipun website/server YOTA sudah tidak aktif.</div>

    <div class="keybox">
        <div><strong>Fingerprint:</strong> {{ $publicKeyFingerprint }}</div>
        <div><strong>Ed25519 Public Key:</strong> {{ $publicKeyBase64Url }}</div>
    </div>

    <textarea id="qrInput" placeholder="Tempel isi QR Code Abadi (URL lengkap atau token YOTA1....)"></textarea>
    <button onclick="verifyOffline()">🔐 VERIFIKASI SECARA OFFLINE (ED25519)</button>
    <div id="result" class="res"></div>
</div>

<script>
const YOTA_PUBLIC_KEY_B64URL = @json($publicKeyBase64Url);

function b64urlToBytes(str) {
    let s = str.replace(/-/g, '+').replace(/_/g, '/');
    while (s.length % 4) s += '=';
    const bin = atob(s);
    const bytes = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
    return bytes;
}

async function verifyOffline() {
    const out = document.getElementById('result');
    out.style.display = 'block';
    out.className = 'res';

    try {
        let raw = document.getElementById('qrInput').value.trim();
        if (raw.includes('#')) raw = raw.slice(raw.indexOf('#') + 1).trim();

        const parts = raw.split('.');
        if (parts.length !== 3) throw new Error('Format token QR Abadi tidak valid.');

        const [prefix, payloadB64, sigB64] = parts;
        if (prefix !== 'Y2' && prefix !== 'YOTA1' && prefix !== 'YOTA1-PL') throw new Error('Format kode QR tidak dikenali: ' + prefix);

        const pubBytes = b64urlToBytes(YOTA_PUBLIC_KEY_B64URL);
        const sigBytes = b64urlToBytes(sigB64);
        const msgBytes = new TextEncoder().encode(prefix + '.' + payloadB64);

        const key = await crypto.subtle.importKey('raw', pubBytes, { name: 'Ed25519' }, false, ['verify']);
        const valid = await crypto.subtle.verify('Ed25519', key, sigBytes, msgBytes);

        const payloadText = new TextDecoder().decode(b64urlToBytes(payloadB64));
        let payloadObj;
        if (prefix === 'Y2') {
            const f = payloadText.split('|');
            payloadObj = {
                id_tanda_tangan: f[0] || '-',
                penandatangan: f[1] || '-',
                halaman: f[2] || '-',
                waktu_sah_utc: f[3] ? new Date(Number(f[3]) * 1000).toISOString() : '-',
                kode_integritas: f[4] || '-',
                id_kunci_resmi: f[5] || '-'
            };
        } else {
            payloadObj = JSON.parse(payloadText);
        }

        if (valid) {
            out.className = 'res ok';
            out.innerHTML = '<strong>✓ SAH & TERVERIFIKASI OFFLINE (ED25519 VALID)</strong><pre>' + JSON.stringify(payloadObj, null, 2) + '</pre>';
        } else {
            out.className = 'res err';
            out.innerHTML = '<strong>✕ TIDAK VALID! Tanda tangan Ed25519 gagal — data telah dimodifikasi atau palsu.</strong>';
        }
    } catch (e) {
        out.className = 'res err';
        out.innerHTML = '<strong>✕ Gagal memverifikasi:</strong> ' + e.message;
    }
}
</script>
</body>
</html>
