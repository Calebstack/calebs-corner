<?php

use Database\Seeders\HolidayWishSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        (new HolidayWishSeeder())->run();
    }

    public function down(): void
    {
        // Intentionally left non-destructive.
    }
};
