<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Dosen;

class DosenSeeder extends Seeder
{
    public function run(): void
    {
        // Get the dosen user
        $dosenUser = User::where('email', 'ahmad.fauzi@unila.ac.id')->first();

        if ($dosenUser && !$dosenUser->dosen) {
            Dosen::create([
                'user_id' => $dosenUser->id,
                'nidn' => '1234567890',
                'nama' => 'Dr. Ahmad Fauzi',
                'prodi' => 'Teknik Informatika',
                'no_hp' => '081234567890',
                'email' => 'ahmad.fauzi@unila.ac.id',
            ]);

            $this->command->info('Dosen profile created for ahmad.fauzi@unila.ac.id');
        }
    }
}

