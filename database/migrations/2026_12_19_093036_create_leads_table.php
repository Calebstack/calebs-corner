<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('business_name');
            $table->string('niche')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('website')->nullable();
            $table->text('yelp_url')->nullable();
            $table->text('facebook_url')->nullable();
            $table->string('source')->default('manual');
            $table->string('osm_id')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('status')->default('new');
            $table->timestamp('messaged_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['osm_id', 'source']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
