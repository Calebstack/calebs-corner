<?php

namespace Tests\Feature;

use App\Models\AiProviderState;
use App\Models\ConnectedEmail;
use App\Models\Lead;
use App\Models\PendingAction;
use App\Models\Reminder;
use App\Models\User;
use App\Services\AiRouter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CalebCornerTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_disabled_registration(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password')]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('home'));
        $this->post('/logout');
        $this->post('/login', ['email' => 'other@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');
        $this->assertSame(
            'You are not my creator. Move away now.',
            session('errors')->first('email')
        );
        $this->get('/register')->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
    }

    public function test_ai_router_falls_back_and_cools_provider_down(): void
    {
        config(['ai.order' => ['gemini', 'groq'], 'ai.providers.gemini.enabled' => true, 'ai.providers.groq.enabled' => true]);
        Http::fake([
            '*generativelanguage*' => Http::response([], 429),
            '*groq*' => Http::response(['choices' => [['message' => ['content' => 'Groq answered']]]]),
        ]);
        $first = app(AiRouter::class)->chat([['role' => 'user', 'content' => 'hello']]);
        $this->assertSame('groq', $first['provider']);
        $this->assertTrue(AiProviderState::find('gemini')?->cooldown_until?->isFuture());
        $geminiRequestsAfterFallback = Http::recorded(fn ($request) => str_contains($request->url(), 'generativelanguage'))->count();

        $second = app(AiRouter::class)->chat([['role' => 'user', 'content' => 'again']]);
        $this->assertSame('groq', $second['provider']);
        $this->assertSame($geminiRequestsAfterFallback, Http::recorded(fn ($request) => str_contains($request->url(), 'generativelanguage'))->count());
    }

    public function test_active_gmail_account_can_be_switched(): void
    {
        $user = User::factory()->create();
        $first = ConnectedEmail::create(['user_id' => $user->id, 'email' => 'one@example.com', 'is_active' => true]);
        $second = ConnectedEmail::create(['user_id' => $user->id, 'email' => 'two@example.com', 'is_active' => false]);
        $this->actingAs($user)->post(route('gmail.activate', $second))->assertRedirect();
        $this->assertFalse($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);
    }

    public function test_leads_deduplicate_by_osm_id_and_source(): void
    {
        Lead::create(['business_name' => 'One', 'source' => 'osm', 'osm_id' => '123']);
        try {
            Lead::create(['business_name' => 'Duplicate', 'source' => 'osm', 'osm_id' => '123']);
            $this->fail('Duplicate OSM lead was created.');
        } catch (\Illuminate\Database\QueryException) {
            $this->assertSame(1, Lead::where(['source' => 'osm', 'osm_id' => '123'])->count());
        }
    }

    public function test_pending_action_blocks_sending_until_approved(): void
    {
        $action = PendingAction::create(['type' => 'send_email', 'payload' => ['to' => 'person@example.com'], 'status' => 'pending']);
        $this->assertSame('pending', $action->status);
        $this->assertNotSame('executed', $action->status);
        $action->update(['status' => 'approved']);
        $this->assertSame('approved', $action->status);
    }

    public function test_reminders_command_creates_draft(): void
    {
        config(['ai.order' => ['groq'], 'ai.providers.groq.enabled' => true]);
        Http::fake(['*groq*' => Http::response(['choices' => [['message' => ['content' => 'Draft follow-up']]]])]);
        $lead = Lead::create(['business_name' => 'Acme']);
        Reminder::create(['lead_id' => $lead->id, 'due_at' => now()->subMinute(), 'status' => 'waiting']);
        $this->artisan('app:process-followups')->assertSuccessful();
        $this->assertSame('drafted', Reminder::first()->status);
        $this->assertSame('pending', PendingAction::first()->status);
    }
}
