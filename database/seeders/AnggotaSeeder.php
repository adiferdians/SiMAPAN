<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\Hash;
use App\Models\Anggota;
use Illuminate\Database\Seeder;

class AnggotaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // User default (Admin)
        Anggota::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'nama'     => 'Administrator',
                'password' => Hash::make('admin123'),
            ]
        );

        Anggota::factory()->count(20)->create();
    }
}
