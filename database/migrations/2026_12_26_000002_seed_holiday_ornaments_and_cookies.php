<?php

use Database\Seeders\HolidayTreeAndCookiesSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        (new HolidayTreeAndCookiesSeeder())->run();
    }

    public function down(): void
    {
        // Intentionally left non-destructive.
    }
};
