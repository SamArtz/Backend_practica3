<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->date('hiring_date')->nullable();
            $table->string('dui')->unique()->nullable();
            $table->string('phone_number')->nullable();
            $table->date('birth_date')->nullable();

            $table->softDeletes(); // crea deleted_at
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['dui']);
            $table->dropColumn(['hiring_date', 'dui', 'phone_number', 'birth_date']);
            $table->dropSoftDeletes();
        });
    }
};
