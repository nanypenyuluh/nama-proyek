<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SpeciesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('species')->insert([
            [
                'local_name' => 'Anoa Dataran Rendah',
                'scientific_name' => 'Bubalus depressicornis',
                'kingdom' => 'fauna',
                'family' => 'Bovidae',
                'taxonomy' => json_encode(['class' => 'Mammalia', 'order' => 'Artiodactyla']),
                'morphological_traits' => json_encode(['color' => 'Dark brown to black', 'horns' => 'Short, straight']),
                'protection_status_p106' => 'protected',
                'iucn_status' => 'EN',
                'cites_appendix' => 'appendix_i',
                'habitat_description' => 'Hutan primer dan sekunder dataran rendah',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'local_name' => 'Eboni / Kayu Hitam',
                'scientific_name' => 'Diospyros celebica',
                'kingdom' => 'flora',
                'family' => 'Ebenaceae',
                'taxonomy' => json_encode(['class' => 'Magnoliopsida', 'order' => 'Ericales']),
                'morphological_traits' => json_encode(['trunk' => 'Black heartwood with brown streaks', 'leaves' => 'Simple, alternate']),
                'protection_status_p106' => 'unprotected',
                'iucn_status' => 'VU',
                'cites_appendix' => 'non_appendix',
                'habitat_description' => 'Hutan hujan tropis pada tanah berkapur',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);
    }
}
