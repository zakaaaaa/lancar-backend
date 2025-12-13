<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Mahasiswa;

class MahasiswaSeeder extends Seeder
{
    public function run(): void
    {
        $mahasiswaUsers = [
            [
                'email' => '2011521001@students.unila.ac.id',
                'nim' => '2011521001',
                'nama' => 'Zaka Kurnia Rahman',
                'prodi' => 'Teknik Informatika',
                'angkatan' => '2020',
                'no_hp' => '081234567891',
            ],
            [
                'email' => '2011521002@students.unila.ac.id',
                'nim' => '2011521002',
                'nama' => 'Abid Maisen',
                'prodi' => 'Teknik Informatika',
                'angkatan' => '2020',
                'no_hp' => '081234567892',
            ],
            [
                'email' => '2011521003@students.unila.ac.id',
                'nim' => '2011521003',
                'nama' => 'Habib Pandya',
                'prodi' => 'Teknik Informatika',
                'angkatan' => '2020',
                'no_hp' => '081234567893',
            ],
        ];

        foreach ($mahasiswaUsers as $data) {
            $user = User::where('email', $data['email'])->first();

            if ($user && !$user->mahasiswa) {
                Mahasiswa::create([
                    'user_id' => $user->id,
                    'nim' => $data['nim'],
                    'nama' => $data['nama'],
                    'prodi' => $data['prodi'],
                    'angkatan' => $data['angkatan'],
                    'no_hp' => $data['no_hp'],
                ]);

                $this->command->info("Mahasiswa profile created for {$data['email']}");
            }
        }
    }
}

