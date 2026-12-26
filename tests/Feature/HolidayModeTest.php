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
            ->assertSee('holiday-freeze-overlay', false)
            ->assertSee('holiday-tree-stage', false)
            ->assertDontSee('holiday-frost-canvas', false)
            ->assertDontSee('holiday-btn-frost', false)
            ->assertDontSee('data-toy="fireplace"', false)
            ->assertDontSee('data-toy="leaderboard"', false)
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

    public function test_visitor_can_hang_up_to_five_tree_ornaments(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('holiday-ornaments.store'), [
                'icon' => '👑',
                'x' => 52.5,
                'y' => 44.0,
            ])->assertCreated()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('ornament.icon', '👑');
        }

        $this->postJson(route('holiday-ornaments.store'), [
            'icon' => '👑',
            'x' => 50.0,
            'y' => 50.0,
        ])->assertStatus(422)
            ->assertJsonPath('ok', false);

        $this->getJson(route('holiday-ornaments.index'))
            ->assertOk()
            ->assertJsonCount(5, 'ornaments');
    }

    public function test_visitor_can_save_and_view_crown_arcade_leaderboard(): void
    {
        $this->postJson(route('holiday-crown-scores.store'), [
            'username' => 'HogMaster',
            'score' => 240,
        ])->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('total_players', 1)
            ->assertJsonPath('scores.0.username', 'HogMaster');

        $this->getJson(route('holiday-crown-scores.index'))
            ->assertOk()
            ->assertJsonPath('total_players', 1)
            ->assertJsonPath('scores.0.score', 240);
    }

    public function test_visitor_can_light_wish_candle_and_leave_cookie(): void
    {
        $this->postJson(route('holiday-wishes.store'), [
            'name' => 'Ada',
            'wish' => 'Big wins in 2027!',
        ])->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('wish.name', 'Ada');

        $this->postJson(route('holiday-cookies.store'))
            ->assertOk()
            ->assertJsonPath('cookies', 1);

        $this->getJson(route('holiday-fun.state'))
            ->assertOk()
            ->assertJsonPath('cookies', 1)
            ->assertJsonPath('wishes_count', 1)
            ->assertJsonCount(1, 'wishes');

        $this->artisan('holiday:reset')->assertExitCode(0);

        $this->getJson(route('holiday-fun.state'))
            ->assertOk()
            ->assertJsonPath('cookies', 1)
            ->assertJsonPath('wishes_count', 1)
            ->assertJsonCount(1, 'wishes');

        $this->getJson(route('holiday-ornaments.index'))
            ->assertOk()
            ->assertJsonCount(0, 'ornaments');
    }

    public function test_know_caleb_quiz_scoring_uniqueness_and_dashboard(): void
    {
        $state = $this->getJson(route('holiday-quiz.state'))
            ->assertOk()
            ->assertJsonPath('winner_claimed', false)
            ->assertJsonCount(7, 'questions')
            ->json();

        $this->assertArrayNotHasKey('answer', $state['questions'][0]);

        $correct = ['KABAABC', 'Computer Science', 'Camp', 'Clash Royale', 'Marshmallow', 'Coffee', 'Himself'];

        // First 7/7 winner claims the ₦5,000 gift
        $this->postJson(route('holiday-quiz.submit'), [
            'name' => 'Tunde',
            'snap_username' => '@TundeSnaps',
            'device_token' => 'device-token-1',
            'duration_seconds' => 19,
            'answers' => $correct,
        ])->assertCreated()
            ->assertJsonPath('score', 7)
            ->assertJsonPath('is_winner', true)
            ->assertJsonPath('winner_claimed', true);

        // Same Snap username blocked
        $this->postJson(route('holiday-quiz.submit'), [
            'name' => 'Tunde2',
            'snap_username' => 'tundesnaps',
            'device_token' => 'device-token-2',
            'duration_seconds' => 15,
            'answers' => $correct,
        ])->assertStatus(422);

        // Same device blocked
        $this->postJson(route('holiday-quiz.submit'), [
            'name' => 'Other',
            'snap_username' => 'other_snap',
            'device_token' => 'device-token-1',
            'duration_seconds' => 15,
            'answers' => $correct,
        ])->assertStatus(422);

        // Second 7/7 player can play but gift is already claimed
        $this->postJson(route('holiday-quiz.submit'), [
            'name' => 'Ada',
            'snap_username' => 'ada_snaps',
            'device_token' => 'device-token-3',
            'duration_seconds' => 25,
            'answers' => $correct,
        ])->assertCreated()
            ->assertJsonPath('score', 7)
            ->assertJsonPath('is_winner', false)
            ->assertJsonPath('winner_claimed', true);

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Know Caleb? Quiz')
            ->assertSee('Tunde')
            ->assertSee('@tundesnaps');
    }
}
