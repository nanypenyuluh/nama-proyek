<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ZoneBlockSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('zone_blocks')->insert([
            [
                'name' => 'Blok Inti Utara',
                'code' => 'BIU-01',
                'description' => 'Zona inti bagian utara kawasan TWA Cani Sirenreng',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Blok Pemanfaatan Selatan',
                'code' => 'BPS-01',
                'description' => 'Zona pemanfaatan bagian selatan',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);
    }
}
