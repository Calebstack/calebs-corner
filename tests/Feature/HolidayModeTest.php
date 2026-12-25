<?php

namespace Tests\Feature;

use App\Models\HolidayNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('holiday-nye-countdown', false)
            ->assertSee('data-holiday-santa-hat', false)
            ->assertSee('holiday-btn-toybox', false)
            ->assertSee('holiday-frost-canvas', false)
            ->assertSee('holiday-tree-stage', false)
            ->assertSee('data-gift-id="1"', false);

        $this->get('/about')
            ->assertOk()
            ->assertSee('holiday-snow-canvas', false)
            ->assertSee('data-gift-id="5"', false);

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

    public function test_visitor_can_send_holiday_note_and_caleb_can_manage_it(): void
    {
        $response = $this->postJson(route('holiday-notes.store'), [
            'name' => 'Santa',
            'stamp' => '👑',
            'message' => 'Great corner, Caleb!',
            'page' => 'about',
        ]);

        $response->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('note.name', 'Santa');

        $note = HolidayNote::firstOrFail();
        $this->assertFalse($note->is_read);

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Great corner, Caleb!');

        $this->actingAs($user)
            ->patch(route('holiday-notes.read', $note))
            ->assertRedirect();

        $this->assertTrue($note->fresh()->is_read);

        $this->actingAs($user)
            ->delete(route('holiday-notes.destroy', $note))
            ->assertRedirect();

        $this->assertDatabaseCount('holiday_notes', 0);
    }

    public function test_visitor_can_hang_and_list_shared_tree_ornaments(): void
    {
        $this->postJson(route('holiday-ornaments.store'), [
            'icon' => '👑',
            'x' => 52.5,
            'y' => 44.0,
            'author' => 'Tunde',
        ])->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('ornament.icon', '👑');

        $this->getJson(route('holiday-ornaments.index'))
            ->assertOk()
            ->assertJsonCount(1, 'ornaments')
            ->assertJsonPath('ornaments.0.author', 'Tunde');
    }
}
