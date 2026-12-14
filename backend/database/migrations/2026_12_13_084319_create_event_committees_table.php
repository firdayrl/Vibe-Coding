
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_committees', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_id');
            $table->foreignId('user_id');

            $table->dateTime('assigned_at')
                ->useCurrent();

            $table->timestamps();

            $table->unique(
                ['event_id', 'user_id'],
                'uq_committees_event_user'
            );

            $table->index(
                ['user_id', 'event_id'],
                'idx_committees_user_event'
            );

            $table->foreign('event_id', 'fk_committees_event')
                ->references('id')
                ->on('events')
                ->restrictOnDelete();

            $table->foreign('user_id', 'fk_committees_user')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_committees');
    }
};
