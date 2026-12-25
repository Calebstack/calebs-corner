<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caleb_quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('snap_username', 60)->unique();
            $table->string('device_token', 64)->unique();
            $table->unsignedTinyInteger('score');
            $table->boolean('is_winner')->default(false);
            $table->unsignedSmallInteger('duration_seconds')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caleb_quiz_attempts');
    }
};
