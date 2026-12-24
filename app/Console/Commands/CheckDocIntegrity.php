<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckDocIntegrity extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-doc-integrity';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
public function handle()
{
    $docId = $this->ask('Masukkan ID Dokumen yang mau dicek:');
    $doc = \App\Models\Document::find($docId);

    $currentHash = hash_file('sha256', storage_path('app/public/' . $doc->signed_file_path));

    if ($currentHash === $doc->hash_final) {
        $this->info('✅ AMAN: Dokumen asli dan belum dimodifikasi.');
    } else {
        $this->error('❌ BAHAYA: Dokumen telah diubah atau rusak!');
    }
}
}
