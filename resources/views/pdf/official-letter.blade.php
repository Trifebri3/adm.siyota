<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $perihal }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 36mm 24mm 34mm 24mm;
        }

        /* Background Resmi Full A4 (Kop + Border Wave + Footer Yayasan) di Setiap Halaman */
        .letterhead-bg {
            position: fixed;
            top: -36mm;
            left: -24mm;
            width: 210mm;
            height: 297mm;
            z-index: -10;
        }

        body {
            font-family: "Times New Roman", Times, Georgia, serif;
            font-size: 11pt;
            line-height: 1.48;
            color: #111827;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat Tetap di Setiap Halaman */
        .kop-header {
            position: fixed;
            top: -26mm;
            left: 0;
            right: 0;
            height: 22mm;
        }

        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }

        .kop-logo {
            height: 18mm;
            width: auto;
            vertical-align: middle;
        }

        .kop-brand-title {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 14pt;
            font-weight: bold;
            color: #0d5c57;
            line-height: 1.05;
            margin: 0;
        }

        .kop-brand-sub {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 7.2pt;
            font-weight: bold;
            color: #475569;
            margin-top: 2px;
        }

        /* Footer Resmi Yayasan Tetap di Setiap Halaman */
        .official-footer {
            position: fixed;
            bottom: -26mm;
            left: -23mm;
            right: -23mm;
            height: 22mm;
            background-color: #dce6cf;
            border-top: 2.2pt solid #6b9e4b;
            padding: 3.5mm 23mm 0 23mm;
            font-family: Helvetica, Arial, sans-serif;
        }

        .footer-org {
            font-size: 8.2pt;
            font-weight: bold;
            color: #1e293b;
            letter-spacing: 0.3px;
            margin-bottom: 1px;
        }

        .footer-ahu {
            font-size: 7.5pt;
            font-weight: bold;
            color: #1e293b;
            margin-bottom: 1.5px;
        }

        .footer-addr {
            font-size: 6.8pt;
            color: #334155;
            line-height: 1.3;
        }

        .footer-contact {
            font-size: 7pt;
            color: #1e293b;
            margin-top: 1.5px;
        }

        /* Konten Surat */
        .date-line {
            text-align: right;
            margin-bottom: 8pt;
            font-size: 11pt;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14pt;
        }

        .meta-table td {
            vertical-align: top;
            padding: 1.5pt 0;
            font-size: 11pt;
        }

        .meta-label {
            width: 20%;
            font-weight: bold;
        }

        .meta-colon {
            width: 3%;
            text-align: center;
        }

        .meta-value {
            width: 77%;
        }

        .recipient-block {
            margin-bottom: 14pt;
            line-height: 1.4;
        }

        .salutation-bold {
            font-weight: bold;
            margin-bottom: 8pt;
        }

        .salutation-sub {
            margin-bottom: 10pt;
        }

        /* Isi Surat dari Word-like Rich Text Editor */
        .letter-body {
            text-align: justify;
        }

        .letter-body p {
            margin: 0 0 8pt 0;
            text-indent: 1.25cm;
            text-align: justify;
        }

        .letter-body p[style*="text-align: center"],
        .letter-body p[style*="text-align:center"],
        .letter-body p[style*="text-align: right"],
        .letter-body p[style*="text-align:right"] {
            text-indent: 0;
        }

        .letter-body ol,
        .letter-body ul {
            margin: 4pt 0 10pt 0;
            padding-left: 1.35cm;
        }

        .letter-body li {
            margin-bottom: 5pt;
            text-align: justify;
        }

        .letter-body table {
            width: 100%;
            border-collapse: collapse;
            margin: 8pt 0 10pt 0;
            font-size: 10.5pt;
        }

        .letter-body table td,
        .letter-body table th {
            vertical-align: top;
        }

        .letter-body h1, .letter-body h2, .letter-body h3 {
            font-family: "Times New Roman", Times, Georgia, serif;
            margin: 10pt 0 6pt 0;
            text-indent: 0;
        }

        /* Blok Tanda Tangan (tidak terpotong antar halaman) */
        .signature-block {
            margin-top: 14pt;
            page-break-inside: avoid;
        }

        .signature-org {
            font-weight: bold;
            margin-top: 4pt;
        }

        .signature-space {
            height: 24mm;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }

        .signature-position {
            margin-top: 1pt;
        }
    </style>
</head>
<body>

    @if(!empty($borderDataUri))
        {{-- KOP + BORDER WAVE + FOOTER RESMI DARI public/border surat yac.png (Otomatis di Setiap Halaman) --}}
        <img src="{{ $borderDataUri }}" class="letterhead-bg" alt="Kop Surat Resmi YOTA">
    @else
        {{-- Fallback Kop & Footer HTML jika file border surat yac.png tidak ada --}}
        <div class="kop-header">
            <table class="kop-table">
                <tr>
                    @if(!empty($logoDataUri))
                        <td style="width: 19mm; vertical-align: middle;">
                            <img src="{{ $logoDataUri }}" class="kop-logo" alt="Logo YOTA">
                        </td>
                    @endif
                    <td style="vertical-align: middle; padding-left: 3px;">
                        <div class="kop-brand-title">Yota Adiwidya Center</div>
                        <div class="kop-brand-sub">Yayasan Yota Wujudkan Asa</div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="official-footer">
            <div class="footer-org">YAYASAN YOTA WUJUDKAN ASA</div>
            <div class="footer-ahu">AHU-0024699.AH.01.04.Tahun 2025</div>
            <div class="footer-addr">KOMPLEK BUMI PANYILEUKAN BLOK P8 NO.1 RT. 001 RW. 009, CIPADUNG KIDUL, PANYILEUKAN, KOTA BANDUNG, JAWA BARAT</div>
            <div class="footer-contact">Telp. +62 851-1771-3303 | Email: yotaadiwidyacenter@gmail.com | Website: www.Siyota.org</div>
        </div>
    @endif

    {{-- TANGGAL SURAT --}}
    <div class="date-line">
        {{ $city }}, {{ $formattedDate }}
    </div>

    {{-- NOMOR, LAMPIRAN, PERIHAL --}}
    <table class="meta-table">
        <tr>
            <td class="meta-label">Nomor Surat</td>
            <td class="meta-colon">:</td>
            <td class="meta-value">{{ $nomorSurat }}</td>
        </tr>
        <tr>
            <td class="meta-label">Lampiran</td>
            <td class="meta-colon">:</td>
            <td class="meta-value">{{ $lampiran ?: '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Perihal</td>
            <td class="meta-colon">:</td>
            <td class="meta-value"><strong>{{ $perihal }}</strong></td>
        </tr>
    </table>

    {{-- TUJUAN SURAT --}}
    <div class="recipient-block">
        <div><strong>Kepada Yth.</strong></div>
        <div>{!! nl2br(e($recipient)) !!}</div>
        @if(!empty($recipientPlace))
            <div>{{ $recipientPlace }}</div>
        @endif
    </div>

    {{-- SALAM PEMBUKA --}}
    <div class="salutation-bold">{{ $salutation ?: 'Salam Inovasi dan Pengetahuan,' }}</div>
    <div class="salutation-sub">Dengan hormat,</div>

    {{-- ISI SURAT --}}
    <div class="letter-body">
        {!! $bodyHtml !!}
    </div>

    {{-- PENUTUP & TANDA TANGAN --}}
    <div class="signature-block">
        <div>Hormat kami,</div>
        <div class="signature-org">Yota Adiwidya Center</div>
        <div class="signature-space"></div>
        <div class="signature-name">{{ $signerName }}</div>
        <div class="signature-position">{{ $signerPosition }}</div>
    </div>

</body>
</html>
