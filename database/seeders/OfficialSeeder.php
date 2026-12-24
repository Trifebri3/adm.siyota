<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OfficialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
public function run(): void
{
    \App\Models\Official::create([
        'user_id' => 1, // ID user Anda (Admin)
        'name' => 'Tri Febriansah',
        'position' => 'Direktur Eksekutif',
        'signature_img' => 'signatures/ttd-tri.png', // Upload manual ke storage
        'stamp_img' => 'stamps/stempel-yota.png',    // Upload manual ke storage
    ]);
}
}
