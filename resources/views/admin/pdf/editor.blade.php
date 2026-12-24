<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YOTA Signature Lab | Presisi 1:1 Multi-Page &amp; Multi-TTD Editor</title>
    <script src="https://cdn.jsdelivr.net/npm/interactjs/dist/interact.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <style>
        * { box-sizing: border-box; }
        body {
            background: #0b1120;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: #f8fafc;
            margin: 0;
            overflow-x: hidden;
        }

        /* Sidebar Control Panel */
        .sidebar {
            position: fixed;
            left: 16px;
            top: 16px;
            bottom: 16px;
            width: 324px;
            background: rgba(15, 23, 42, 0.94);
            backdrop-filter: blur(18px);
            padding: 18px;
            border-radius: 22px;
            border: 1px solid rgba(190, 242, 100, 0.2);
            box-shadow: 0 20px 50px rgba(0,0,0,0.55);
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 12px;
            overflow-y: auto;
        }
        .sidebar::-webkit-scrollbar { width: 5px; }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(190,242,100,0.28); border-radius: 99px; }

        .brand-title {
            color: #bef264;
            margin: 0;
            font-size: 15px;
            font-weight: 900;
            letter-spacing: 0.05em;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .badge-crypto {
            font-size: 9px;
            background: rgba(16, 185, 129, 0.16);
            color: #34d399;
            border: 1px solid rgba(52, 211, 153, 0.35);
            padding: 3px 8px;
            border-radius: 99px;
            letter-spacing: 0.08em;
        }
        .flash-ok {
            background: rgba(16,185,129,0.18);
            border: 1px solid rgba(52,211,153,0.45);
            color: #a7f3d0;
            padding: 8px 10px;
            border-radius: 10px;
            font-size: 10.5px;
            font-weight: 700;
        }
        .flash-err {
            background: rgba(239,68,68,0.18);
            border: 1px solid rgba(248,113,113,0.45);
            color: #fecaca;
            padding: 8px 10px;
            border-radius: 10px;
            font-size: 10.5px;
            font-weight: 700;
        }
        .doc-meta {
            font-size: 11px;
            color: #94a3b8;
            line-height: 1.45;
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.07);
            padding: 10px 12px;
            border-radius: 12px;
        }
        .doc-meta strong { color: #e2e8f0; }

        .security-banner {
            background: linear-gradient(135deg, rgba(16,185,129,0.14), rgba(190,242,100,0.08));
            border: 1px solid rgba(52,211,153,0.3);
            border-radius: 12px;
            padding: 9px 11px;
            font-size: 10px;
            color: #a7f3d0;
            line-height: 1.45;
        }

        .section-label {
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.11em;
            text-transform: uppercase;
            color: #94a3b8;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .page-nav { display: flex; flex-wrap: wrap; gap: 5px; }
        .page-pill {
            background: rgba(255,255,255,0.06);
            color: #cbd5e1;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 8px;
            padding: 4px 9px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.15s;
        }
        .page-pill:hover, .page-pill.active {
            background: #bef264;
            color: #0f172a;
            border-color: #bef264;
        }

        .btn-add-sig {
            background: rgba(190, 242, 100, 0.14);
            color: #bef264;
            border: 1px dashed rgba(190, 242, 100, 0.55);
            border-radius: 10px;
            padding: 8px 12px;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            width: 100%;
            transition: 0.15s;
        }
        .btn-add-sig:hover { background: #bef264; color: #0f172a; }

        .sig-list { display: flex; flex-direction: column; gap: 6px; max-height: 135px; overflow-y: auto; }
        .sig-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 7px 10px;
            border-radius: 10px;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            cursor: pointer;
            font-size: 11px;
            transition: 0.15s;
        }
        .sig-item.active { background: rgba(190, 242, 100, 0.14); border-color: #bef264; }
        .sig-item-title { font-weight: 700; color: #f1f5f9; }
        .sig-item-sub { font-size: 10px; color: #94a3b8; }
        .sig-item-del {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
            border: none;
            border-radius: 6px;
            padding: 4px 7px;
            font-size: 10px;
            font-weight: 800;
            cursor: pointer;
        }
        .sig-item-del:hover { background: #ef4444; color: white; }

        .control-box {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 14px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 9px;
        }
        .field label {
            display: block;
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #94a3b8;
            margin-bottom: 4px;
        }
        .field select, .field input[type="text"], .field input[type="number"] {
            width: 100%;
            background: #0f172a;
            color: #f8fafc;
            border: 1px solid rgba(255,255,255,0.14);
            border-radius: 8px;
            padding: 6px 8px;
            font-size: 11.5px;
            outline: none;
        }
        .field select:focus, .field input:focus { border-color: #bef264; }
        input[type=range] { width: 100%; accent-color: #bef264; }

        .preset-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 5px; margin-top: 4px; }
        .preset-btn {
            background: rgba(255,255,255,0.06);
            color: #cbd5e1;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 6px;
            padding: 4px 0;
            font-size: 10px;
            font-weight: 800;
            cursor: pointer;
        }
        .preset-btn:hover { background: #bef264; color: #0f172a; }

        .coord-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
        .coord-grid input { font-family: 'Courier New', monospace; font-weight: 700; color: #bef264; text-align: center; }

        .collab-box {
            background: rgba(16, 185, 129, 0.08);
            border: 1px solid rgba(52, 211, 153, 0.28);
            border-radius: 14px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .collab-pill {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            background: rgba(2, 6, 23, 0.6);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 8px;
            padding: 6px 8px;
            font-size: 10.5px;
        }

        /* Main Workspace */
        .editor-wrapper {
            margin-left: 356px;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 32px 24px 120px 24px;
            min-height: 100vh;
            gap: 32px;
        }

        .page-block {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            width: 100%;
        }
        .page-header {
            width: min(794px, calc(100vw - 410px));
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 11px;
            color: #94a3b8;
            padding: 0 2px;
        }
        .page-header .pg-tag {
            background: rgba(255,255,255,0.08);
            color: #e2e8f0;
            padding: 3px 10px;
            border-radius: 99px;
            font-weight: 800;
        }
        .page-header .pg-lock-tag {
            background: rgba(16,185,129,0.16);
            color: #34d399;
            padding: 3px 10px;
            border-radius: 99px;
            font-weight: 700;
            font-size: 10px;
        }

        /* Responsive Exact-Aspect-Ratio Page Container (100% 1:1 with FPDI mm!) */
        .pdf-page-canvas {
            position: relative;
            background: white;
            box-shadow: 0 25px 70px rgba(0,0,0,0.65);
            overflow: hidden;
            flex-shrink: 0;
            width: min(794px, calc(100vw - 410px));
        }
        .pdf-page-canvas canvas {
            width: 100%;
            height: 100%;
            display: block;
            pointer-events: none;
        }

        /* Visual Preview of Cryptographic Page-Lock Footer on preceding pages */
        .page-lock-preview {
            position: absolute;
            left: 3.8%;
            right: 3.8%;
            bottom: 0.4%;
            height: 3.1%;
            border-top: 1px solid #10b981;
            background: rgba(16, 185, 129, 0.09);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.2%;
            pointer-events: none;
            z-index: 500;
        }
        .page-lock-preview span {
            font-family: 'Courier New', monospace;
            font-size: 8.5px;
            font-weight: 700;
            color: #065f46;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .page-lock-preview .micro-qr-box {
            height: 82%;
            aspect-ratio: 1 / 1;
            border: 1px dashed #059669;
            background: rgba(16,185,129,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 6px;
            font-weight: 900;
            color: #065f46;
        }

        /* Draggable & Resizable E-TTD Seal (100% Proportional Percentage Box) */
        .drag-seal {
            position: absolute;
            box-sizing: border-box;
            border: 2px solid #64748b;
            background: rgba(255, 255, 255, 0.86);
            cursor: move;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            touch-action: none;
            user-select: none;
            transition: border-color 0.12s, box-shadow 0.12s;
        }
        .drag-seal.selected {
            border: 2px solid #84cc16;
            background: rgba(255, 255, 255, 0.92);
            box-shadow: 0 0 0 3px rgba(190, 242, 100, 0.35);
            z-index: 1020;
        }
        .drag-seal.locked {
            border: 2px dashed #10b981;
            background: rgba(16, 185, 129, 0.15);
            cursor: not-allowed;
            z-index: 990;
        }

        /* Mock QR visual inside the box so user sees exact QR footprint */
        .qr-preview-svg {
            width: 86%;
            height: 86%;
            opacity: 0.72;
            pointer-events: none;
        }

        .seal-badge-top {
            position: absolute;
            top: -19px;
            left: 50%;
            transform: translateX(-50%);
            background: #0f172a;
            color: #bef264;
            font-size: 9px;
            font-weight: 900;
            padding: 2px 6px;
            border-radius: 5px;
            white-space: nowrap;
            pointer-events: none;
            box-shadow: 0 2px 6px rgba(0,0,0,0.35);
        }
        .drag-seal.locked .seal-badge-top {
            background: #065f46;
            color: #a7f3d0;
        }

        .seal-caption-bottom {
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            font-family: 'Courier New', monospace;
            font-size: 8px;
            font-weight: 800;
            color: #0f172a;
            background: rgba(255,255,255,0.92);
            padding: 1px 5px;
            border-radius: 4px;
            white-space: nowrap;
            pointer-events: none;
            border: 1px solid rgba(15,23,42,0.12);
        }

        /* Visible Corner Resize Handles */
        .resize-handle {
            position: absolute;
            width: 11px;
            height: 11px;
            background: #bef264;
            border: 2px solid #0f172a;
            border-radius: 3px;
            display: none;
            z-index: 1030;
        }
        .drag-seal.selected:not(.locked) .resize-handle { display: block; }
        .rh-nw { top: -6px; left: -6px; cursor: nwse-resize; }
        .rh-ne { top: -6px; right: -6px; cursor: nesw-resize; }
        .rh-sw { bottom: -6px; left: -6px; cursor: nesw-resize; }
        .rh-se { bottom: -6px; right: -6px; cursor: nwse-resize; }

        .btn-save {
            position: fixed;
            bottom: 22px;
            right: 26px;
            background: #bef264;
            color: #0f172a;
            border: none;
            padding: 15px 30px;
            border-radius: 100px;
            font-weight: 900;
            font-size: 13px;
            letter-spacing: 0.04em;
            cursor: pointer;
            box-shadow: 0 20px 45px rgba(0,0,0,0.55);
            transition: 0.2s;
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-save:hover { transform: translateY(-3px) scale(1.03); background: #d9f99d; }

        .loading-overlay {
            position: fixed;
            inset: 0;
            background: rgba(11, 17, 32, 0.88);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 99999;
            gap: 12px;
            font-size: 13px;
            font-weight: 700;
            color: #bef264;
        }

        /* Responsive Mobile/Tablet Toggle Button */
        .mobile-panel-toggle {
            display: none;
            position: fixed;
            top: 14px;
            left: 14px;
            z-index: 10001;
            background: #0f172a;
            color: #bef264;
            border: 1px solid rgba(190, 242, 100, 0.4);
            padding: 9px 14px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 10px 25px rgba(0,0,0,0.45);
            align-items: center;
            gap: 6px;
        }

        @media (max-width: 1024px) {
            .mobile-panel-toggle { display: inline-flex; }
            .sidebar {
                left: 0;
                top: 0;
                bottom: 0;
                width: min(324px, 88vw);
                border-radius: 0 22px 22px 0;
                transform: translateX(-105%);
                transition: transform 0.25s ease;
                padding-top: 58px;
            }
            .sidebar.open { transform: translateX(0); }
            .editor-wrapper {
                margin-left: 0;
                padding: 64px 12px 110px 12px;
            }
            .page-header,
            .pdf-page-canvas {
                width: min(794px, calc(100vw - 24px));
            }
            .btn-save {
                left: 14px;
                right: 14px;
                bottom: 14px;
                justify-content: center;
                padding: 13px 20px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

<button type="button" class="mobile-panel-toggle" id="mobilePanelToggle" onclick="document.querySelector('.sidebar').classList.toggle('open')">
    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
    <span>Panel TTD</span>
</button>

<div id="loading-overlay" class="loading-overlay">
    <div>Memuat {{ $totalPages }} halaman PDF dengan kalibrasi presisi 1:1...</div>
</div>

<div class="sidebar">
    <div class="brand-title">
        <span>YOTA SIGNATURE</span>
        <span class="badge-crypto">1:1 PRESISI • ED25519</span>
    </div>

    @if(session('success'))
        <div class="flash-ok">✓ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="flash-err">✕ {{ session('error') }}</div>
    @endif

    <div class="doc-meta">
        <div><strong>{{ $document->title }}</strong></div>
        <div>Total Halaman: <strong>{{ $totalPages }} Halaman</strong> • Tarik sudut kotak QR untuk menyesuaikan ukuran secara proporsional.</div>
        @if($document->compressed_size_bytes)
            <div>Ukuran: <strong>{{ number_format($document->compressed_size_bytes / 1024, 1) }} KB</strong>
                @if($document->compression_savings_percent > 0)
                    <span style="color:#34d399;">(-{{ $document->compression_savings_percent }}%)</span>
                @endif
            </div>
        @endif
    </div>

    @if($totalPages > 1)
    <div class="security-banner">
        <strong>Cryptographic Page-Lock Aktif</strong><br>
        Halaman 1 s/d {{ $totalPages - 1 }} otomatis dikunci <strong>Page Key Ed25519 + Micro-QR</strong> yang terantai ke QR Abadi.
    </div>
    @endif

    <div>
        <div class="section-label"><span>Navigasi Halaman</span><span>{{ $totalPages }} Hal</span></div>
        <div class="page-nav" id="page-nav">
            @foreach($pages as $p)
                <button type="button" class="page-pill {{ $p['page'] === $totalPages ? 'active' : '' }}" data-jump="{{ $p['page'] }}">
                    Hal {{ $p['page'] }}
                </button>
            @endforeach
        </div>
    </div>

    <div>
        <div class="section-label">
            <span>Daftar TTD / Segel</span>
            <span id="sig-count-badge">1 TTD</span>
        </div>
        <div class="sig-list" id="sig-list"></div>
        <button type="button" class="btn-add-sig" id="btn-add-sig" style="margin-top:6px;">
            + TAMBAH TTD / PENANDATANGAN
        </button>
    </div>

    <div class="control-box" id="active-controls">
        <div class="section-label" style="margin-bottom:0;">
            <span id="active-sig-title">Pengaturan TTD #1</span>
            <span style="font-size:9px;color:#bef264;">↑↓←→ Geser Halus</span>
        </div>

        <div class="field">
            <label>Penandatangan (Pejabat)</label>
            <select id="ctrl-official">
                @foreach($officials as $of)
                    <option value="{{ $of->id }}">{{ $of->name }} {{ $of->position ? '— ' . $of->position : '' }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label>Peran / Keterangan TTD (Opsional)</label>
            <input type="text" id="ctrl-label" placeholder="Contoh: Mengetahui, Direktur, Pihak Kedua">
        </div>

        <div class="field">
            <label>Lokasi Halaman</label>
            <select id="ctrl-page">
                @foreach($pages as $p)
                    <option value="{{ $p['page'] }}">Halaman {{ $p['page'] }} ({{ $p['width'] }} × {{ $p['height'] }} mm)</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label>Ukuran QR Abadi (<span id="lbl-size">30</span> × <span id="lbl-size-h">30</span> mm)</label>
            <input type="range" id="ctrl-size" min="12" max="90" step="0.5" value="30">
            <div class="preset-row">
                <button type="button" class="preset-btn" onclick="setSizePreset(18)">18mm</button>
                <button type="button" class="preset-btn" onclick="setSizePreset(25)">25mm</button>
                <button type="button" class="preset-btn" onclick="setSizePreset(32)">32mm</button>
                <button type="button" class="preset-btn" onclick="setSizePreset(42)">42mm</button>
            </div>
        </div>

        <div class="coord-grid">
            <div class="field">
                <label>X (mm)</label>
                <input type="number" step="0.5" id="num-x">
            </div>
            <div class="field">
                <label>Y (mm)</label>
                <input type="number" step="0.5" id="num-y">
            </div>
            <div class="field">
                <label>Size (mm)</label>
                <input type="number" step="0.5" min="12" max="90" id="num-s">
            </div>
        </div>
    </div>

    {{-- Undang User Terdaftar untuk TTD Bersama pada Dokumen Ini --}}
    @if($isOwnerOrAdmin)
        <div class="collab-box">
            <div class="section-label" style="margin-bottom:0;color:#6ee7b7;">
                <span>Undang User TTD Bersama</span>
                <span>{{ $document->collaborators->count() }}</span>
            </div>

            @if($document->collaborators->isNotEmpty())
                <div style="display:flex;flex-direction:column;gap:5px;">
                    @foreach($document->collaborators as $col)
                        <div class="collab-pill">
                            <div style="min-width:0;">
                                <div style="font-weight:700;color:#f1f5f9;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    {{ $col->user?->name ?? 'User' }}
                                </div>
                                <div style="font-size:9.5px;color:{{ $col->status === 'signed' ? '#34d399' : '#fbbf24' }};">
                                    {{ $col->signer_label ?: ($col->user?->position ?? '') }} • {{ $col->status === 'signed' ? 'Sudah TTD' : 'Menunggu TTD' }}
                                </div>
                            </div>
                            <form action="{{ route('pdf.collaborators.remove', [$document->id, $col->id]) }}" method="POST" style="margin:0;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="sig-item-del" title="Hapus akses TTD">Hapus</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif

            @if($invitableUsers->isNotEmpty())
                <form action="{{ route('pdf.collaborators.invite', $document->id) }}" method="POST" style="display:flex;flex-direction:column;gap:7px;">
                    @csrf
                    <div class="field">
                        <label>Pilih User Terdaftar</label>
                        <select name="user_id" required>
                            <option value="">-- Pilih User --</option>
                            @foreach($invitableUsers as $iu)
                                <option value="{{ $iu->id }}">{{ $iu->name }} {{ $iu->position ? '(' . $iu->position . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>Peran / Keterangan TTD (Opsional)</label>
                        <input type="text" name="signer_label" placeholder="Contoh: Mengetahui, Menyetujui">
                    </div>
                    <button type="submit" class="btn-add-sig" style="border-style:solid;background:rgba(16,185,129,0.2);color:#6ee7b7;border-color:rgba(52,211,153,0.45);">
                        UNDANG USER INI UNTUK TTD
                    </button>
                </form>
            @else
                <div style="font-size:10px;color:#94a3b8;">Semua user aktif sudah diundang atau belum ada user terdaftar lainnya.</div>
            @endif
        </div>
    @else
        <div class="collab-box">
            <div style="font-size:10.5px;color:#a7f3d0;line-height:1.45;">
                <strong>Mode TTD Bersama</strong><br>
                Anda diundang untuk membubuhkan TTD Anda pada dokumen ini. TTD milik penandatangan lain terkunci aman.
            </div>
        </div>
    @endif
</div>

<form id="seal-form" action="{{ route('pdf.process', $document->id) }}" method="POST">
    @csrf
    <input type="hidden" name="signatures_json" id="signatures-json">
    <button type="submit" class="btn-save" id="btn-submit">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
        <span>TERBITKAN SEGEL KRIPTOGRAFI (<span id="btn-sig-count">1</span> TTD)</span>
    </button>
</form>

<div class="editor-wrapper" id="pages-container">
    @foreach($pages as $p)
        <div class="page-block" id="page-block-{{ $p['page'] }}" data-page="{{ $p['page'] }}">
            <div class="page-header">
                <span class="pg-tag">HALAMAN {{ $p['page'] }} / {{ $totalPages }} ({{ $p['width'] }}×{{ $p['height'] }}mm)</span>
                @if($totalPages > 1 && $p['page'] < $totalPages)
                    <span class="pg-lock-tag">AUTO PAGE-LOCK KEY + MICRO-QR</span>
                @endif
            </div>
            <div class="pdf-page-canvas"
                 id="pdf-canvas-{{ $p['page'] }}"
                 data-page="{{ $p['page'] }}"
                 data-width="{{ $p['width'] }}"
                 data-height="{{ $p['height'] }}"
                 style="aspect-ratio: {{ $p['width'] }} / {{ $p['height'] }};">
                <canvas id="pdf-render-{{ $p['page'] }}"></canvas>

                @if($totalPages > 1 && $p['page'] < $totalPages)
                    <div class="page-lock-preview">
                        <span>CRYPTO PAGE LOCK [{{ $p['page'] }}/{{ $totalPages }}] | KEY: YK-P{{ $p['page'] }}-XXXX-XXXX | ED25519</span>
                        <div class="micro-qr-box">QR</div>
                    </div>
                @endif
            </div>
        </div>
    @endforeach
</div>

<script>
    const PDF_URL = @json(asset('storage/' . $document->original_file_path));
    const PAGES = @json($pages);
    const OFFICIALS = @json($officials);
    const TOTAL_PAGES = {{ $totalPages }};
    const DEFAULT_OFFICIAL_ID = {{ (int) ($myOfficialId ?? $document->official_id) }};
    const MY_DEFAULT_LABEL = @json($myDefaultLabel ?? '');

    // SVG pratinjau pola QR Code agar footprint visual 100% sesuai hasil cetak
    const QR_PREVIEW_SVG = `
        <svg class="qr-preview-svg" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
            <rect x="4" y="4" width="28" height="28" fill="none" stroke="#0f172a" stroke-width="6"/>
            <rect x="12" y="12" width="12" height="12" fill="#0f172a"/>
            <rect x="68" y="4" width="28" height="28" fill="none" stroke="#0f172a" stroke-width="6"/>
            <rect x="76" y="12" width="12" height="12" fill="#0f172a"/>
            <rect x="4" y="68" width="28" height="28" fill="none" stroke="#0f172a" stroke-width="6"/>
            <rect x="12" y="76" width="12" height="12" fill="#0f172a"/>
            <rect x="42" y="10" width="8" height="8" fill="#0f172a"/><rect x="54" y="18" width="8" height="8" fill="#0f172a"/>
            <rect x="10" y="44" width="10" height="8" fill="#0f172a"/><rect x="26" y="44" width="8" height="14" fill="#0f172a"/>
            <rect x="42" y="42" width="16" height="16" rx="3" fill="#10b981"/>
            <rect x="66" y="44" width="10" height="10" fill="#0f172a"/><rect x="82" y="48" width="12" height="8" fill="#0f172a"/>
            <rect x="44" y="68" width="8" height="10" fill="#0f172a"/><rect x="58" y="64" width="12" height="10" fill="#0f172a"/>
            <rect x="76" y="68" width="16" height="10" fill="#0f172a"/><rect x="44" y="84" width="16" height="10" fill="#0f172a"/>
            <rect x="68" y="84" width="10" height="10" fill="#0f172a"/><rect x="84" y="84" width="10" height="10" fill="#0f172a"/>
        </svg>
    `;

    // State multi-TTD (semua koordinat & ukuran dalam MM murni sesuai FPDI!)
    let signatures = @json($existingSignatures).map((s, idx) => ({
        uid: 'sig_' + (idx + 1) + '_' + Date.now(),
        official_id: Number(s.official_id || DEFAULT_OFFICIAL_ID),
        signed_by_user_id: s.signed_by_user_id ? Number(s.signed_by_user_id) : null,
        signer_label: s.signer_label || '',
        page_number: Number(s.page_number || TOTAL_PAGES),
        pos_x: Number(s.pos_x || 25),
        pos_y: Number(s.pos_y || 185),
        qr_size: Number(s.qr_size || 30),
        locked: Boolean(s.locked),
    }));

    let selectedUid = (signatures.find(s => !s.locked) || signatures[0])?.uid || null;
    let currentFocusPage = (signatures.find(s => s.uid === selectedUid) || signatures[0])?.page_number || TOTAL_PAGES;

    function getOfficialName(id) {
        const found = OFFICIALS.find(o => Number(o.id) === Number(id));
        return found ? found.name : 'Pejabat';
    }

    function getPageDim(pageNum) {
        return PAGES.find(p => Number(p.page) === Number(pageNum)) || PAGES[0];
    }

    function getSelectedSig() {
        return signatures.find(s => s.uid === selectedUid) || signatures[0];
    }

    function clampSig(sig) {
        const dim = getPageDim(sig.page_number);
        const maxAllowedSize = Math.min(90, dim.width - 4, dim.height - 12);
        sig.qr_size = Math.max(12, Math.min(maxAllowedSize, Number(sig.qr_size) || 30));
        sig.pos_x = Math.max(0, Math.min(dim.width - sig.qr_size, Number(sig.pos_x) || 0));
        sig.pos_y = Math.max(0, Math.min(dim.height - sig.qr_size, Number(sig.pos_y) || 0));
    }

    /**
     * Terapkan posisi & ukuran dalam PERSENTASE persis terhadap dimensi halaman MM.
     * Ini menjamin 100% akurat 1:1 terhadap output FPDI di semua resolusi layar & zoom!
     */
    function applySealGeometry(el, sig) {
        const dim = getPageDim(sig.page_number);
        el.style.left   = ((sig.pos_x / dim.width) * 100).toFixed(4) + '%';
        el.style.top    = ((sig.pos_y / dim.height) * 100).toFixed(4) + '%';
        el.style.width  = ((sig.qr_size / dim.width) * 100).toFixed(4) + '%';
        el.style.height = ((sig.qr_size / dim.height) * 100).toFixed(4) + '%';

        const badge = el.querySelector('.seal-badge-top');
        if (badge) {
            const idx = signatures.findIndex(s => s.uid === sig.uid) + 1;
            badge.textContent = `${sig.locked ? '[LOCK] ' : ''}TTD #${idx} • ${sig.qr_size.toFixed(1)}mm`;
        }
    }

    function renderAllSeals() {
        document.querySelectorAll('.drag-seal').forEach(el => el.remove());

        signatures.forEach((sig, index) => {
            clampSig(sig);
            const canvasEl = document.getElementById('pdf-canvas-' + sig.page_number);
            if (!canvasEl) return;

            const el = document.createElement('div');
            el.className = 'drag-seal' + (sig.locked ? ' locked' : '') + (sig.uid === selectedUid ? ' selected' : '');
            el.dataset.uid = sig.uid;

            const displayLabel = sig.signer_label ? sig.signer_label : getOfficialName(sig.official_id);
            el.innerHTML = `
                <span class="seal-badge-top">${sig.locked ? '[LOCK] ' : ''}TTD #${index + 1} • ${sig.qr_size.toFixed(1)}mm</span>
                ${QR_PREVIEW_SVG}
                <span class="seal-caption-bottom">${escapeHtml(displayLabel.slice(0, 22))}</span>
                <span class="resize-handle rh-nw"></span>
                <span class="resize-handle rh-ne"></span>
                <span class="resize-handle rh-sw"></span>
                <span class="resize-handle rh-se"></span>
            `;

            applySealGeometry(el, sig);

            if (!sig.locked) {
                el.addEventListener('mousedown', () => selectSignature(sig.uid));
                el.addEventListener('touchstart', () => selectSignature(sig.uid), { passive: true });
            }

            canvasEl.appendChild(el);
        });

        bindInteract();
        renderSidebarList();
        syncControlsFromSelected();
        syncHiddenInput();
    }

    function bindInteract() {
        interact('.drag-seal').unset();

        // 1. DRAG dengan kalibrasi langsung ke rect halaman aktual (pixel -> mm persis!)
        interact('.drag-seal:not(.locked)').draggable({
            listeners: {
                start(event) {
                    const uid = event.target.dataset.uid;
                    if (uid && uid !== selectedUid) {
                        selectSignature(uid, false);
                    }
                },
                move(event) {
                    const uid = event.target.dataset.uid;
                    const sig = signatures.find(s => s.uid === uid);
                    if (!sig || sig.locked) return;

                    const parent = event.target.parentElement;
                    const rect = parent.getBoundingClientRect();
                    const dim = getPageDim(sig.page_number);

                    // Konversi delta pixel layar ke milimeter murni berdasarkan lebar/tinggi halaman aktual
                    const dxMm = (event.dx / rect.width) * dim.width;
                    const dyMm = (event.dy / rect.height) * dim.height;

                    sig.pos_x += dxMm;
                    sig.pos_y += dyMm;
                    clampSig(sig);

                    applySealGeometry(event.target, sig);
                    if (sig.uid === selectedUid) syncNumericReadout(sig);
                    syncHiddenInput();
                }
            }
        })
        // 2. RESIZE langsung dari 4 sudut kotak QR (terkunci rasio 1:1 persegi!)
        .resizable({
            edges: { left: true, right: true, bottom: true, top: true },
            margin: 12,
            listeners: {
                start(event) {
                    const uid = event.target.dataset.uid;
                    if (uid && uid !== selectedUid) {
                        selectSignature(uid, false);
                    }
                },
                move(event) {
                    const uid = event.target.dataset.uid;
                    const sig = signatures.find(s => s.uid === uid);
                    if (!sig || sig.locked) return;

                    const parent = event.target.parentElement;
                    const rect = parent.getBoundingClientRect();
                    const dim = getPageDim(sig.page_number);

                    // Hitung ukuran baru dalam mm berdasarkan perubahan terbesar (width/height) agar selalu 1:1 persegi
                    const newWmm = (event.rect.width / rect.width) * dim.width;
                    const newHmm = (event.rect.height / rect.height) * dim.height;
                    const prevSize = sig.qr_size;
                    let targetSize = (Math.abs(newWmm - prevSize) >= Math.abs(newHmm - prevSize)) ? newWmm : newHmm;

                    const maxSize = Math.min(90, dim.width - 4, dim.height - 12);
                    targetSize = Math.max(12, Math.min(maxSize, targetSize));
                    const sizeDelta = targetSize - prevSize;

                    // Jika resize dari sisi kiri atau atas, geser pos_x / pos_y agar sudut berlawanan tetap diam
                    if (event.edges.left) {
                        sig.pos_x -= sizeDelta;
                    }
                    if (event.edges.top) {
                        sig.pos_y -= sizeDelta;
                    }
                    sig.qr_size = targetSize;
                    clampSig(sig);

                    applySealGeometry(event.target, sig);
                    if (sig.uid === selectedUid) syncNumericReadout(sig);
                    syncHiddenInput();
                }
            }
        });
    }

    function renderSidebarList() {
        const listEl = document.getElementById('sig-list');
        listEl.innerHTML = '';

        document.getElementById('sig-count-badge').innerText = signatures.length + ' TTD';
        document.getElementById('btn-sig-count').innerText = signatures.length;

        const editableCount = signatures.filter(s => !s.locked).length;
        signatures.forEach((sig, index) => {
            const item = document.createElement('div');
            item.className = 'sig-item' + (sig.uid === selectedUid ? ' active' : '');
            item.style.opacity = sig.locked ? '0.65' : '1';
            item.innerHTML = `
                <div>
                    <div class="sig-item-title">${sig.locked ? '[LOCK] ' : ''}TTD #${index + 1} • Hal ${sig.page_number} (${sig.qr_size.toFixed(0)}mm)</div>
                    <div class="sig-item-sub">${escapeHtml(sig.signer_label || getOfficialName(sig.official_id))}${sig.locked ? ' (Terkunci)' : ''}</div>
                </div>
                ${(!sig.locked && editableCount > 1) ? `<button type="button" class="sig-item-del" data-del="${sig.uid}">✕</button>` : ''}
            `;

            item.addEventListener('click', (e) => {
                if (e.target.dataset.del) {
                    e.stopPropagation();
                    removeSignature(e.target.dataset.del);
                    return;
                }
                if (sig.locked) {
                    jumpToPage(sig.page_number);
                    return;
                }
                selectSignature(sig.uid, true);
            });

            listEl.appendChild(item);
        });
    }

    function selectSignature(uid, scrollToPage = false) {
        selectedUid = uid;
        const sig = getSelectedSig();
        if (!sig) return;
        currentFocusPage = sig.page_number;

        document.querySelectorAll('.drag-seal').forEach(el => {
            el.classList.toggle('selected', el.dataset.uid === selectedUid);
        });
        renderSidebarList();
        syncControlsFromSelected();

        if (scrollToPage) jumpToPage(sig.page_number);
    }

    function syncNumericReadout(sig) {
        document.getElementById('ctrl-size').value = sig.qr_size.toFixed(1);
        document.getElementById('lbl-size').innerText = sig.qr_size.toFixed(1);
        document.getElementById('lbl-size-h').innerText = sig.qr_size.toFixed(1);
        document.getElementById('num-x').value = sig.pos_x.toFixed(1);
        document.getElementById('num-y').value = sig.pos_y.toFixed(1);
        document.getElementById('num-s').value = sig.qr_size.toFixed(1);
    }

    function syncControlsFromSelected() {
        const sig = getSelectedSig();
        if (!sig) return;
        const idx = signatures.findIndex(s => s.uid === sig.uid) + 1;

        document.getElementById('active-sig-title').innerText = `Pengaturan TTD #${idx}`;
        document.getElementById('ctrl-official').value = String(sig.official_id);
        document.getElementById('ctrl-label').value = sig.signer_label || '';
        document.getElementById('ctrl-page').value = String(sig.page_number);
        syncNumericReadout(sig);
    }

    function syncHiddenInput() {
        const payload = signatures.map(s => ({
            official_id: s.official_id,
            signed_by_user_id: s.signed_by_user_id,
            signer_label: s.signer_label,
            page_number: s.page_number,
            pos_x: Number(s.pos_x.toFixed(2)),
            pos_y: Number(s.pos_y.toFixed(2)),
            qr_size: Number(s.qr_size.toFixed(2)),
            locked: Boolean(s.locked),
        }));
        document.getElementById('signatures-json').value = JSON.stringify(payload);
    }

    function setSizePreset(mm) {
        const sig = getSelectedSig();
        if (!sig || sig.locked) return;
        sig.qr_size = Number(mm);
        clampSig(sig);
        const el = document.querySelector(`.drag-seal[data-uid="${sig.uid}"]`);
        if (el) applySealGeometry(el, sig);
        syncNumericReadout(sig);
        renderSidebarList();
        syncHiddenInput();
    }

    function removeSignature(uid) {
        const editable = signatures.filter(s => !s.locked);
        if (editable.length <= 1) return;
        signatures = signatures.filter(s => s.uid !== uid);
        if (selectedUid === uid) {
            selectedUid = (signatures.find(s => !s.locked) || signatures[0]).uid;
        }
        renderAllSeals();
    }

    function jumpToPage(pageNum) {
        currentFocusPage = Number(pageNum);
        document.querySelectorAll('.page-pill').forEach(btn => {
            btn.classList.toggle('active', Number(btn.dataset.jump) === currentFocusPage);
        });
        const block = document.getElementById('page-block-' + pageNum);
        if (block) block.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function escapeHtml(str) {
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // Event Listeners
    document.getElementById('btn-add-sig').addEventListener('click', () => {
        const dim = getPageDim(currentFocusPage);
        const offset = (signatures.length % 4) * 20;
        const newSig = {
            uid: 'sig_' + Date.now() + '_' + Math.floor(Math.random() * 1000),
            official_id: DEFAULT_OFFICIAL_ID,
            signed_by_user_id: null,
            signer_label: MY_DEFAULT_LABEL || ('Penandatangan ' + (signatures.length + 1)),
            page_number: currentFocusPage,
            pos_x: Math.min(dim.width - 35, 25 + offset),
            pos_y: Math.min(dim.height - 45, 185),
            qr_size: 30,
            locked: false,
        };
        signatures.push(newSig);
        selectedUid = newSig.uid;
        renderAllSeals();
        jumpToPage(currentFocusPage);
    });

    document.getElementById('ctrl-official').addEventListener('change', (e) => {
        const sig = getSelectedSig();
        if (!sig || sig.locked) return;
        sig.official_id = Number(e.target.value);
        renderAllSeals();
    });

    document.getElementById('ctrl-label').addEventListener('input', (e) => {
        const sig = getSelectedSig();
        if (!sig || sig.locked) return;
        sig.signer_label = e.target.value;
        const el = document.querySelector(`.drag-seal[data-uid="${sig.uid}"] .seal-caption-bottom`);
        if (el) el.textContent = (sig.signer_label || getOfficialName(sig.official_id)).slice(0, 22);
        renderSidebarList();
        syncHiddenInput();
    });

    document.getElementById('ctrl-page').addEventListener('change', (e) => {
        const sig = getSelectedSig();
        if (!sig || sig.locked) return;
        sig.page_number = Number(e.target.value);
        currentFocusPage = sig.page_number;
        renderAllSeals();
        jumpToPage(sig.page_number);
    });

    document.getElementById('ctrl-size').addEventListener('input', (e) => {
        setSizePreset(Number(e.target.value));
    });

    // Input angka presisi X, Y, Size (mm)
    ['num-x', 'num-y', 'num-s'].forEach(id => {
        document.getElementById(id).addEventListener('input', () => {
            const sig = getSelectedSig();
            if (!sig || sig.locked) return;
            const nx = parseFloat(document.getElementById('num-x').value);
            const ny = parseFloat(document.getElementById('num-y').value);
            const ns = parseFloat(document.getElementById('num-s').value);
            if (!isNaN(nx)) sig.pos_x = nx;
            if (!isNaN(ny)) sig.pos_y = ny;
            if (!isNaN(ns)) sig.qr_size = ns;
            clampSig(sig);
            const el = document.querySelector(`.drag-seal[data-uid="${sig.uid}"]`);
            if (el) applySealGeometry(el, sig);
            document.getElementById('ctrl-size').value = sig.qr_size.toFixed(1);
            document.getElementById('lbl-size').innerText = sig.qr_size.toFixed(1);
            document.getElementById('lbl-size-h').innerText = sig.qr_size.toFixed(1);
            syncHiddenInput();
        });
    });

    // Tombol panah keyboard untuk geser halus 0.5mm (Shift = 2mm)
    document.addEventListener('keydown', (e) => {
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) return;
        const sig = getSelectedSig();
        if (!sig || sig.locked) return;
        const step = e.shiftKey ? 2.0 : 0.5;
        let moved = false;
        if (e.key === 'ArrowLeft')  { sig.pos_x -= step; moved = true; }
        if (e.key === 'ArrowRight') { sig.pos_x += step; moved = true; }
        if (e.key === 'ArrowUp')    { sig.pos_y -= step; moved = true; }
        if (e.key === 'ArrowDown')  { sig.pos_y += step; moved = true; }
        if (moved) {
            e.preventDefault();
            clampSig(sig);
            const el = document.querySelector(`.drag-seal[data-uid="${sig.uid}"]`);
            if (el) applySealGeometry(el, sig);
            syncNumericReadout(sig);
            syncHiddenInput();
        }
    });

    document.querySelectorAll('.page-pill').forEach(btn => {
        btn.addEventListener('click', () => jumpToPage(btn.dataset.jump));
    });

    document.getElementById('seal-form').addEventListener('submit', () => {
        syncHiddenInput();
        const btn = document.getElementById('btn-submit');
        btn.disabled = true;
        btn.innerHTML = '<span>MENYEGEL KRIPTOGRAFI ED25519...</span>';
    });

    // Render SEMUA halaman PDF dengan PDF.js (resolusi tajam 2.0x)
    async function renderPdfPages() {
        try {
            pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
            const pdfDoc = await pdfjsLib.getDocument(PDF_URL).promise;

            for (let pageNum = 1; pageNum <= pdfDoc.numPages; pageNum++) {
                const page = await pdfDoc.getPage(pageNum);
                const canvas = document.getElementById('pdf-render-' + pageNum);
                if (!canvas) continue;

                const viewport = page.getViewport({ scale: 2.0 });
                canvas.width = viewport.width;
                canvas.height = viewport.height;

                const ctx = canvas.getContext('2d');
                await page.render({ canvasContext: ctx, viewport: viewport }).promise;
            }
        } catch (err) {
            console.error('PDF.js render error:', err);
        } finally {
            document.getElementById('loading-overlay').style.display = 'none';
            renderAllSeals();
            const activeSig = getSelectedSig();
            if (activeSig) jumpToPage(activeSig.page_number);
        }
    }

    renderPdfPages();
</script>
</body>
</html>
