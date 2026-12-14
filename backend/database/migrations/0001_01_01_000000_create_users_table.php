
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nim', 20)->nullable();
            $table->string('username', 50)->nullable();
            $table->string('name', 100);
            $table->string('password');
            $table->enum('role', ['mahasiswa', 'admin', 'panitia'])
                ->default('mahasiswa');
            $table->timestamps();

            $table->unique('nim', 'uq_users_nim');
            $table->unique('username', 'uq_users_username');
        });

        DB::statement("
            ALTER TABLE users
            ADD CONSTRAINT chk_users_identity CHECK (
                (
                    role = 'mahasiswa'
                    AND nim IS NOT NULL
                    AND username IS NULL
                )
                OR
                (
                    role IN ('admin', 'panitia')
                    AND nim IS NULL
                    AND username IS NOT NULL
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
