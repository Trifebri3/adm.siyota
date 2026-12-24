<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Official;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
public function run(): void
{
    \App\Models\User::factory()->create([
        'name' => 'Admin NGO',
        'email' => 'admin@ngo.org',
        'password' => bcrypt('password'),
        'role' => 'admin',
    ]);

    \App\Models\User::factory()->create([
        'name' => 'Direktur Eksekutif',
        'email' => 'direktur@ngo.org',
        'password' => bcrypt('password'),
        'role' => 'otoritas',
    ]);

    // Ambil user yang rolenya otoritas (dari step sebelumnya)
$direkturUser = User::where('email', 'direktur@ngo.org')->first();

Official::create([
    'user_id' => $direkturUser->id,
    'name' => 'Tri Febriansah',
    'position' => 'Executive Director',
    'signature_img' => 'signatures/sample-ttd.png',
    'stamp_img' => 'stamps/sample-stempel.png',
]);
}
}
