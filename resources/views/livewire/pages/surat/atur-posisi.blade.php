<?php
use Livewire\Volt\Component;
use App\Models\Document;
use App\Services\PdfSignatureService;
use setasign\Fpdi\Fpdi;

new class extends Component {
    public Document $document;
    public $posX = 150;
    public $posY = 200;
    public $qrSize = 45;
    public $docWidth = 210;
    public $docHeight = 297;

    public function mount(Document $document) {
        $this->document = $document;

        $path = storage_path('app/public/' . $document->original_file_path);
        if (file_exists($path)) {
            try {
                $pdf = new Fpdi();
                $pdf->setSourceFile($path);
                $size = $pdf->getTemplateSize($pdf->importPage(1));
                $this->docWidth = $size['width'];
                $this->docHeight = $size['height'];
            } catch (\Exception $e) {
                $this->docWidth = 210; $this->docHeight = 297;
            }
        }

        $this->posX = $document->pos_x ?? 20;
        $this->posY = $document->pos_y ?? 20;
        $this->qrSize = $document->qr_size ?? 45;
    }

    // Listener untuk menerima koordinat dari Javascript
    protected $listeners = ['updateCoordinates' => 'syncCoords'];

    public function syncCoords($x, $y) {
        $this->posX = round($x, 2);
        $this->posY = round($y, 2);
    }

    public function processFinal() {
        try {
            $service = app(PdfSignatureService::class);
            $this->document->update([
                'pos_x' => (float)$this->posX,
                'pos_y' => (float)$this->posY,
                'qr_size' => (float)$this->qrSize,
            ]);
            $service->signDocument($this->document);
            session()->flash('message', 'Sukses menyegel kriptografi.');
            return redirect()->route('admin.arsip');
        } catch (\Exception $e) {
            session()->flash('error', 'Error: ' . $e->getMessage());
        }
    }
}; ?>

<div id="yota-drag-lab" x-data="pdfDraggable()" x-init="initInteract()" style="position: relative; width: 100%; min-height: 100vh; background: #0b0f1a; color: white;">

    <script src="https://cdn.jsdelivr.net/npm/interactjs/dist/interact.min.js"></script>

    <style>
        .sheet-container {
            position: relative;
            width: {{ $docWidth }}mm;
            height: {{ $docHeight }}mm;
            background: white;
            margin: 40px auto;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }

        iframe { width: 100%; height: 100%; border: none; pointer-events: none; }

        .draggable-qr {
            position: absolute;
            width: {{ $qrSize }}mm;
            height: {{ $qrSize }}mm;
            border: 2px solid #bef264;
            background: rgba(190, 242, 100, 0.3);
            cursor: move;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            touch-action: none; /* Penting untuk mobile drag */
            box-sizing: border-box;
        }

        .draggable-qr::after {
            content: 'DRAG ME';
            font-size: 10px;
            font-weight: 900;
            color: #bef264;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }

        .sidebar-info {
            position: fixed; left: 20px; top: 20px; width: 250px;
            background: rgba(15, 23, 42, 0.9); padding: 20px;
            border-radius: 15px; border: 1px solid rgba(255,255,255,0.1);
        }
    </style>

    <div class="sidebar-info">
        <h4 style="color: #bef264; margin-top: 0;">DRAG & DROP</h4>
        <div style="font-family: monospace; font-size: 12px;">
            <div>X: <span x-text="x.toFixed(2)"></span>mm</div>
            <div>Y: <span x-text="y.toFixed(2)"></span>mm</div>
            <div style="margin-top: 10px;">
                <label>SIZE (mm)</label>
                <input type="range" min="20" max="80" wire:model.live="qrSize" style="width: 100%;">
            </div>
        </div>
    </div>

    <button wire:click="processFinal" style="position: fixed; bottom: 30px; right: 30px; background: #bef264; color: black; border: none; padding: 15px 30px; border-radius: 50px; font-weight: bold; cursor: pointer; z-index: 9999;">
        🔐 KONFIRMASI SEGEL
    </button>

    <div class="preview-stage">
        <div class="sheet-container" id="container-pdf">
            <div id="drag-item"
                 class="draggable-qr"
                 style="left: {{ $posX }}mm; top: {{ $posY }}mm;">
            </div>

            <iframe src="{{ asset('storage/' . $document->original_file_path) }}#toolbar=0&view=FitH"></iframe>
        </div>
    </div>

    <script>
        function pdfDraggable() {
            return {
                x: @entangle('posX'),
                y: @entangle('posY'),
                initInteract() {
                    const mmToPx = (mm) => {
                        const div = document.createElement('div');
                        div.style.width = '1mm';
                        document.body.appendChild(div);
                        const px = div.getBoundingClientRect().width;
                        document.body.removeChild(div);
                        return px;
                    };

                    const ratio = mmToPx(1); // Dapatkan rasio pixel per mm layar user

                    interact('#drag-item').draggable({
                        modifiers: [
                            interact.modifiers.restrictRect({
                                restriction: '#container-pdf',
                                endOnly: false
                            })
                        ],
                        listeners: {
                            move: (event) => {
                                // Update koordinat dalam MM
                                this.x += event.dx / ratio;
                                this.y += event.dy / ratio;

                                // Update posisi visual
                                event.target.style.left = `${this.x}mm`;
                                event.target.style.top = `${this.y}mm`;
                            },
                            end: (event) => {
                                // Kirim koordinat akhir ke Livewire
                                @this.call('syncCoords', this.x, this.y);
                            }
                        }
                    });
                }
            }
        }
    </script>
</div>
