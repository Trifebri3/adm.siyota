<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Document;
use App\Models\Official;
use App\Services\LetterTemplateLibrary;
use App\Services\OfficialLetterPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class LetterBuilderController extends Controller
{
    public function create()
    {
        $user = auth()->user();
        $officials = Official::orderBy('name')->get();
        $myOfficial = $officials->firstWhere('user_id', $user->id) ?? $officials->first();

        $nextNumber = AppSetting::getNextLetterNumber();
        $nextSeq = AppSetting::formatLetterSequence($nextNumber);
        $romanMonth = LetterTemplateLibrary::toRomanMonth((int) now()->format('n'));
        $year = now()->format('Y');

        return view('admin.letters.builder', [
            'templates'      => LetterTemplateLibrary::all(),
            'officials'      => $officials,
            'myOfficial'     => $myOfficial,
            'nextSeq'        => $nextSeq,
            'romanMonth'     => $romanMonth,
            'year'           => $year,
            'todayIso'       => now()->format('Y-m-d'),
            'defaultSigner'  => $myOfficial?->name ?? $user->name,
            'defaultPos'     => $myOfficial?->position ?? ($user->position ?? 'Pejabat Berwenang'),
        ]);
    }

    /**
     * Preview PDF asli A4 secara langsung di tab baru tanpa menyimpan ke DB.
     */
    public function preview(Request $request, OfficialLetterPdfService $pdfService)
    {
        $payload = $this->extractLetterPayload($request);
        $binary = $pdfService->renderPdfBinary($payload);

        return response($binary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="preview-surat-yota.pdf"',
        ]);
    }

    /**
     * Generate PDF surat resmi YOTA (otomatis terkompresi), simpan ke Document (terisolasi per user),
     * lalu arahkan ke Editor E-TTD atau langsung unduh.
     */
    public function store(Request $request, OfficialLetterPdfService $pdfService)
    {
        $request->validate([
            'letter_date'     => ['required', 'date'],
            'city'            => ['required', 'string', 'max:80'],
            'nomor_surat'     => ['required', 'string', 'max:120'],
            'lampiran'        => ['nullable', 'string', 'max:120'],
            'perihal'         => ['required', 'string', 'min:3', 'max:255'],
            'recipient'       => ['required', 'string', 'max:500'],
            'recipient_place' => ['nullable', 'string', 'max:120'],
            'salutation'      => ['nullable', 'string', 'max:150'],
            'body_html'       => ['required', 'string', 'min:10'],
            'doc_type'        => ['required', 'string', 'max:100'],
            'official_id'     => ['nullable', 'exists:officials,id'],
            'signer_name'     => ['required', 'string', 'max:150'],
            'signer_position' => ['required', 'string', 'max:150'],
        ]);

        $user = $request->user();
        $payload = $this->extractLetterPayload($request);
        $generated = $pdfService->generateAndStore($payload);

        // Pastikan ada official_id valid untuk relasi dokumen
        $officialId = $request->official_id;
        if (!$officialId) {
            $official = Official::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'name'     => $payload['signer_name'],
                    'position' => $payload['signer_position'],
                ]
            );
            $officialId = $official->id;
        }

        $compression = $generated['compression'];

        $doc = Document::create([
            'user_id'               => $user->id,
            'official_id'           => $officialId,
            'title'                 => $payload['perihal'],
            'letter_number'         => $payload['nomor_surat'],
            'recipient'             => mb_substr($payload['recipient'], 0, 255),
            'doc_type'              => $request->doc_type,
            'original_file_path'    => $generated['relative_path'],
            'checksum'              => $generated['checksum'],
            'verification_token'    => (string) Str::uuid(),
            'status'                => 'pending',
            'pos_x'                 => 25,
            'pos_y'                 => 185,
            'qr_size'               => 30,
            'total_pages'           => $compression['total_pages'],
            'original_size_bytes'   => $compression['original_size'],
            'compressed_size_bytes' => $compression['compressed_size'],
        ]);

        // Naikkan counter nomor surat otomatis untuk surat berikutnya
        $usedSeq = null;
        if (preg_match('/^(\d+)/', $payload['nomor_surat'], $m)) {
            $usedSeq = (int) $m[1];
        }
        AppSetting::advanceLetterNumber($usedSeq);

        if ($request->input('submit_mode') === 'download') {
            $safeName = Str::slug($payload['perihal']) . '.pdf';
            return response()->download($generated['full_path'], $safeName);
        }

        return redirect()->route('pdf.editor', $doc->id)
            ->with('success', "Surat resmi PDF berhasil dibuat ({$compression['total_pages']} halaman, terkompresi). Silakan tempatkan E-TTD & QR Abadi!");
    }

    /**
     * Export CSV Rekapan Surat Keluar (UTF-8 BOM, rapi langsung dibuka di Microsoft Excel).
     * Admin mengekspor semua surat; user biasa mengekspor surat di ruang kerjanya sendiri.
     */
    public function exportCsv(Request $request)
    {
        $user = $request->user();

        $query = Document::visibleTo($user)
            ->with(['creator', 'official', 'signatures.official'])
            ->orderByDesc('created_at');

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->input('to_date'));
        }
        if ($request->filled('status') && in_array($request->input('status'), ['pending', 'signed', 'ultra_secret'], true)) {
            $query->where('status', $request->input('status'));
        }

        $documents = $query->get();
        $fileName = 'rekapan-surat-keluar-yota-' . now()->format('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($documents) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel membaca karakter Indonesia dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No',
                'Tanggal Dibuat',
                'Nomor Surat',
                'Perihal / Judul Surat',
                'Jenis Dokumen',
                'Tujuan (Kepada Yth.)',
                'Pembuat Akun',
                'Penandatangan (TTD)',
                'Jumlah Halaman',
                'Status Keamanan',
                'Ukuran File (KB)',
                'Chain Root Hash (SHA-256)',
                'URL Verifikasi',
            ]);

            foreach ($documents as $idx => $doc) {
                $signers = $doc->signatures->isNotEmpty()
                    ? $doc->signatures->map(fn ($s) => ($s->official?->name ?? '-') . ($s->signer_label ? " ({$s->signer_label})" : ''))->implode('; ')
                    : ($doc->official?->name ?? '-');

                $sizeKb = $doc->compressed_size_bytes
                    ? number_format($doc->compressed_size_bytes / 1024, 1, '.', '')
                    : ($doc->original_size_bytes ? number_format($doc->original_size_bytes / 1024, 1, '.', '') : '-');

                fputcsv($handle, [
                    $idx + 1,
                    $doc->created_at?->format('Y-m-d H:i:s') ?? '-',
                    $doc->letter_number ?: '-',
                    $doc->title,
                    $doc->doc_type,
                    $doc->recipient ? preg_replace('/\s+/', ' ', $doc->recipient) : '-',
                    $doc->creator?->name ?? '-',
                    $signers,
                    $doc->total_pages ?? 1,
                    strtoupper((string) $doc->status),
                    $sizeKb,
                    $doc->chain_root_hash ? strtoupper($doc->chain_root_hash) : '-',
                    route('verify', $doc->verification_token),
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function extractLetterPayload(Request $request): array
    {
        $dateObj = $request->filled('letter_date')
            ? Carbon::parse($request->input('letter_date'))
            : now();

        return [
            'city'            => trim((string) $request->input('city', 'Bandung')),
            'formatted_date'  => LetterTemplateLibrary::formatIndonesianDate($dateObj),
            'nomor_surat'     => trim((string) $request->input('nomor_surat', '0001/YAC/B/ADM/' . LetterTemplateLibrary::toRomanMonth((int) $dateObj->format('n')) . '/' . $dateObj->format('Y'))),
            'lampiran'        => trim((string) $request->input('lampiran', '-')),
            'perihal'         => trim((string) $request->input('perihal', 'Surat Resmi')),
            'recipient'       => trim((string) $request->input('recipient', '')),
            'recipient_place' => trim((string) $request->input('recipient_place', 'Di tempat')),
            'salutation'      => trim((string) $request->input('salutation', 'Salam Inovasi dan Pengetahuan,')),
            'body_html'       => (string) $request->input('body_html', ''),
            'signer_name'     => trim((string) $request->input('signer_name', '')),
            'signer_position' => trim((string) $request->input('signer_position', '')),
        ];
    }
}
