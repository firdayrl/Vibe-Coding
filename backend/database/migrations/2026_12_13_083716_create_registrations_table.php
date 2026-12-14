
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_id');
            $table->foreignId('user_id');

            $table->dateTime('registered_at')
                ->useCurrent();

            $table->timestamps();

            $table->unique(
                ['event_id', 'user_id'],
                'uq_registrations_event_user'
            );

            $table->index(
                ['user_id', 'registered_at'],
                'idx_registrations_user_time'
            );

            $table->foreign('event_id', 'fk_registrations_event')
                ->references('id')
                ->on('events')
                ->restrictOnDelete();

            $table->foreign('user_id', 'fk_registrations_user')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
