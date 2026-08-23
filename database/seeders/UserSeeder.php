<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'administrator',
            'employee_id' => '1234567890',
        ]);

        User::create([
            'name' => 'Verifikator',
            'email' => 'verifier@example.com',
            'password' => Hash::make('password'),
            'role' => 'verifier',
            'employee_id' => '0987654321',
        ]);

        User::create([
            'name' => 'Pengumpul Data 1',
            'email' => 'collector1@example.com',
            'password' => Hash::make('password'),
            'role' => 'collector',
            'employee_id' => '1111111111',
        ]);
        
        User::create([
            'name' => 'Pengumpul Data 2',
            'email' => 'collector2@example.com',
            'password' => Hash::make('password'),
            'role' => 'collector',
            'employee_id' => '2222222222',
        ]);
    }
}
