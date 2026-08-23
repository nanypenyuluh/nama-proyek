<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FieldFindingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('field_findings')->insert([
            [
                'species_id' => 1, // Anoa
                'collector_id' => 3, // Pengumpul Data 1
                'verifier_id' => null,
                'zone_block_id' => 1, // BIU-01
                'latitude' => -4.8321000,
                'longitude' => 120.0245000,
                'within_boundary' => true,
                'observed_at' => now()->subDays(2),
                'condition' => 'single',
                'individual_count' => 1,
                'observation_notes' => 'Ditemukan jejak dan kotoran baru',
                'status' => 'pending_verification',
                'verification_notes' => null,
                'verified_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'species_id' => 2, // Eboni
                'collector_id' => 4, // Pengumpul Data 2
                'verifier_id' => 2, // Verifikator
                'zone_block_id' => 2, // BPS-01
                'latitude' => -4.8450000,
                'longitude' => 120.0120000,
                'within_boundary' => true,
                'observed_at' => now()->subDays(5),
                'condition' => 'group',
                'individual_count' => 5,
                'observation_notes' => 'Ditemukan anakan eboni di sekitar pohon induk',
                'status' => 'verified',
                'verification_notes' => 'Data valid, koordinat sesuai',
                'verified_at' => now()->subDays(1),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);
    }
}
