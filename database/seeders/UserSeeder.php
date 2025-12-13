<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin LANCAR',
            'email' => 'admin@unila.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Dr. Ahmad Fauzi',
            'email' => 'ahmad.fauzi@unila.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'dosen',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Zaka Kurnia Rahman',
            'email' => '2011521001@students.unila.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'mahasiswa',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Abid Maisen',
            'email' => '2011521002@students.unila.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'mahasiswa',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Habib Pandya',
            'email' => '2011521003@students.unila.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'mahasiswa',
            'email_verified_at' => now(),
        ]);

        $this->command->info('Users created!');
    }
}