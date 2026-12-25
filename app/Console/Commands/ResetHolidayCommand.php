<?php

namespace App\Console\Commands;

use App\Models\HolidayCounter;
use App\Models\HolidayOrnament;
use App\Models\HolidayWish;
use Illuminate\Console\Command;

class ResetHolidayCommand extends Command
{
    protected $signature = 'holiday:reset';

    protected $description = 'Reset the shared Christmas tree ornaments, 2027 Wish Wall, and Milk & Cookies counter';

    public function handle(): int
    {
        HolidayOrnament::query()->delete();
        HolidayWish::query()->delete();
        HolidayCounter::query()->where('key', 'cookies')->delete();

        $this->info('Holiday tree ornaments, wish wall, and cookies counter have been reset.');

        return self::SUCCESS;
    }
}
