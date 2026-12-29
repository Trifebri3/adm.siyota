<?php
use Livewire\Volt\Component;
use App\Models\Document;
use App\Models\User;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public string $creatorFilter = '';

    public function delete($id) {
        $doc = Document::findOrFail($id);
        if (!$doc->isOwnedByOrAdmin(auth()->user())) {
            abort(403, 'Akses ditolak: Anda tidak dapat menghapus dokumen milik pengguna lain.');
        }
        $doc->delete();
        session()->flash('message', 'Dokumen berhasil dihapus dari arsip.');
    }

    public function goToStepTwo($id) {
        return redirect()->route('documents.double-check', $id);
    }
}; ?>

<div class="archive-container py-8 px-4 sm:px-6 lg:px-8">
    <style>
        .archive-container {
            font-family: 'Inter', sans-serif;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05);
        }
        .btn-primary {
            background: #000;
            color: #fff;
            transition: all 0.3s ease;
            letter-spacing: -0.02em;
        }
        .btn-primary:hover {
            background: #1aed0e; /* Lime Green sesuai tema Yota */
            color: #000;
            box-shadow: 0 10px 15px -3px rgba(26, 237, 14, 0.3);
        }
        .status-badge {
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            font-size: 0.65rem;
        }
        .ultra-secret-badge {
            background: #000;
            color: #1aed0e;
            border: 1px solid #1aed0e;
            animation: pulse-border 2s infinite;
        }
        @keyframes pulse-border {
            0% { border-color: rgba(26, 237, 14, 0.3); }
            50% { border-color: rgba(26, 237, 14, 1); }
            100% { border-color: rgba(26, 237, 14, 0.3); }
        }
        table thead th {
            border-bottom: 1px solid #f1f5f9;
        }
    </style>

    <div class="max-w-7xl mx-auto">
        @if(session('success') || session('message'))
            <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('success') ?? session('message') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-bold flex items-center gap-2">
                <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-10 gap-4">
            <div>
                <span class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-600">INVENTARIS PERSURATAN RESMI</span>
                <h1 class="text-3xl sm:text-4xl font-black text-slate-900 tracking-tight mt-0.5">Arsip Dokumen &amp; Surat Keluar</h1>
                <p class="text-slate-500 mt-1 text-xs sm:text-sm font-medium">Daftar seluruh surat yang tersimpan, terenkripsi, dan terverifikasi secara kriptografi.</p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('letters.export-csv') }}" class="inline-flex items-center gap-2 px-5 py-3.5 rounded-2xl text-xs font-black uppercase tracking-wider shadow-sm bg-emerald-600 hover:bg-emerald-500 text-white transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Export CSV</span>
                </a>
                <a href="{{ route('letters.create') }}" class="inline-flex items-center gap-2 px-5 py-3.5 rounded-2xl text-xs font-black uppercase tracking-wider shadow-lg bg-lime-400 hover:bg-lime-300 text-slate-950 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Buat Surat</span>
                </a>
                <a href="{{ route('documents.create') }}" class="inline-flex items-center gap-2 btn-primary px-6 py-3.5 rounded-2xl text-xs font-bold uppercase tracking-wider shadow-xl">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Upload PDF</span>
                </a>
            </div>
        </div>

        @php
            $currentUser = auth()->user();
            $hasAttachmentsTable = \Illuminate\Support\Facades\Schema::hasTable('document_attachments');
            $allVisibleDocs = App\Models\Document::visibleTo($currentUser)->get();

            $filteredQuery = App\Models\Document::visibleTo($currentUser)
                ->with(['official', 'creator', 'collaborators', 'signatures.official']);

            if ($hasAttachmentsTable) {
                $filteredQuery->withCount('attachments');
            }

            if ($this->search !== '') {
                $q = trim($this->search);
                $filteredQuery->where(function ($sub) use ($q) {
                    $sub->where('title', 'like', "%{$q}%")
                        ->orWhere('letter_number', 'like', "%{$q}%")
                        ->orWhere('doc_type', 'like', "%{$q}%");
                });
            }

            if ($this->statusFilter !== '') {
                $filteredQuery->where('status', $this->statusFilter);
            }

            if ($currentUser->isAdmin() && $this->creatorFilter !== '') {
                $filteredQuery->where('user_id', (int) $this->creatorFilter);
            }

            $visibleDocs = $filteredQuery->latest()->get();
            $allCreators = $currentUser->isAdmin() ? User::orderBy('name')->get(['id', 'name', 'position']) : collect();
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="glass-card p-7 rounded-3xl">
                <span class="text-slate-400 text-[10px] uppercase tracking-[0.2em] font-black">
                    {{ $currentUser->isAdmin() ? 'Total Arsip Seluruh Pengguna' : 'Dokumen Ruang Kerja Anda' }}
                </span>
                <p class="text-4xl font-black text-slate-900 mt-2 tracking-tighter">{{ $allVisibleDocs->count() }}</p>
            </div>
            <div class="glass-card p-7 rounded-3xl border-l-4 border-l-emerald-500">
                <span class="text-emerald-600 text-[10px] uppercase tracking-[0.2em] font-black">Terproteksi Tingkat Ultra Secret</span>
                <p class="text-4xl font-black text-slate-900 mt-2 tracking-tighter">{{ $allVisibleDocs->where('status', 'ultra_secret')->count() }}</p>
            </div>
            <div class="glass-card p-7 rounded-3xl border-l-4 border-l-amber-400">
                <span class="text-amber-600 text-[10px] uppercase tracking-[0.2em] font-black">Menunggu Pengesahan</span>
                <p class="text-4xl font-black text-slate-900 mt-2 tracking-tighter">{{ $allVisibleDocs->where('status', 'pending')->count() }}</p>
            </div>
        </div>

        {{-- Bar Pencarian & Filter (Admin dapat memfilter berdasarkan Pembuat / Semua Pengguna) --}}
        <div class="mb-6 bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="{{ $currentUser->isAdmin() ? 'md:col-span-5' : 'md:col-span-8' }}">
                <input type="text" wire:model.live.debounce.300ms="search"
                       placeholder="Cari judul, nomor surat, atau jenis dokumen..."
                       class="w-full rounded-xl border-slate-200 bg-slate-50 text-xs font-semibold focus:border-emerald-500 focus:ring-emerald-500">
            </div>
            <div class="{{ $currentUser->isAdmin() ? 'md:col-span-3' : 'md:col-span-4' }}">
                <select wire:model.live="statusFilter"
                        class="w-full rounded-xl border-slate-200 bg-slate-50 text-xs font-semibold focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua Status Pengamanan</option>
                    <option value="pending">Menunggu Pengesahan</option>
                    <option value="signed">Tersegel (Tahap 1)</option>
                    <option value="ultra_secret">Ultra Secret (Tahap 2)</option>
                </select>
            </div>
            @if($currentUser->isAdmin())
                <div class="md:col-span-4">
                    <select wire:model.live="creatorFilter"
                            class="w-full rounded-xl border-slate-200 bg-slate-50 text-xs font-semibold focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Pembuat Surat ({{ $allCreators->count() }} Pengguna)</option>
                        @foreach($allCreators as $cr)
                            <option value="{{ $cr->id }}">{{ $cr->name }}{{ $cr->position ? ' — ' . $cr->position : '' }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        <div class="glass-card rounded-3xl overflow-hidden border border-slate-200">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-slate-50/80">
                            <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Informasi Dokumen</th>
                            <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Pejabat Penandatangan</th>
                            <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Status Pengamanan</th>
                            <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($visibleDocs as $doc)
                        <tr class="group hover:bg-slate-50/80 transition-all duration-300">
                            <td class="px-8 py-7">
                                <div class="flex items-center">
                                    <div class="w-12 h-12 {{ $doc->status == 'ultra_secret' ? 'bg-black text-lime-400 border border-lime-400' : 'bg-slate-100 text-slate-400' }} rounded-2xl flex items-center justify-center mr-5 transition-transform group-hover:scale-110 duration-500">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-black text-slate-900 tracking-tight">{{ $doc->title }}</p>
                                        <p class="text-[10px] text-slate-400 font-bold tracking-wider uppercase mt-1">
                                            {{ $doc->doc_type }}
                                            @if($doc->letter_number)
                                                • <span class="font-mono text-slate-600">{{ $doc->letter_number }}</span>
                                            @endif
                                            @if($currentUser->isAdmin() && $doc->creator)
                                                • <span class="text-emerald-700">Pembuat: {{ $doc->creator->name }}{{ $doc->creator->position ? ' (' . $doc->creator->position . ')' : '' }}</span>
                                            @endif
                                            @if(!$doc->isOwnedByOrAdmin($currentUser))
                                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[9px] font-black">UNDANGAN TTD BERSAMA</span>
                                            @elseif($doc->collaborators->isNotEmpty())
                                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[9px] font-black">{{ $doc->collaborators->count() }} Kolaborator</span>
                                            @endif
                                            @if(($doc->attachments_count ?? 0) > 0)
                                                <a href="{{ route('attachments.index', ['document_id' => $doc->id]) }}"
                                                   class="ml-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 hover:bg-amber-200 text-[9px] font-black transition">
                                                    {{ $doc->attachments_count }} Lampiran
                                                </a>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-8 py-7">
                                <p class="text-sm font-bold text-slate-700">{{ $doc->official?->name ?? '-' }}</p>
                                <p class="text-[9px] text-slate-400 font-black uppercase tracking-tighter">{{ $doc->official?->position ?? 'Pejabat Berwenang' }}</p>
                            </td>
                            <td class="px-8 py-7">
                                @if($doc->status == 'ultra_secret')
                                    <span class="status-badge ultra-secret-badge px-4 py-2 rounded-full inline-flex items-center">
                                        <span class="w-1.5 h-1.5 bg-lime-400 rounded-full mr-2 animate-ping"></span>
                                        ULTRA SECRET (TAHAP 2)
                                    </span>
                                @elseif($doc->status == 'signed')
                                    <span class="status-badge px-4 py-2 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center">
                                        TERSEGEL (TAHAP 1)
                                    </span>
                                @else
                                    <span class="status-badge px-4 py-2 rounded-full bg-amber-50 text-amber-700 border border-amber-200 inline-flex items-center font-bold">
                                        MENUNGGU PENGESAHAN
                                    </span>
                                @endif
                            </td>
                            <td class="px-8 py-7 text-right">
                                <div class="flex items-center justify-end gap-2.5">
                                    <a href="{{ route('attachments.index', ['document_id' => $doc->id]) }}"
                                       title="Kelola / Tambah Lampiran PDF untuk surat ini"
                                       class="inline-flex items-center gap-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 px-3 py-2 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                        <span>Lampiran{{ ($doc->attachments_count ?? 0) > 0 ? ' (' . $doc->attachments_count . ')' : '' }}</span>
                                    </a>

                                    <a href="{{ route('pdf.editor', $doc->id) }}"
                                       class="inline-flex items-center gap-1.5 bg-slate-900 hover:bg-lime-400 text-white hover:text-black px-3.5 py-2 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                        <span>{{ $doc->isOwnedByOrAdmin($currentUser) ? 'Kelola TTD' : 'Bubuhkan TTD' }}</span>
                                    </a>

                                    @if($doc->status == 'signed' && $doc->isOwnedByOrAdmin($currentUser))
                                        <a href="{{ route('documents.double-check', $doc->id) }}"
                                           class="bg-lime-400 hover:bg-black text-black hover:text-lime-400 px-3.5 py-2 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all">
                                            Aktifkan Tahap 2
                                        </a>
                                    @endif

                                    @if($doc->signed_file_path)
                                        <a href="{{ Storage::url($doc->signed_file_path) }}" download="{{ $doc->download_file_name }}" target="_blank" title="Unduh {{ $doc->download_file_name }}" class="w-10 h-10 flex items-center justify-center bg-slate-50 text-slate-500 hover:text-black hover:bg-white border border-slate-200 rounded-xl transition-all shadow-sm">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                        </a>
                                    @endif

                                    @if($doc->isOwnedByOrAdmin($currentUser))
                                        <button wire:click="delete({{ $doc->id }})" wire:confirm="Apakah Anda yakin ingin menghapus dokumen ini secara permanen dari arsip?" title="Hapus Dokumen" class="w-10 h-10 flex items-center justify-center bg-red-50 text-red-400 hover:text-red-600 hover:bg-red-100 rounded-xl transition-all shadow-sm">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-8 py-14 text-center">
                                    <p class="text-sm font-bold text-slate-500">Belum ada surat di arsip Anda.</p>
                                    <div class="mt-4 flex justify-center gap-3">
                                        <a href="{{ route('letters.create') }}" class="px-4 py-2.5 rounded-xl bg-lime-400 text-slate-950 text-xs font-black">Buat Surat Otomatis</a>
                                        <a href="{{ route('documents.create') }}" class="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold">Upload PDF</a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
