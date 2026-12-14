
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();

            $table->string('name', 150);
            $table->text('description');
            $table->string('organizer', 150);
            $table->string('location', 200);

            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            $table->unsignedInteger('quota');
            $table->unsignedInteger('remaining_quota');

            $table->enum('status', ['aktif', 'dibatalkan'])
                ->default('aktif');

            $table->dateTime('cancelled_at')->nullable();

            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('deleted_at')->nullable();

            $table->timestamps();

            $table->index(
                ['status', 'starts_at'],
                'idx_events_status_starts'
            );

            $table->index('deleted_at', 'idx_events_deleted');
            $table->index('cancelled_by', 'idx_events_cancelled_by');
        });

        DB::statement("
            ALTER TABLE events
            ADD CONSTRAINT chk_events_schedule
            CHECK (ends_at > starts_at)
        ");

        DB::statement("
            ALTER TABLE events
            ADD CONSTRAINT chk_events_remaining
            CHECK (remaining_quota <= quota)
        ");

        DB::statement("
            ALTER TABLE events
            ADD CONSTRAINT chk_events_quota_positive
            CHECK (quota > 0)
        ");

        DB::statement("
            ALTER TABLE events
            ADD CONSTRAINT chk_events_cancelled
            CHECK (
                (
                    status = 'aktif'
                    AND cancelled_at IS NULL
                    AND cancelled_by IS NULL
                )
                OR
                (
                    status = 'dibatalkan'
                    AND cancelled_at IS NOT NULL
                    AND cancelled_by IS NOT NULL
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
