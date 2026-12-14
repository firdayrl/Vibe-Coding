
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();

            $table->foreignId('registration_id');
            $table->char('qr_token', 64);

            $table->enum('status', ['aktif', 'sudah_check_in'])
                ->default('aktif');

            $table->dateTime('checked_in_at')->nullable();

            $table->foreignId('checked_in_by')->nullable();

            $table->timestamps();

            $table->unique(
                'registration_id',
                'uq_tickets_registration'
            );

            $table->unique(
                'qr_token',
                'uq_tickets_qr_token'
            );

            $table->index('status', 'idx_tickets_status');

            $table->foreign('registration_id', 'fk_tickets_registration')
                ->references('id')
                ->on('registrations')
                ->restrictOnDelete();

            $table->foreign('checked_in_by', 'fk_tickets_checked_in_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });

        DB::statement("
            ALTER TABLE tickets
            ADD CONSTRAINT chk_tickets_checkin_state CHECK (
                (
                    status = 'aktif'
                    AND checked_in_at IS NULL
                    AND checked_in_by IS NULL
                )
                OR
                (
                    status = 'sudah_check_in'
                    AND checked_in_at IS NOT NULL
                    AND checked_in_by IS NOT NULL
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};

