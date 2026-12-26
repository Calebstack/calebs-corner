<?php

namespace Database\Seeders;

use App\Models\HolidayCounter;
use App\Models\HolidayOrnament;
use Illuminate\Database\Seeder;

class HolidayTreeAndCookiesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $icons = ['🔴', '🟡', '⭐', '👑', '☕', '🍬', '❄️'];

        // 18 of each of the 7 ornament types = 126 total placements (within 100–150).
        $pool = [];
        foreach ($icons as $icon) {
            for ($i = 0; $i < 18; $i++) {
                $pool[] = $icon;
            }
        }
        shuffle($pool);

        $rows = [];
        foreach ($pool as $icon) {
            // Bias slightly toward wider lower branches while covering the full tree (y: 16..82).
            $t = pow(mt_rand(0, 10000) / 10000, 0.72);
            $y = round(16 + $t * 66, 2);
            $halfWidth = 6 + 34 * (($y - 12) / 72);
            $minX = max(12, 50 - $halfWidth);
            $maxX = min(88, 50 + $halfWidth);
            $x = round($minX + (mt_rand(0, 10000) / 10000) * ($maxX - $minX), 2);

            $rows[] = [
                'icon' => $icon,
                'x' => $x,
                'y' => $y,
                'author' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        HolidayOrnament::insert($rows);

        $counter = HolidayCounter::firstOrCreate(['key' => 'cookies'], ['value' => 0]);
        if ($counter->value < 1150) {
            $counter->update(['value' => 1150]);
        }
    }
}
