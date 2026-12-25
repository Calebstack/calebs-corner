<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holiday_notes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->nullable();
            $table->string('stamp', 16)->default('🎄');
            $table->string('message', 500);
            $table->string('page', 20)->default('home');
            $table->string('ip_hash', 64)->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holiday_notes');
    }
};
