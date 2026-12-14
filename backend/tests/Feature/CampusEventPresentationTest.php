<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventCommittee;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CampusEventPresentationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.timezone' => 'Asia/Makassar']);

        Schema::create('users', function ($table): void {
            $table->id();
            $table->string('nim', 20)->nullable()->unique();
            $table->string('username', 50)->nullable()->unique();
            $table->string('name', 100);
            $table->string('password');
            $table->string('role', 20);
            $table->timestamps();
        });

        Schema::create('events', function ($table): void {
            $table->id();
            $table->string('name', 150);
            $table->text('description');
            $table->string('organizer', 150);
            $table->string('location', 200);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('quota');
            $table->unsignedInteger('remaining_quota');
            $table->string('status', 20);
            $table->dateTime('cancelled_at')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('registrations', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('event_id');
            $table->unsignedBigInteger('user_id');
            $table->dateTime('registered_at');
            $table->timestamps();
            $table->unique(['event_id', 'user_id'], 'uq_registrations_event_user');
        });

        Schema::create('tickets', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('registration_id')->unique();
            $table->char('qr_token', 64)->unique();
            $table->string('status', 30);
            $table->dateTime('checked_in_at')->nullable();
            $table->unsignedBigInteger('checked_in_by')->nullable();
            $table->timestamps();
        });

        Schema::create('event_committees', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('event_id');
            $table->unsignedBigInteger('user_id');
            $table->dateTime('assigned_at');
            $table->timestamps();
            $table->unique(['event_id', 'user_id'], 'uq_committees_event_user');
        });
    }

    public function test_event_creation_preserves_the_selected_wita_schedule_in_storage_and_api(): void
    {
        $admin = $this->createUser('admin', 'admin-event-time-test');

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/events', [
                'name' => 'Event WITA',
                'description' => 'Pengujian waktu event',
                'organizer' => 'Panitia Kampus',
                'location' => 'Aula Kampus',
                'starts_at' => '2026-12-14T06:00',
                'ends_at' => '2026-12-14T08:00',
                'quota' => 10,
            ])
            ->assertCreated()
            ->assertJsonPath('data.starts_at', '2026-12-14T06:00:00+08:00')
            ->assertJsonPath('data.ends_at', '2026-12-14T08:00:00+08:00');

        $event = Event::findOrFail($response->json('data.id'));

        $this->assertSame('2026-12-14 06:00:00', $event->getRawOriginal('starts_at'));
        $this->assertSame('2026-12-14 08:00:00', $event->getRawOriginal('ends_at'));

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/events/{$event->id}")
            ->assertOk()
            ->assertJsonPath('data.starts_at', '2026-12-14T06:00:00+08:00');

        $this->getJson('/api/v1/events')
            ->assertOk()
            ->assertJsonPath('data.0.starts_at', '2026-12-14T06:00:00+08:00')
            ->assertJsonPath('data.0.registrations_count', 0);
    }

    public function test_event_update_preserves_wita_schedule_across_midnight(): void
    {
        $admin = $this->createUser('admin', 'admin-event-edit-time-test');
        $event = $this->createEvent();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/events/{$event->id}", [
                'starts_at' => '2026-12-31T15:30:00.000Z',
                'ends_at' => '2026-12-31T17:00:00.000Z',
            ])
            ->assertOk()
            ->assertJsonPath('data.starts_at', '2026-12-31T23:30:00+08:00')
            ->assertJsonPath('data.ends_at', '2027-01-01T01:00:00+08:00');

        $event->refresh();
        $this->assertSame('2026-12-31 23:30:00', $event->getRawOriginal('starts_at'));
        $this->assertSame('2027-01-01 01:00:00', $event->getRawOriginal('ends_at'));
    }

    public function test_only_admin_can_manage_events(): void
    {
        $admin = $this->createUser('admin', 'admin-event-edit-test');
        $panitia = $this->createUser('panitia', 'panitia-event-edit-test');
        $student = $this->createUser('mahasiswa', 'NIM-EVENT-EDIT-TEST');
        $event = $this->createEvent();
        $startsAt = now('Asia/Makassar')->addDays(3)->startOfMinute();
        $endsAt = $startsAt->copy()->addHours(3);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/events/{$event->id}", [
                'name' => 'Event Diperbarui',
                'description' => 'Deskripsi terbaru',
                'organizer' => 'Penyelenggara Baru',
                'location' => 'Gedung Baru',
                'starts_at' => $startsAt->format('Y-m-d\TH:i'),
                'ends_at' => $endsAt->format('Y-m-d\TH:i'),
                'quota' => 12,
            ])
            ->assertOk()
            ->assertJsonPath('data.id', $event->id)
            ->assertJsonPath('data.name', 'Event Diperbarui')
            ->assertJsonPath('data.location', 'Gedung Baru')
            ->assertJsonPath('data.quota', 12);

        $this->assertDatabaseCount('events', 1);
        $this->assertSame('Event Diperbarui', $event->fresh()->name);

        foreach ([$panitia, $student] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser, 'sanctum')
                ->patchJson("/api/v1/events/{$event->id}", ['name' => 'Tidak Diizinkan'])
                ->assertForbidden();

            $this->deleteJson("/api/v1/events/{$event->id}")
                ->assertForbidden();
        }
    }

    public function test_event_without_registrations_can_be_soft_deleted(): void
    {
        $admin = $this->createUser('admin', 'admin-event-delete-empty-test');
        $event = $this->createEvent();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/events/{$event->id}")
            ->assertOk();

        $this->assertNotNull($event->fresh()->deleted_at);
    }

    public function test_event_with_registrations_cannot_be_deleted_and_can_be_cancelled(): void
    {
        $admin = $this->createUser('admin', 'admin-event-cancel-test');
        $student = $this->createUser('mahasiswa', 'NIM-EVENT-CANCEL-TEST');
        $event = $this->createEvent();
        $checkedInAt = now()->subMinutes(10);
        $ticket = $this->createTicket($event, $student, 'sudah_check_in', $checkedInAt);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/events/{$event->id}")
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'EVENT_HAS_REGISTRATIONS');

        $this->assertNull($event->fresh()->deleted_at);
        $this->assertDatabaseHas('registrations', ['id' => $ticket->registration_id]);
        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => 'sudah_check_in',
            'checked_in_at' => $checkedInAt->format('Y-m-d H:i:s'),
        ]);

        $this->patchJson("/api/v1/events/{$event->id}", ['status' => 'dibatalkan'])
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan');

        $this->assertNotNull($event->fresh()->cancelled_at);
        $this->assertSame('sudah_check_in', $ticket->fresh()->status);
        $this->assertSame(
            $checkedInAt->format('Y-m-d H:i:s'),
            $ticket->fresh()->checked_in_at->format('Y-m-d H:i:s')
        );
        $this->assertDatabaseHas('registrations', ['id' => $ticket->registration_id]);
    }

    public function test_admin_can_edit_and_cancel_past_events_without_losing_registration_or_ticket_history(): void
    {
        $admin = $this->createUser('admin', 'admin-past-event-manage-test');
        $student = $this->createUser('mahasiswa', 'NIM-PAST-EVENT-MANAGE-TEST');
        $startsAt = now('Asia/Makassar')->subDays(2);
        $event = $this->createEvent('Event Lama', $startsAt);
        $checkedInAt = $startsAt->copy()->addHour();
        $ticket = $this->createTicket($event, $student, 'sudah_check_in', $checkedInAt);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/events/{$event->id}", [
                'name' => 'Event Lama Diperbarui',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Event Lama Diperbarui');

        $this->patchJson("/api/v1/events/{$event->id}", ['status' => 'dibatalkan'])
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan');

        $this->patchJson("/api/v1/events/{$event->id}", [
            'name' => 'Event Lama Dibatalkan',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Event Lama Dibatalkan')
            ->assertJsonPath('data.status', 'dibatalkan');

        $this->assertNotNull($event->fresh()->cancelled_at);
        $this->assertSame('admin', $event->fresh()->cancelledBy->role);
        $this->assertSame('sudah_check_in', $ticket->fresh()->status);
        $this->assertSame(
            $checkedInAt->format('Y-m-d H:i:s'),
            $ticket->fresh()->checked_in_at->format('Y-m-d H:i:s')
        );
        $this->assertDatabaseHas('registrations', ['id' => $ticket->registration_id]);
    }

    public function test_ticket_details_include_event_and_owner_and_hide_tickets_from_other_students(): void
    {
        $student = $this->createUser('mahasiswa', 'NIM-TICKET-OWNER');
        $otherStudent = $this->createUser('mahasiswa', 'NIM-TICKET-OTHER');
        $event = $this->createEvent();
        $ticket = $this->createTicket($event, $student);

        $this->actingAs($student, 'sanctum')
            ->getJson("/api/v1/me/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonPath('data.event.name', $event->name)
            ->assertJsonPath('data.event.location', $event->location)
            ->assertJsonPath('data.participant.nim', $student->nim)
            ->assertJsonPath('data.qr_token', $ticket->qr_token)
            ->assertJsonPath('data.status_tampilan', 'aktif');

        $this->actingAs($otherStudent, 'sanctum')
            ->getJson("/api/v1/me/tickets/{$ticket->id}")
            ->assertNotFound();
    }

    public function test_cancelled_and_soft_deleted_events_invalidate_ticket_display_and_preserve_check_in_history(): void
    {
        $student = $this->createUser('mahasiswa', 'NIM-INVALID-TICKET');
        $admin = $this->createUser('admin', 'admin-ticket-test');
        $cancelledEvent = $this->createEvent();
        $cancelledEvent->status = 'dibatalkan';
        $cancelledEvent->cancelled_at = now();
        $cancelledEvent->cancelled_by = $admin->id;
        $cancelledEvent->save();
        $cancelledTicket = $this->createTicket($cancelledEvent, $student, 'sudah_check_in', now()->subMinutes(5));

        $deletedEvent = $this->createEvent('Event Dihapus');
        $deletedTicket = $this->createTicket($deletedEvent, $student, 'sudah_check_in', now()->subMinutes(2));
        $deletedEvent->delete();

        $this->actingAs($student, 'sanctum')
            ->getJson("/api/v1/me/tickets/{$cancelledTicket->id}")
            ->assertOk()
            ->assertJsonPath('data.status_tampilan', 'tidak_berlaku')
            ->assertJsonPath('data.qr_token', null)
            ->assertJsonPath('data.checked_in_at', $cancelledTicket->checked_in_at->toIso8601String());

        $this->getJson("/api/v1/me/tickets/{$deletedTicket->id}")
            ->assertOk()
            ->assertJsonPath('data.status_tampilan', 'tidak_berlaku')
            ->assertJsonPath('data.qr_token', null)
            ->assertJsonPath('data.event.name', 'Event Dihapus');

        $history = $this->getJson('/api/v1/me/registrations')->assertOk();
        $history->assertJsonFragment([
            'ticket_id' => $deletedTicket->id,
            'status_tampilan' => 'tidak_berlaku',
        ]);
        $history->assertJsonFragment([
            'ticket_id' => $cancelledTicket->id,
            'status_tampilan' => 'tidak_berlaku',
        ]);

        $this->assertSame('sudah_check_in', $cancelledTicket->fresh()->status);
        $this->assertSame('sudah_check_in', $deletedTicket->fresh()->status);
    }

    public function test_duplicate_registration_is_rejected_without_changing_quota_or_ticket_count(): void
    {
        $student = $this->createUser('mahasiswa', 'NIM-DUPLICATE-TEST');
        $event = $this->createEvent();
        $existingTicket = $this->createTicket($event, $student);

        $this->actingAs($student, 'sanctum')
            ->postJson("/api/v1/events/{$event->id}/registrations")
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'ALREADY_REGISTERED');

        $this->assertSame(1, Registration::where('event_id', $event->id)->count());
        $this->assertSame(1, Ticket::where('registration_id', $existingTicket->registration_id)->count());
        $this->assertSame(5, $event->fresh()->remaining_quota);
    }

    public function test_successful_registration_decreases_quota_and_returns_a_unique_qr_ticket(): void
    {
        $student = $this->createUser('mahasiswa', 'NIM-SUCCESSFUL-REGISTRATION');
        $event = $this->createEvent();

        $response = $this->actingAs($student, 'sanctum')
            ->postJson("/api/v1/events/{$event->id}/registrations")
            ->assertCreated()
            ->assertJsonPath('data.remaining_quota', 4);

        $qrToken = $response->json('data.ticket.qr_token');
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $qrToken);
        $this->assertSame(1, Registration::where('event_id', $event->id)->count());
        $this->assertSame(1, Ticket::where('qr_token', $qrToken)->count());
        $this->assertSame(4, $event->fresh()->remaining_quota);
    }

    public function test_event_detail_reports_status_and_available_quota(): void
    {
        $admin = $this->createUser('admin', 'admin-event-detail-test');
        $activeEvent = $this->createEvent();
        $fullEvent = $this->createEvent('Event Penuh');
        $fullEvent->remaining_quota = 0;
        $fullEvent->save();
        $cancelledEvent = $this->createEvent('Event Dibatalkan');
        $cancelledEvent->status = 'dibatalkan';
        $cancelledEvent->cancelled_at = now();
        $cancelledEvent->cancelled_by = $admin->id;
        $cancelledEvent->save();

        $this->getJson("/api/v1/events/{$activeEvent->id}")
            ->assertOk()
            ->assertJsonPath('data.description', $activeEvent->description)
            ->assertJsonPath('data.organizer', $activeEvent->organizer)
            ->assertJsonPath('data.location', $activeEvent->location)
            ->assertJsonPath('data.status', 'aktif')
            ->assertJsonPath('data.remaining_quota', 5)
            ->assertJsonPath('data.label_katalog', 'Aktif');

        $this->getJson("/api/v1/events/{$fullEvent->id}")
            ->assertOk()
            ->assertJsonPath('data.remaining_quota', 0)
            ->assertJsonPath('data.label_katalog', 'Kuota Penuh');

        $this->getJson("/api/v1/events/{$cancelledEvent->id}")
            ->assertOk()
            ->assertJsonPath('data.label_katalog', 'Dibatalkan');
    }

    public function test_full_or_started_events_reject_registration(): void
    {
        $student = $this->createUser('mahasiswa', 'NIM-CLOSED-EVENT');
        $fullEvent = $this->createEvent('Event Penuh');
        $fullEvent->remaining_quota = 0;
        $fullEvent->save();
        $startedEvent = $this->createEvent('Event Sudah Dimulai', now()->subMinutes(10));

        $this->actingAs($student, 'sanctum')
            ->postJson("/api/v1/events/{$fullEvent->id}/registrations")
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'QUOTA_EXHAUSTED');

        $this->postJson("/api/v1/events/{$startedEvent->id}/registrations")
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'EVENT_NOT_ACTIVE');

        $this->assertSame(0, Registration::whereIn('event_id', [$fullEvent->id, $startedEvent->id])->count());
        $this->assertSame(0, Ticket::count());
    }

    public function test_cancelled_event_rejects_registration_and_check_in_without_mutating_ticket(): void
    {
        $student = $this->createUser('mahasiswa', 'NIM-CANCELLED-TEST');
        $admin = $this->createUser('admin', 'admin-cancelled-test');
        $event = $this->createEvent();
        $event->status = 'dibatalkan';
        $event->cancelled_at = now();
        $event->cancelled_by = $admin->id;
        $event->save();
        $ticket = $this->createTicket($event, $student);

        $this->actingAs($student, 'sanctum')
            ->postJson("/api/v1/events/{$event->id}/registrations")
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'EVENT_NOT_ACTIVE');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/events/{$event->id}/check-ins", ['qr_token' => $ticket->qr_token])
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'TICKET_INVALIDATED');

        $deletedEvent = $this->createEvent('Event Dihapus untuk Check-in');
        $deletedTicket = $this->createTicket($deletedEvent, $student);
        $deletedEvent->delete();
        $this->postJson("/api/v1/events/{$deletedEvent->id}/check-ins", ['qr_token' => $deletedTicket->qr_token])
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'TICKET_INVALIDATED');

        $this->assertSame(1, Registration::where('event_id', $event->id)->count());
        $this->assertSame(5, $event->fresh()->remaining_quota);
        $this->assertSame('aktif', $ticket->fresh()->status);
        $this->assertNull($ticket->fresh()->checked_in_at);
        $this->assertSame('aktif', $deletedTicket->fresh()->status);
    }

    public function test_admins_can_view_participants_and_committees_are_limited_to_assigned_events(): void
    {
        $admin = $this->createUser('admin', 'admin-participant-view');
        $assigned = $this->createUser('panitia', 'panitia-assigned');
        $unassigned = $this->createUser('panitia', 'panitia-unassigned');
        $student = $this->createUser('mahasiswa', 'NIM-PARTICIPANT-TEST');
        $event = $this->createEvent('Event Panitia', now()->subMinutes(30));
        $ticket = $this->createTicket($event, $student);
        $registration = $ticket->registration;

        $committee = new EventCommittee();
        $committee->event_id = $event->id;
        $committee->user_id = $assigned->id;
        $committee->assigned_at = now();
        $committee->save();

        $this->actingAs($assigned, 'sanctum')
            ->getJson("/api/v1/events/{$event->id}/participants")
            ->assertOk()
            ->assertJsonPath('data.0.name', $student->name)
            ->assertJsonPath('data.0.nim', $student->nim)
            ->assertJsonPath('data.0.event_name', $event->name)
            ->assertJsonPath('data.0.registered_at', $registration->registered_at->toIso8601String())
            ->assertJsonPath('data.0.registration_status', 'terdaftar')
            ->assertJsonPath('data.0.ticket_status', 'aktif')
            ->assertJsonPath('data.0.check_in_status', 'belum_check_in')
            ->assertJsonPath('data.0.checked_in_at', null);

        $this->actingAs($unassigned, 'sanctum')
            ->getJson("/api/v1/events/{$event->id}/participants")
            ->assertForbidden()
            ->assertJsonPath('error_code', 'NOT_ASSIGNED');

        $this->actingAs($student, 'sanctum')
            ->getJson("/api/v1/events/{$event->id}/participants")
            ->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN');

        $this->actingAs($unassigned, 'sanctum')
            ->postJson("/api/v1/events/{$event->id}/check-ins", ['qr_token' => $ticket->qr_token])
            ->assertForbidden()
            ->assertJsonPath('error_code', 'NOT_ASSIGNED');
        $this->assertSame('aktif', $ticket->fresh()->status);

        $this->actingAs($assigned, 'sanctum')
            ->postJson("/api/v1/events/{$event->id}/check-ins", ['qr_token' => $ticket->qr_token])
            ->assertOk()
            ->assertJsonPath('data.status', 'sudah_check_in');

        $this->actingAs($assigned, 'sanctum')
            ->getJson("/api/v1/events/{$event->id}/participants")
            ->assertOk()
            ->assertJsonPath('data.0.check_in_status', 'sudah_check_in')
            ->assertJsonPath('data.0.checked_in_at', $ticket->fresh()->checked_in_at->toIso8601String());

        $unassignedEvent = $this->createEvent('Event Tanpa Penugasan');
        $otherStudent = $this->createUser('mahasiswa', 'NIM-ADMIN-GLOBAL');
        $this->createTicket($unassignedEvent, $otherStudent);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/events/{$unassignedEvent->id}/participants")
            ->assertOk()
            ->assertJsonPath('data.0.name', $otherStudent->name)
            ->assertJsonPath('data.0.nim', $otherStudent->nim)
            ->assertJsonPath('data.0.event_name', $unassignedEvent->name);
    }

    public function test_check_in_is_one_time_and_records_the_actor(): void
    {
        $admin = $this->createUser('admin', 'admin-check-in-test');
        $student = $this->createUser('mahasiswa', 'NIM-CHECK-IN-TEST');
        $event = $this->createEvent('Event Check-in', now()->subMinutes(30));
        $ticket = $this->createTicket($event, $student);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/events/{$event->id}/check-ins", ['qr_token' => $ticket->qr_token])
            ->assertOk()
            ->assertJsonPath('data.status', 'sudah_check_in')
            ->assertJsonPath('data.participant.nim', $student->nim);

        $checkedInTicket = $ticket->fresh();
        $this->assertSame($admin->id, $checkedInTicket->checked_in_by);
        $this->assertNotNull($checkedInTicket->checked_in_at);

        $this->postJson("/api/v1/events/{$event->id}/check-ins", ['qr_token' => $ticket->qr_token])
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'TICKET_ALREADY_USED');
    }

    public function test_assigned_panitia_can_validate_then_confirm_a_token_once(): void
    {
        $panitia = $this->createUser('panitia', 'panitia-token-validation-test');
        $student = $this->createUser('mahasiswa', 'NIM-TOKEN-VALIDATION-TEST');
        $event = $this->createEvent('Event Check-in Hari Ini', now('Asia/Makassar')->subMinutes(30));
        $ticket = $this->createTicket($event, $student);

        $committee = new EventCommittee();
        $committee->event_id = $event->id;
        $committee->user_id = $panitia->id;
        $committee->assigned_at = now('Asia/Makassar');
        $committee->save();

        $this->actingAs($panitia, 'sanctum')
            ->postJson("/api/v1/events/{$event->id}/check-ins/validate", [
                'qr_token' => $ticket->qr_token,
            ])
            ->assertOk()
            ->assertJsonPath('data.ticket_status', 'aktif')
            ->assertJsonPath('data.registration_status', 'terdaftar')
            ->assertJsonPath('data.event.name', $event->name)
            ->assertJsonPath('data.participant.name', $student->name)
            ->assertJsonPath('data.participant.nim', $student->nim);

        $this->assertSame('aktif', $ticket->fresh()->status);
        $this->assertNull($ticket->fresh()->checked_in_at);

        $this->postJson("/api/v1/events/{$event->id}/check-ins", [
            'qr_token' => $ticket->qr_token,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'sudah_check_in')
            ->assertJsonPath('data.participant.name', $student->name);

        $checkedInTicket = $ticket->fresh();
        $this->assertSame($panitia->id, $checkedInTicket->checked_in_by);
        $this->assertNotNull($checkedInTicket->checked_in_at);

        $this->postJson("/api/v1/events/{$event->id}/check-ins/validate", [
            'qr_token' => $ticket->qr_token,
        ])
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'TICKET_ALREADY_USED');
    }

    public function test_token_validation_rejects_unknown_tokens_wrong_events_and_unassigned_committee(): void
    {
        $admin = $this->createUser('admin', 'admin-token-validation-test');
        $panitia = $this->createUser('panitia', 'panitia-unassigned-validation-test');
        $student = $this->createUser('mahasiswa', 'NIM-TOKEN-MISMATCH-TEST');
        $event = $this->createEvent('Event Token Asli', now('Asia/Makassar')->subMinutes(30));
        $otherEvent = $this->createEvent('Event Pilihan Berbeda');
        $ticket = $this->createTicket($event, $student);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/events/{$event->id}/check-ins/validate", [
                'qr_token' => str_repeat('a', 64),
            ])
            ->assertNotFound()
            ->assertJsonPath('error_code', 'NOT_FOUND');

        $this->postJson("/api/v1/events/{$otherEvent->id}/check-ins/validate", [
            'qr_token' => $ticket->qr_token,
        ])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'TICKET_EVENT_MISMATCH');

        $this->actingAs($panitia, 'sanctum')
            ->postJson("/api/v1/events/{$event->id}/check-ins/validate", [
                'qr_token' => $ticket->qr_token,
            ])
            ->assertForbidden()
            ->assertJsonPath('error_code', 'NOT_ASSIGNED');

        $this->assertSame('aktif', $ticket->fresh()->status);
    }

    private function createUser(string $role, string $identifier): User
    {
        $user = new User();
        $user->nim = $role === 'mahasiswa' ? $identifier : null;
        $user->username = $role === 'mahasiswa' ? null : $identifier;
        $user->name = $identifier;
        $user->password = 'test-password';
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function createEvent(string $name = 'Event Uji', ?\Carbon\CarbonInterface $startsAt = null): Event
    {
        $event = new Event();
        $event->name = $name;
        $event->description = 'Deskripsi event uji';
        $event->organizer = 'Panitia Kampus';
        $event->location = 'Aula Kampus';
        $event->starts_at = $startsAt ?? now()->addDay();
        $event->ends_at = ($startsAt ?? now()->addDay())->copy()->addHours(2);
        $event->quota = 5;
        $event->remaining_quota = 5;
        $event->status = 'aktif';
        $event->save();

        return $event;
    }

    private function createTicket(
        Event $event,
        User $student,
        string $status = 'aktif',
        ?\Carbon\CarbonInterface $checkedInAt = null
    ): Ticket {
        $registration = new Registration();
        $registration->event_id = $event->id;
        $registration->user_id = $student->id;
        $registration->registered_at = now();
        $registration->save();

        $ticket = new Ticket();
        $ticket->registration_id = $registration->id;
        $ticket->qr_token = bin2hex(random_bytes(32));
        $ticket->status = $status;
        $ticket->checked_in_at = $checkedInAt;
        $ticket->checked_in_by = $checkedInAt ? $this->createUser('admin', 'admin-check-in-' . $registration->id)->id : null;
        $ticket->save();

        return $ticket;
    }
}
