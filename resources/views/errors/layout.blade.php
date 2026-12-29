<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F401F">
    <link rel="icon" type="image/png" href="{{ file_exists(public_path('logo-yota.png')) ? asset('logo-yota.png') : 'https://siyota.or.id/image/logo.png' }}">
    <title>@yield('title', 'Pemberitahuan Sistem') — SIYOTA ADM</title>
    <style>
        :root {
            --yota-forest: #0F401F;
            --yota-moss: #1B5E32;
            --yota-lime: #C5E86C;
            --yota-cream: #F6F8F5;
            --yota-ink: #111F16;
            --yota-muted: #52665A;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: radial-gradient(circle at top right, #e6f2e9 0%, var(--yota-cream) 55%, #eef4f0 100%);
            color: var(--yota-ink);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            width: 100%;
            max-width: 540px;
            background: #ffffff;
            border: 1px solid rgba(15, 64, 31, 0.12);
            border-radius: 20px;
            box-shadow: 0 20px 45px rgba(15, 64, 31, 0.08);
            overflow: hidden;
        }
        .top-bar { height: 6px; background: linear-gradient(90deg, var(--yota-forest), var(--yota-moss), var(--yota-lime)); }
        .body { padding: 36px 32px 32px; }
        .brand {
            display: inline-flex;
            align-items: center;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--yota-forest);
            background: #EDF5EF;
            padding: 6px 12px;
            border-radius: 999px;
            margin-bottom: 20px;
        }
        .icon-wrap {
            width: 54px;
            height: 54px;
            border-radius: 16px;
            background: #F0F7F2;
            color: var(--yota-forest);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
        }
        h1 { font-size: 22px; line-height: 1.3; font-weight: 800; color: var(--yota-ink); margin-bottom: 10px; }
        p.desc { font-size: 14.5px; line-height: 1.65; color: var(--yota-muted); margin-bottom: 18px; }
        .hint {
            background: #F7FAF8;
            border-left: 3px solid var(--yota-forest);
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 13px;
            line-height: 1.55;
            color: #2B4234;
            margin-bottom: 24px;
        }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 18px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: none;
        }
        .btn-primary { background: var(--yota-forest); color: #ffffff; }
        .btn-secondary { background: #EDF3EE; color: var(--yota-forest); }
        .footer {
            padding: 14px 32px;
            background: #FAFBF9;
            border-top: 1px solid rgba(15, 64, 31, 0.08);
            font-size: 12px;
            color: #6B7E72;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }
        .footer a { color: var(--yota-forest); text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <main class="card">
        <div class="top-bar"></div>
        <div class="body">
            <div class="brand">SIYOTA ADM · adm.siyota.or.id</div>
            <div class="icon-wrap" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <h1>@yield('heading', 'Pemberitahuan Sistem')</h1>
            <p class="desc">@yield('message', 'Sistem tidak dapat memproses permintaan Anda saat ini.')</p>
            @hasSection('hint')
                <div class="hint">@yield('hint')</div>
            @endif
            <div class="actions">
                @yield('actions')
                <a href="{{ url('/dashboard') }}" class="btn btn-secondary">Kembali ke Dashboard</a>
                <a href="{{ config('yota.access_url', 'https://access.siyota.or.id') }}" class="btn btn-secondary">SIYOTA Access</a>
            </div>
        </div>
        <div class="footer">
            <span>Yayasan Yota Wujudkan Asa</span>
            <a href="https://siyota.or.id/tentang-kami/kontak">Hubungi Tim Teknis YOTA</a>
        </div>
    </main>
</body>
</html>
