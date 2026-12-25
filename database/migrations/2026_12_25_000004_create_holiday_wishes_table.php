<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holiday_wishes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40)->nullable();
            $table->string('wish', 120);
            $table->timestamps();
        });

        Schema::create('holiday_counters', function (Blueprint $table) {
            $table->string('key', 40)->primary();
            $table->unsignedInteger('value')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holiday_wishes');
        Schema::dropIfExists('holiday_counters');
    }
};
