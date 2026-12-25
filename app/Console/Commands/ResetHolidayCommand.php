<?php

namespace App\Console\Commands;

use App\Models\HolidayOrnament;
use Illuminate\Console\Command;

class ResetHolidayCommand extends Command
{
    protected $signature = 'holiday:reset';

    protected $description = 'Reset the shared Christmas tree ornaments (leaves Wish Wall and Cookies intact)';

    public function handle(): int
    {
        HolidayOrnament::query()->delete();

        $this->info('Holiday Christmas tree ornaments have been reset.');

        return self::SUCCESS;
    }
}
