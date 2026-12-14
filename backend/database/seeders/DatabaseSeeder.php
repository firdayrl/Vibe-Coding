<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Event;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::query()->where('username', 'admincampus')->first();

        if (! $admin) {
            User::factory()->admin()->create([
                'name' => 'Administrator Kampus',
                'username' => 'admincampus',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
            ]);
        }

        Event::firstOrCreate(
            ['name' => 'Workshop Pengembangan Produk Digital'],
            [
                'description' => 'Workshop praktis untuk mengenal proses pengembangan produk digital dari ide hingga presentasi.',
                'organizer' => 'BEM Kampus',
                'location' => 'Gedung A - Aula Utama',
                'starts_at' => '2026-12-20 09:00:00',
                'ends_at' => '2026-12-20 12:00:00',
                'quota' => 50,
                'remaining_quota' => 50,
                'status' => 'aktif',
                'cancelled_at' => null,
                'cancelled_by' => null,
            ]
        );
    }
}
