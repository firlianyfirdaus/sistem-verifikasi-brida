<?php

namespace Database\Seeders;

use App\Models\Opd;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Buat Role (Spatie)
        $roleAdmin       = Role::firstOrCreate(['name' => 'Admin']);
        $roleInovator    = Role::firstOrCreate(['name' => 'Inovator']);
        $roleVerifikator = Role::firstOrCreate(['name' => 'Verifikator']);

        // 2. Buat OPD contoh
        $opdBrida = Opd::firstOrCreate(
            ['nama_opd' => 'BRIDA Kota Makassar'],
            ['singkatan' => 'BRIDA', 'alamat' => 'Jl. Ahmad Yani, Makassar']
        );
        $opdDishub = Opd::firstOrCreate(
            ['nama_opd' => 'Dinas Perhubungan Kota Makassar'],
            ['singkatan' => 'DISHUB']
        );
        $opdDinas = Opd::firstOrCreate(
            ['nama_opd' => 'Dinas Kesehatan Kota Makassar'],
            ['singkatan' => 'DINKES']
        );

        // 3. Buat User & Assign Role
        $admin = User::factory()->create([
            'name'        => 'Admin BRIDA',
            'email'       => 'admin@example.com',
            'id_opd'      => $opdBrida->id,
            'status_aktif' => true,
        ]);
        $admin->assignRole($roleAdmin);

        $inovator = User::factory()->create([
            'name'        => 'Inovator OPD',
            'email'       => 'inovator@example.com',
            'id_opd'      => $opdDishub->id,
            'status_aktif' => true,
        ]);
        $inovator->assignRole($roleInovator);

        $verifikator = User::factory()->create([
            'name'        => 'Verifikator BRIDA',
            'email'       => 'verifikator@example.com',
            'id_opd'      => $opdBrida->id,
            'status_aktif' => true,
        ]);
        $verifikator->assignRole($roleVerifikator);

        // 4. Seed 20 Indikator IID 2026 & Parameter
        $this->call(IndikatorSeeder::class);
    }
}
