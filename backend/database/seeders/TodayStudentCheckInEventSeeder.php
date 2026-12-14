<?php

namespace Database\Seeders;

use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TodayStudentCheckInEventSeeder extends Seeder
{
    public function run(): void
    {
        $timezone = config('app.timezone');

        if ($timezone !== 'Asia/Makassar') {
            throw new RuntimeException('Seeder event hari ini hanya dapat dijalankan dengan timezone Asia/Makassar.');
        }

        $name = 'Workshop Uji Pendaftaran dan Check-in Mahasiswa – 14 Desember 2026';
        $expected = [
            'name' => $name,
            'description' => 'Event pengujian pendaftaran mahasiswa dan check-in token CampusEvent pada 14 Desember 2026.',
            'organizer' => 'BEM Kampus',
            'location' => 'Auditorium Kampus',
            'starts_at' => '2026-12-14 09:00:00',
            'ends_at' => '2026-12-14 13:00:00',
            'quota' => 20,
            'status' => 'aktif',
        ];

        [$event, $created] = DB::transaction(function () use ($expected, $name, $timezone): array {
            $matches = Event::withTrashed()
                ->where('name', $name)
                ->lockForUpdate()
                ->get();

            if ($matches->count() > 1) {
                throw new RuntimeException('Ditemukan beberapa event hari ini dengan nama tersebut; tidak ada data yang diubah.');
            }

            if ($matches->isNotEmpty()) {
                $event = $matches->first();

                if ($event->deleted_at !== null) {
                    throw new RuntimeException('Event pengujian dengan nama tersebut sudah dihapus; tidak dibuat duplikat.');
                }

                foreach ($expected as $attribute => $value) {
                    $actual = in_array($attribute, ['starts_at', 'ends_at'], true)
                        ? $event->getRawOriginal($attribute)
                        : $event->getAttribute($attribute);

                    if ($actual !== $value) {
                        throw new RuntimeException('Event dengan nama tersebut sudah ada dengan data berbeda; tidak ada data yang diubah.');
                    }
                }

                return [$event, false];
            }

            $startsAt = CarbonImmutable::parse($expected['starts_at'], $timezone);
            $endsAt = CarbonImmutable::parse($expected['ends_at'], $timezone);

            if ($startsAt->lessThanOrEqualTo(now($timezone))) {
                throw new RuntimeException('Waktu mulai event hari ini sudah terlewati; event tidak dibuat.');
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
            ? 'Event pengujian hari ini berhasil dibuat.'
            : 'Event pengujian hari ini sudah tersedia; tidak ada perubahan.';

        $this->command->info("{$message} ID: {$event->id}; jadwal: 14 Desember 2026 09.00–13.00 WITA; sisa kuota: {$event->remaining_quota}/{$event->quota}.");
    }
}
