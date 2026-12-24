<?php
use Livewire\Volt\Component;
use Livewire\WithFileUploads;
use App\Models\Document;
use Illuminate\Support\Str;

new class extends Component {
    use WithFileUploads;

    public $file, $title, $official_id;
    public $doc_type = 'Surat Keputusan';

    public function save() {
        // 1. Validasi Fleksibel
        $this->validate([
            // Kadang aplikasi scanner mengirim mime 'application/x-pdf', jadi kita pakai extension check saja
            'file' => 'required|file|mimetypes:application/pdf,application/x-pdf|max:20480', // Support up to 20MB
            'title' => 'required|min:3',
            'official_id' => 'required',
            'doc_type' => 'required',
        ]);

        try {
            // 2. Gunakan stream untuk hashing file besar agar tidak Memory Limit
            $tempPath = $this->file->getRealPath();
            $checksum = hash_file('sha256', $tempPath);

            // 3. Proteksi Duplikasi
            $existingDoc = Document::where('checksum', $checksum)->first();
            if ($existingDoc) {
                session()->flash('error', 'Dokumen ini sudah pernah diunggah dengan judul: ' . $existingDoc->title);
                return;
            }

            // 4. Simpan file & WAJIB kompresi agar ringan dan hemat penyimpanan
            $path = $this->file->store('documents/originals', 'public');
            $fullPath = storage_path('app/public/' . $path);

            $compressor = app(\App\Services\PdfCompressionService::class);
            $compression = $compressor->compress($fullPath);

            $doc = Document::create([
                'user_id'               => auth()->id(),
                'official_id'           => $this->official_id,
                'title'                 => $this->title,
                'doc_type'              => $this->doc_type,
                'original_file_path'    => $path,
                'checksum'              => $checksum,
                'verification_token'    => (string) Str::uuid(),
                'status'                => 'pending',
                'total_pages'           => $compression['total_pages'],
                'original_size_bytes'   => $compression['original_size'],
                'compressed_size_bytes' => $compression['compressed_size'],
            ]);

            return redirect()->route('pdf.editor', $doc->id);

        } catch (\Exception $e) {
            session()->flash('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }
}; ?>

<div class="max-w-2xl mx-auto">
    @if (session()->has('error'))
        <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-2xl flex items-center gap-3 animate-pulse">
            <svg class="w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
            <span class="text-red-800 text-xs font-bold">{{ session('error') }}</span>
        </div>
    @endif

    <div class="bg-white p-8 rounded-[2.5rem] shadow-sm border border-lime-100">
        <h2 class="text-2xl font-black text-gray-800 mb-1">Upload Dokumen</h2>
        <p class="text-gray-400 text-xs mb-8 italic">Mendukung format A4, F4, A3, Landscape & Portrait.</p>

        <form wire:submit="save" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 ml-2">Judul</label>
                    <input type="text" wire:model="title" class="w-full border-gray-100 bg-gray-50/50 rounded-2xl focus:ring-lime-500 py-3">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 ml-2">Penandatangan</label>
                    <select wire:model="official_id" class="w-full border-gray-100 bg-gray-50/50 rounded-2xl focus:ring-lime-500 py-3">
                        <option value="">Pilih Pejabat</option>
                        @foreach(App\Models\Official::all() as $of)
                            <option value="{{ $of->id }}">{{ $of->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 ml-2">Tipe Dokumen</label>
                <select wire:model="doc_type" class="w-full border-gray-100 bg-gray-50/50 rounded-2xl focus:ring-lime-500 py-3">
                    <option value="Surat Keputusan">Surat Keputusan (SK)</option>
                    <option value="Surat Perjanjian">Surat Perjanjian (MOU)</option>
                    <option value="Surat Tugas">Surat Tugas</option>
                    <option value="Lainnya">Dokumen Lainnya</option>
                </select>
            </div>

            <div class="relative group">
                <input type="file" wire:model="file" class="hidden" id="fileInput" accept=".pdf">
                <label for="fileInput"
                    class="flex flex-col items-center justify-center border-2 border-dashed border-lime-200 p-12 rounded-[2.5rem] bg-lime-50/10 cursor-pointer group-hover:bg-lime-50 transition-all">

                    <div class="w-14 h-14 bg-white shadow-sm border border-lime-100 text-lime-500 rounded-2xl flex items-center justify-center mb-4 group-hover:rotate-6 transition-transform">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    </div>

                    <p class="text-gray-600 font-black text-sm">
                        {{ $file ? $file->getClientOriginalName() : 'Pilih Dokumen PDF' }}
                    </p>
                    <p class="text-gray-400 text-[10px] mt-1 font-medium">Klik untuk mencari file di perangkat anda</p>
                </label>

                <div wire:loading wire:target="file" class="absolute inset-0 bg-white/90 rounded-[2.5rem] flex flex-col items-center justify-center">
                    <div class="w-8 h-8 border-4 border-lime-400 border-t-transparent rounded-full animate-spin mb-2"></div>
                    <span class="text-[10px] font-black text-lime-600 tracking-tighter uppercase">Sedang Memproses PDF...</span>
                </div>
            </div>

            <button type="submit"
                class="w-full bg-lime-400 hover:bg-lime-500 text-lime-950 font-black py-4 rounded-2xl shadow-xl shadow-lime-100 transition-all active:scale-95">
                BUKA PDF EDITOR ➔
            </button>
        </form>
    </div>
</div>
