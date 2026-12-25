<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('holiday_ornaments')->delete();
    }

    public function down(): void
    {
        // One-time tree reset; nothing to restore.
    }
};
