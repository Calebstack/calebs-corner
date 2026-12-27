<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HolidayModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_holiday_features_render_only_on_home_and_about(): void
    {
        config(['app.holiday_mode' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('holiday-snow-canvas', false)
            ->assertSee('holiday-dock', false)
            ->assertSee('holiday-btn-globe', false)
            ->assertSee('holiday-btn-sound', false)
            ->assertSee('holiday-nye-countdown', false)
            ->assertSee('data-holiday-santa-hat', false)
            ->assertSee('holiday-freeze-overlay', false)
            ->assertDontSee('holiday-btn-snowball', false)
            ->assertDontSee('holiday-btn-toybox', false)
            ->assertDontSee('data-open-holiday-note', false)
            ->assertDontSee('holiday-tree-stage', false)
            ->assertDontSee('holiday-cozy-wall', false)
            ->assertDontSee('holiday-note-section', false)
            ->assertDontSee('data-gift-id=', false);

        $this->get('/about')
            ->assertOk()
            ->assertSee('holiday-snow-canvas', false)
            ->assertSee('holiday-btn-globe', false)
            ->assertSee('holiday-btn-sound', false)
            ->assertSee('data-cast-freeze', false)
            ->assertDontSee('holiday-video-badge', false)
            ->assertDontSee('data-gift-id=', false);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('holiday-snow-canvas', false)
            ->assertDontSee('holiday-dock', false);
    }

    public function test_holiday_features_can_be_disabled_via_config(): void
    {
        config(['app.holiday_mode' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('holiday-snow-canvas', false)
            ->assertDontSee('holiday-dock', false);
    }

    public function test_dashboard_does_not_render_removed_holiday_sections_and_tables_are_dropped(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Visitor Christmas notes')
            ->assertDontSee('Know Caleb? Quiz');

        foreach (['holiday_notes', 'holiday_ornaments', 'crown_scores', 'holiday_wishes', 'holiday_counters', 'caleb_quiz_attempts'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Expected table {$table} to be dropped.");
        }
    }
}
