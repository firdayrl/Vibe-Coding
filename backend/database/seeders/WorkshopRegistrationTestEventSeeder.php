<?php

namespace Database\Seeders;

use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WorkshopRegistrationTestEventSeeder extends Seeder
{
    public function run(): void
    {
        $timezone = config('app.timezone');

        if ($timezone !== 'Asia/Makassar') {
            throw new RuntimeException('Seeder event pengujian hanya dapat dijalankan dengan timezone Asia/Makassar.');
        }

        $name = 'Workshop Pengembangan Web – Uji Pendaftaran Mahasiswa';
        $expected = [
            'name' => $name,
            'description' => 'Workshop pengujian sistem pendaftaran mahasiswa CampusEvent.',
            'organizer' => 'BEM Kampus.',
            'location' => 'Gedung A – Ruang Workshop.',
            'starts_at' => '2026-12-16 09:00:00',
            'ends_at' => '2026-12-16 12:00:00',
            'quota' => 20,
            'status' => 'aktif',
        ];

        [$event, $created] = DB::transaction(function () use ($expected, $name, $timezone): array {
            $matches = Event::withTrashed()
                ->where('name', $name)
                ->lockForUpdate()
                ->get();

            if ($matches->count() > 1) {
                throw new RuntimeException('Ditemukan lebih dari satu event dengan nama pengujian tersebut; tidak ada data yang diubah.');
            }

            if ($matches->isNotEmpty()) {
                $event = $matches->first();

                if ($event->deleted_at !== null) {
                    throw new RuntimeException('Event dengan nama pengujian tersebut sudah dihapus; tidak dibuat duplikat.');
                }

                foreach ($expected as $attribute => $value) {
                    $actual = $attribute === 'starts_at' || $attribute === 'ends_at'
                        ? $event->getRawOriginal($attribute)
                        : $event->getAttribute($attribute);

                    if ($actual != $value) {
                        throw new RuntimeException('Event dengan nama pengujian tersebut sudah ada dengan data berbeda; tidak ada data yang diubah.');
                    }
                }

                return [$event, false];
            }

            $startsAt = CarbonImmutable::parse($expected['starts_at'], $timezone);
            $endsAt = CarbonImmutable::parse($expected['ends_at'], $timezone);

            if ($startsAt->lessThanOrEqualTo(now($timezone))) {
                throw new RuntimeException('Tanggal event pengujian sudah dimulai atau terlewati; event tidak dibuat.');
            }

            $event = new Event();
            $event->name = $expected['name'];
            $event->description = $expected['description'];
            $event->organizer = $expected['organizer'];
            $event->location = $expected['location'];
            $event->starts_at = $startsAt;
            $event->ends_at = $endsAt;
            $event->quota = $expected['quota'];
            $event->remaining_quota = $expected['quota'];
            $event->status = $expected['status'];
            $event->cancelled_at = null;
            $event->cancelled_by = null;
            $event->save();

            return [$event, true];
        }, 3);

        $message = $created
            ? 'Event pengujian berhasil dibuat.'
            : 'Event pengujian sudah tersedia; tidak ada perubahan.';

        $this->command->info("{$message} ID: {$event->id}; jadwal: 16 Desember 2026 09.00–12.00 WITA; sisa kuota: {$event->remaining_quota}/{$event->quota}.");
    }
}
