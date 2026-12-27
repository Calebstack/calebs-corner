<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('holiday_notes');
        Schema::dropIfExists('holiday_ornaments');
        Schema::dropIfExists('crown_scores');
        Schema::dropIfExists('holiday_wishes');
        Schema::dropIfExists('holiday_counters');
        Schema::dropIfExists('caleb_quiz_attempts');
    }

    public function down(): void
    {
        // Intentionally left empty; removed holiday features are not restored automatically.
    }
};
