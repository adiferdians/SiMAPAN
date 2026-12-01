<?php

namespace Database\Factories;

use App\Models\Anggota;
use App\Models\RuangRapat;
use App\Models\UnitKerja;


use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Risalah>
 */
class RisalahFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_kerja' => UnitKerja::inRandomOrder()->value('nama'),
            'tgl' => $this->faker->dateTimeBetween('2024-01-01', 'now')->format('Y-m-d'),
            'jam' => $this->faker->time('H:i'),
            'tempat' => RuangRapat::inRandomOrder()->value('nama'),
            'perekam_1' => Anggota::inRandomOrder()->value('nama'),
            'perekam_2' => Anggota::inRandomOrder()->value('nama'),
            'transkrip' => Anggota::inRandomOrder()->value('nama'),
            'editor' => Anggota::inRandomOrder()->value('nama'),
            'rapat' => $this->faker->randomElement([
                'Rapat Gabungan',
                'Pleno',
                'Rapat Pimpinan',
                'RDP',
                'Sidang Bersama',
                'Sidang Paripurna',
                'Rakor'
            ]),
            'agenda' => $this->faker->paragraph,
            'masa_sidang' => '-',
            'status' => $this->faker->randomElement(['Perekaman', 'Transkripsi', 'Risalah Sementara', 'Risalah Validasi', 'Belum Terlaksana']),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
