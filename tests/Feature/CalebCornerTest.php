<?php

namespace Tests\Feature;

use App\Models\AiProviderState;
use App\Models\ConnectedEmail;
use App\Models\JobListing;
use App\Models\Lead;
use App\Models\OutreachLog;
use App\Models\PendingAction;
use App\Models\Reminder;
use App\Models\StoredFile;
use App\Models\User;
use App\Services\AiRouter;
use App\Services\GmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CalebCornerTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_are_accessible_with_noindex_and_no_signup(): void
    {
        config(['app.public_noindex' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Caleb')
            ->assertSee('VIP only')
            ->assertSee('noindex,nofollow', false)
            ->assertDontSee('Register')
            ->assertDontSee('Forgot password');

        $this->get('/about')
            ->assertOk()
            ->assertSee('Redeemer&#039;s University', false)
            ->assertSee('Moat Academy')
            ->assertSee('HOPn')
            ->assertSee('Powersoft Integrated Solutions Ltd');

        $this->get('/home')->assertRedirect('/login');
        $this->get('/leads')->assertRedirect('/login');
        $this->get('/settings')->assertRedirect('/login');
    }

    public function test_login_and_disabled_registration(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password')]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->get('/register')->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
        $this->get('/reset-password/token')->assertNotFound();
    }

    public function test_ai_router_falls_back_and_cools_provider_down(): void
    {
        config([
            'ai.order' => ['gemini', 'groq'],
            'ai.providers.gemini.enabled' => true,
            'ai.providers.gemini.api_key' => 'test-gemini-key',
            'ai.providers.groq.enabled' => true,
            'ai.providers.groq.api_key' => 'test-groq-key',
        ]);

        Http::fake([
            '*generativelanguage*' => Http::response(['error' => 'rate limited'], 429),
            '*groq*' => Http::response(['choices' => [['message' => ['content' => 'Groq answered']]]]),
        ]);

        $first = app(AiRouter::class)->chat([['role' => 'user', 'content' => 'hello']]);
        $this->assertSame('groq', $first['provider']);
        $this->assertSame('Groq answered', $first['text']);
        $this->assertTrue(AiProviderState::find('gemini')?->cooldown_until?->isFuture());

        $geminiRequestsAfterFallback = Http::recorded(fn ($request) => str_contains($request->url(), 'generativelanguage'))->count();
        $this->assertSame(1, $geminiRequestsAfterFallback);

        $second = app(AiRouter::class)->chat([['role' => 'user', 'content' => 'again']]);
        $this->assertSame('groq', $second['provider']);
        $this->assertSame(1, Http::recorded(fn ($request) => str_contains($request->url(), 'generativelanguage'))->count());
    }

    public function test_ai_router_extract_json_strips_fences_and_retries_once(): void
    {
        config([
            'ai.order' => ['groq'],
            'ai.providers.groq.enabled' => true,
            'ai.providers.groq.api_key' => 'test-groq-key',
        ]);

        Http::fake([
            '*groq*' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => 'Not JSON yet']]]])
                ->push(['choices' => [['message' => ['content' => "```json\n{\"title\":\"Laravel Dev\",\"company\":\"Acme\"}\n```"]]]]),
        ]);

        $result = app(AiRouter::class)->extractJson([['role' => 'user', 'content' => 'Extract job']]);
        $this->assertSame(['title' => 'Laravel Dev', 'company' => 'Acme'], $result['result']);
        $this->assertSame('groq', $result['provider']);
    }

    public function test_active_gmail_account_can_be_switched_and_disconnected(): void
    {
        $user = User::factory()->create();
        $first = ConnectedEmail::create(['user_id' => $user->id, 'email' => 'one@example.com', 'is_active' => true]);
        $second = ConnectedEmail::create(['user_id' => $user->id, 'email' => 'two@example.com', 'is_active' => false]);

        $this->actingAs($user)->post(route('gmail.activate', $second))->assertRedirect();
        $this->assertFalse($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);

        $this->actingAs($user)->delete(route('gmail.disconnect', $second))->assertRedirect();
        $this->assertDatabaseMissing('connected_emails', ['id' => $second->id]);
        $this->assertTrue($first->fresh()->is_active);
    }

    public function test_gmail_service_refreshes_token_and_marks_needs_reconnect_on_failure(): void
    {
        $user = User::factory()->create();
        $account = ConnectedEmail::create([
            'user_id' => $user->id,
            'email' => 'caleb@example.com',
            'access_token' => 'expired-token',
            'refresh_token' => 'valid-refresh',
            'token_expires_at' => now()->subHour(),
            'is_active' => true,
        ]);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'fresh-token', 'expires_in' => 3600], 200),
            'gmail.googleapis.com/gmail/v1/users/me/messages/send' => Http::response(['id' => 'msg-123', 'threadId' => 'thr-456'], 200),
        ]);

        $service = app(GmailService::class);
        $sent = $service->sendMessage($account, 'client@example.com', 'Hello', 'Body text', 'thr-456', '<prev@example.com>');

        $this->assertSame('msg-123', $sent['id']);
        $this->assertSame('fresh-token', $account->fresh()->access_token);
        $this->assertFalse($account->fresh()->needs_reconnect);
        $this->assertDatabaseHas('outreach_logs', [
            'connected_email_id' => $account->id,
            'gmail_message_id' => 'msg-123',
            'thread_id' => 'thr-456',
            'direction' => 'outbound',
        ]);
    }

    public function test_gmail_service_marks_needs_reconnect_on_refresh_failure(): void
    {
        $user = User::factory()->create();
        $broken = ConnectedEmail::create([
            'user_id' => $user->id,
            'email' => 'broken@example.com',
            'access_token' => 'expired',
            'refresh_token' => 'revoked',
            'token_expires_at' => now()->subHour(),
            'is_active' => false,
        ]);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400),
        ]);

        try {
            app(GmailService::class)->ensureValidToken($broken);
            $this->fail('Expected exception when token refresh fails.');
        } catch (\RuntimeException) {
            $this->assertTrue($broken->fresh()->needs_reconnect);
        }
    }

    public function test_assistant_queues_send_email_as_pending_action_and_blocks_until_approved(): void
    {
        $user = User::factory()->create();
        $account = ConnectedEmail::create([
            'user_id' => $user->id,
            'email' => 'caleb@example.com',
            'access_token' => 'valid-token',
            'refresh_token' => 'valid-refresh',
            'token_expires_at' => now()->addHour(),
            'is_active' => true,
        ]);

        config([
            'ai.order' => ['groq'],
            'ai.providers.groq.enabled' => true,
            'ai.providers.groq.api_key' => 'test-groq-key',
        ]);

        Http::fake([
            '*groq*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => "Sure, I prepared that email for you.\n\n```action\n{\"action\":\"send_email\",\"params\":{\"to\":\"boss@example.com\",\"subject\":\"Hi\",\"body\":\"Quick update\"}}\n```",
                    ],
                ]],
            ]),
            'gmail.googleapis.com/gmail/v1/users/me/messages/send' => Http::response(['id' => 'sent-1', 'threadId' => 'thr-1'], 200),
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('assistant.messages'), ['message' => 'Send an email to boss@example.com'])
            ->assertOk()
            ->assertJsonPath('pending_action.type', 'send_email')
            ->assertJsonPath('pending_action.status', 'pending');

        // Nothing must have been sent before approval
        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'messages/send'));
        $this->assertSame(0, OutreachLog::count());

        $action = PendingAction::findOrFail($response->json('pending_action.id'));

        $this->actingAs($user)
            ->postJson(route('pending-actions.approve', $action))
            ->assertOk()
            ->assertJsonPath('status', 'executed');

        Http::assertSent(fn ($req) => str_contains($req->url(), 'messages/send'));
        $this->assertSame(1, OutreachLog::where('connected_email_id', $account->id)->count());
    }

    public function test_leads_deduplicate_by_osm_id_and_source(): void
    {
        Lead::create(['business_name' => 'One', 'source' => 'osm', 'osm_id' => 'node/123']);

        try {
            Lead::create(['business_name' => 'Duplicate', 'source' => 'osm', 'osm_id' => 'node/123']);
            $this->fail('Duplicate OSM lead was created.');
        } catch (\Illuminate\Database\QueryException) {
            $this->assertSame(1, Lead::where(['source' => 'osm', 'osm_id' => 'node/123'])->count());
        }
    }

    public function test_osm_search_filters_out_businesses_with_websites(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([['lat' => '6.5244', 'lon' => '3.3792']]),
            '*overpass*' => Http::response([
                'elements' => [
                    ['type' => 'node', 'id' => 111, 'tags' => ['name' => 'No Site Bakery', 'email' => 'hello@nosite.test', 'phone' => '08012345678']],
                    ['type' => 'node', 'id' => 222, 'tags' => ['name' => 'Has Site Bakery', 'website' => 'https://example.com', 'email' => 'hi@hassite.test']],
                    ['type' => 'node', 'id' => 333, 'tags' => ['name' => 'No Email Bakery', 'phone' => '08099999999']],
                ],
            ]),
        ]);

        $this->actingAs($user)
            ->post(route('leads.search.osm'), ['city' => 'Lagos', 'category' => 'bakery', 'require_email' => 1])
            ->assertRedirect();

        $this->assertDatabaseHas('leads', ['business_name' => 'No Site Bakery', 'source' => 'osm', 'osm_id' => 'node/111', 'email' => 'hello@nosite.test']);
        $this->assertDatabaseMissing('leads', ['business_name' => 'Has Site Bakery']);
        $this->assertDatabaseMissing('leads', ['business_name' => 'No Email Bakery']);

        $saved = Lead::where('osm_id', 'node/111')->firstOrFail();
        $this->assertSame('https://www.openstreetmap.org/node/111', $saved->sourceUrl());
        $this->assertStringContainsString('google.com/maps/search', $saved->mapsSearchUrl());

        // Seed a lead without email to ensure /leads strictly shows email leads by default and hides phone numbers
        Lead::create(['business_name' => 'Phone Only Shop', 'source' => 'manual', 'phone' => '555-0001']);

        $this->actingAs($user)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertSee('hello@nosite.test')
            ->assertDontSee('08012345678')
            ->assertDontSee('Phone Only Shop')
            ->assertSee('https://www.openstreetmap.org/node/111', false)
            ->assertSee('target="_blank"', false);
    }

    public function test_leads_bulk_pdf_export_creates_stored_file(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $lead = Lead::create(['business_name' => 'Acme Plumbing', 'niche' => 'plumbing', 'source' => 'manual']);

        $this->actingAs($user)
            ->post(route('leads.export.pdf'), ['ids' => [$lead->id]])
            ->assertOk();

        $file = StoredFile::first();
        $this->assertNotNull($file);
        Storage::disk('local')->assertExists($file->path);
    }

    public function test_job_extract_and_mark_applied(): void
    {
        $user = User::factory()->create();

        config([
            'ai.order' => ['groq'],
            'ai.providers.groq.enabled' => true,
            'ai.providers.groq.api_key' => 'test-groq-key',
        ]);

        Http::fake([
            'jobs.example.com/*' => Http::response('<html><body><h1>Senior Laravel Dev</h1><p>Acme Corp — Remote</p></body></html>'),
            '*groq*' => Http::response([
                'choices' => [['message' => ['content' => json_encode([
                    'title' => 'Senior Laravel Dev',
                    'company' => 'Acme Corp',
                    'location' => 'Remote',
                    'description' => 'Build cool Laravel apps.',
                ])]]],
            ]),
        ]);

        $this->actingAs($user)
            ->post(route('jobs.extract.url'), ['url' => 'https://jobs.example.com/laravel'])
            ->assertRedirect();

        $job = JobListing::firstOrFail();
        $this->assertSame('Senior Laravel Dev', $job->title);
        $this->assertNull($job->applied_at);

        $this->actingAs($user)
            ->patch(route('jobs.update', $job), ['status' => 'applied'])
            ->assertRedirect();

        $this->assertSame('applied', $job->fresh()->status);
        $this->assertNotNull($job->fresh()->applied_at);
    }

    public function test_reminders_command_creates_draft_and_pending_action(): void
    {
        config([
            'ai.order' => ['groq'],
            'ai.providers.groq.enabled' => true,
            'ai.providers.groq.api_key' => 'test-groq-key',
        ]);

        Http::fake(['*groq*' => Http::response(['choices' => [['message' => ['content' => 'Draft follow-up']]]])]);

        $lead = Lead::create(['business_name' => 'Acme', 'email' => 'acme@example.com']);
        Reminder::create(['lead_id' => $lead->id, 'due_at' => now()->subMinute(), 'status' => 'waiting']);

        $this->artisan('app:process-followups')->assertSuccessful();

        $this->assertSame('drafted', Reminder::first()->status);
        $action = PendingAction::first();
        $this->assertNotNull($action);
        $this->assertSame('pending', $action->status);
        $this->assertSame('send_followup', $action->type);
        $this->assertSame('acme@example.com', $action->payload['to']);
    }

    public function test_emails_ai_assist_drafts_and_queues_approval(): void
    {
        $user = User::factory()->create();
        ConnectedEmail::create([
            'user_id' => $user->id,
            'email' => 'caleb@example.com',
            'access_token' => 'valid-token',
            'token_expires_at' => now()->addHour(),
            'is_active' => true,
        ]);

        config([
            'ai.order' => ['groq'],
            'ai.providers.groq.enabled' => true,
            'ai.providers.groq.api_key' => 'test-groq-key',
        ]);

        Http::fake([
            '*groq*' => Http::response([
                'choices' => [['message' => ['content' => json_encode([
                    'summary' => 'Prepared a polite reply confirming Tuesday.',
                    'to' => 'alice@example.com',
                    'subject' => 'Re: Meeting',
                    'body' => 'Hi Alice, Tuesday at 2pm works great!',
                ])]]],
            ]),
        ]);

        $this->actingAs($user)
            ->postJson(route('emails.ai.assist'), [
                'prompt' => 'Reply saying I am free Tuesday at 2pm',
                'queue' => true,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('to', 'alice@example.com')
            ->assertJsonPath('queued.to', 'alice@example.com');

        $this->assertDatabaseHas('pending_actions', [
            'type' => 'send_email',
            'status' => 'pending',
        ]);
    }

    public function test_gmail_service_extracts_html_and_strips_outlook_conditionals_from_plain_text(): void
    {
        $user = User::factory()->create();
        $account = ConnectedEmail::create([
            'user_id' => $user->id,
            'email' => 'caleb@example.com',
            'access_token' => 'valid-token',
            'token_expires_at' => now()->addHour(),
            'is_active' => true,
        ]);

        $rawHtml = '<html><head><style>body{color:red;}</style></head><body><!--[if mso]><table><tr><td>MSO</td></tr></table><![endif]--><h1>Hello Caleb</h1><p>Welcome aboard!</p></body></html>';
        $encoded = rtrim(strtr(base64_encode($rawHtml), '+/', '-_'), '=');

        Http::fake([
            'gmail.googleapis.com/gmail/v1/users/me/messages/html-1*' => Http::response([
                'id' => 'html-1',
                'threadId' => 'thr-1',
                'snippet' => 'Hello Caleb',
                'payload' => [
                    'mimeType' => 'text/html',
                    'headers' => [
                        ['name' => 'Subject', 'value' => 'Welcome'],
                        ['name' => 'From', 'value' => 'Team <team@example.com>'],
                        ['name' => 'Date', 'value' => 'Sat, 19 Dec 2026 12:00:00 +0000'],
                    ],
                    'body' => ['data' => $encoded],
                ],
            ]),
        ]);

        $msg = app(GmailService::class)->getMessage($account, 'html-1');

        $this->assertStringContainsString('<h1>Hello Caleb</h1>', $msg['body_html']);
        $this->assertStringNotContainsString('if mso', $msg['body']);
        $this->assertStringNotContainsString('color:red', $msg['body']);
        $this->assertStringContainsString('Hello Caleb', $msg['body']);
        $this->assertStringContainsString('Welcome aboard!', $msg['body']);
    }

    public function test_osm_niche_discovery_and_cached_import(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([['lat' => '43.6535', 'lon' => '-79.3839']]),
            '*overpass*' => Http::response([
                'elements' => [
                    ['type' => 'node', 'id' => 1, 'tags' => ['name' => 'Smile Dental', 'amenity' => 'dentist', 'email' => 'hi@smile.test']],
                    ['type' => 'node', 'id' => 2, 'tags' => ['name' => 'Bright Dental', 'amenity' => 'dentist', 'contact:email' => 'info@bright.test']],
                    ['type' => 'node', 'id' => 3, 'tags' => ['name' => 'Corner Bakery', 'shop' => 'bakery', 'email' => 'bake@corner.test']],
                    ['type' => 'node', 'id' => 4, 'tags' => ['name' => 'Web Dentist', 'amenity' => 'dentist', 'email' => 'web@dentist.test', 'website' => 'https://dentist.test']],
                    ['type' => 'node', 'id' => 5, 'tags' => ['name' => 'Little Library', 'amenity' => 'public_bookcase', 'email' => 'lib@test.com']],
                ],
            ]),
            'query.wikidata.org/*' => Http::response(['results' => ['bindings' => []]], 200),
        ]);

        $this->actingAs($user)
            ->getJson(route('leads.osm.niches', ['city' => 'Toronto']))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('total', 3)
            ->assertJsonPath('niches.0.niche', 'dentist')
            ->assertJsonPath('niches.0.count', 2)
            ->assertJsonPath('niches.1.niche', 'bakery')
            ->assertJsonPath('niches.1.count', 1);

        $overpassCallsAfterDiscover = Http::recorded(fn ($req) => str_contains($req->url(), 'overpass'))->count();
        $this->assertSame(1, $overpassCallsAfterDiscover);

        $this->actingAs($user)
            ->post(route('leads.osm.import'), ['city' => 'Toronto', 'niches' => ['dentist']])
            ->assertRedirect();

        // Must have used cached results (no second Overpass call)
        $this->assertSame(1, Http::recorded(fn ($req) => str_contains($req->url(), 'overpass'))->count());
        $this->assertDatabaseHas('leads', ['osm_id' => 'node/1', 'email' => 'hi@smile.test']);
        $this->assertDatabaseHas('leads', ['osm_id' => 'node/2', 'email' => 'info@bright.test']);
        $this->assertDatabaseMissing('leads', ['osm_id' => 'node/3']);
        $this->assertDatabaseMissing('leads', ['osm_id' => 'node/4']);
        $this->assertDatabaseMissing('leads', ['osm_id' => 'node/5']);
    }

    public function test_settings_saves_signature_and_renders_sandboxed_preview(): void
    {
        $user = User::factory()->create();
        $signature = '<table cellpadding="0"><tr><td><a href="https://calendly.com/kabnetic/30min">📅 Book a Call</a></td></tr></table>';

        $this->actingAs($user)
            ->patch(route('settings.signature'), ['email_signature_html' => "  {$signature}  "])
            ->assertRedirect();

        $this->assertSame($signature, $user->fresh()->email_signature_html);

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('id="signature-preview"', false)
            ->assertSee('sandbox="allow-popups allow-popups-to-escape-sandbox"', false)
            ->assertSee('https://calendly.com/kabnetic/30min', false);

        // Whitespace-only clears signature to null
        $this->actingAs($user)
            ->patch(route('settings.signature'), ['email_signature_html' => "   \n  "])
            ->assertRedirect();

        $this->assertNull($user->fresh()->email_signature_html);
    }

    public function test_gmail_service_sends_multipart_signature_and_respects_toggle(): void
    {
        $signature = '<table cellpadding="0"><tr><td><img src="https://kabneticportfolio.vercel.app/assets/images/logo.png" alt="Kabnetic" /><a href="https://calendly.com/kabnetic/30min">📅 Book a Call</a></td></tr></table>';
        $user = User::factory()->create(['email_signature_html' => $signature]);
        $account = ConnectedEmail::create([
            'user_id' => $user->id,
            'email' => 'caleb@example.com',
            'access_token' => 'valid-token',
            'token_expires_at' => now()->addHour(),
            'is_active' => true,
        ]);

        Http::fake([
            'gmail.googleapis.com/gmail/v1/users/me/messages/send' => Http::sequence()
                ->push(['id' => 'sig-on', 'threadId' => 't-1'], 200)
                ->push(['id' => 'sig-off', 'threadId' => 't-2'], 200),
            'gmail.googleapis.com/gmail/v1/users/me/drafts' => Http::response(['id' => 'draft-1', 'message' => ['threadId' => 't-3']], 200),
        ]);

        $decodeMimeParts = function (string $rawBase64Url): array {
            $padded = strtr($rawBase64Url, '-_', '+/');
            $remainder = strlen($padded) % 4;
            if ($remainder > 0) {
                $padded .= str_repeat('=', 4 - $remainder);
            }
            $mime = (string) base64_decode($padded, true);
            $parts = ['raw' => $mime, 'plain' => '', 'html' => ''];
            if (preg_match('/Content-Type: text\/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n(.*?)\r\n--/s', $mime, $m)) {
                $parts['plain'] = (string) base64_decode(preg_replace('/\s+/', '', $m[1]), true);
            }
            if (preg_match('/Content-Type: text\/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n(.*?)\r\n--/s', $mime, $m)) {
                $parts['html'] = (string) base64_decode(preg_replace('/\s+/', '', $m[1]), true);
            }

            return $parts;
        };

        $service = app(GmailService::class);
        $service->sendMessage($account, 'client@example.com', 'Hello', "Line one\nLine two", null, null, null, null, true);
        $service->sendMessage($account, 'client@example.com', 'No Sig', 'Plain body', null, null, null, null, false);
        $service->createDraft($account, 'client@example.com', 'Draft', 'Draft body', null, null, true);

        $sendRequests = Http::recorded(fn ($req) => str_contains($req->url(), 'messages/send'))->values();
        $withSig = $decodeMimeParts((string) $sendRequests[0][0]['raw']);
        $withoutSig = $decodeMimeParts((string) $sendRequests[1][0]['raw']);

        $this->assertStringContainsString('Content-Type: multipart/alternative;', $withSig['raw']);
        $this->assertStringContainsString('Line one', $withSig['plain']);
        $this->assertStringContainsString('📅 Book a Call: https://calendly.com/kabnetic/30min', $withSig['plain']);
        $this->assertStringContainsString('Line one<br>', $withSig['html']);
        $this->assertStringContainsString($signature, $withSig['html']);

        $this->assertStringContainsString('Plain body', $withoutSig['plain']);
        $this->assertStringNotContainsString('calendly.com/kabnetic/30min', $withoutSig['plain']);
        $this->assertStringNotContainsString('kabneticportfolio.vercel.app', $withoutSig['html']);

        $draftRequests = Http::recorded(fn ($req) => str_contains($req->url(), '/drafts'))->values();
        $draftParts = $decodeMimeParts((string) $draftRequests[0][0]['message']['raw']);
        $this->assertStringContainsString($signature, $draftParts['html']);
    }

    public function test_lead_show_renders_generates_and_queues_outreach_with_signature_flag(): void
    {
        $signature = '<p>Kabnetic Sig</p>';
        $user = User::factory()->create(['email_signature_html' => $signature]);
        ConnectedEmail::create([
            'user_id' => $user->id,
            'email' => 'caleb@example.com',
            'access_token' => 'valid-token',
            'token_expires_at' => now()->addHour(),
            'is_active' => true,
        ]);
        $lead = Lead::create([
            'business_name' => 'Roast Coffee Co',
            'niche' => 'cafe',
            'city' => 'Toronto',
            'email' => 'hello@roastcoffee.test',
            'source' => 'osm',
        ]);

        config([
            'ai.order' => ['groq'],
            'ai.providers.groq.enabled' => true,
            'ai.providers.groq.api_key' => 'test-groq-key',
        ]);

        Http::fake([
            '*groq*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'subject' => 'Quick idea for Roast Coffee Co',
                            'body' => 'Hi team, I noticed Roast Coffee Co in Toronto does not have a website listed yet.',
                        ]),
                    ],
                ]],
            ]),
            'gmail.googleapis.com/gmail/v1/users/me/messages/send' => Http::response(['id' => 'lead-msg-1', 'threadId' => 't-lead'], 200),
        ]);

        $this->actingAs($user)
            ->get(route('leads.show', $lead))
            ->assertOk()
            ->assertSee('Generate outreach email')
            ->assertSee('Save Gmail Draft')
            ->assertSee('Include saved HTML signature');

        $this->actingAs($user)
            ->postJson(route('leads.outreach.generate', $lead), ['angle' => 'Highlight online menu ordering'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('provider', 'groq')
            ->assertJsonPath('subject', 'Quick idea for Roast Coffee Co');

        // Confirm prompt includes anti-hallucination and no-signature guardrails
        Http::assertSent(fn ($req) => str_contains($req->url(), 'groq')
            && str_contains($req->body(), 'Do NOT invent facts')
            && str_contains($req->body(), 'Do NOT include a sign-off signature block'));

        $this->actingAs($user)
            ->post(route('leads.outreach.queue', $lead), [
                'to' => 'hello@roastcoffee.test',
                'subject' => 'Quick idea for Roast Coffee Co',
                'body' => 'Hi team!',
                'include_signature' => '0',
            ])
            ->assertRedirect();

        $action = PendingAction::latest()->firstOrFail();
        $this->assertFalse($action->payload['include_signature']);
        $this->assertSame($lead->id, $action->payload['lead_id']);

        $this->actingAs($user)
            ->get(route('leads.show', $lead))
            ->assertOk()
            ->assertSee('Pending approval for this lead')
            ->assertSee('No signature');

        $this->actingAs($user)
            ->postJson(route('pending-actions.approve', $action))
            ->assertOk()
            ->assertJsonPath('status', 'executed');

        Http::assertSent(function ($req) {
            if (! str_contains($req->url(), 'messages/send')) {
                return false;
            }
            $padded = strtr((string) $req['raw'], '-_', '+/');
            $rem = strlen($padded) % 4;
            if ($rem > 0) {
                $padded .= str_repeat('=', 4 - $rem);
            }
            $mime = (string) base64_decode($padded, true);
            preg_match('/Content-Type: text\/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n(.*?)\r\n--/s', $mime, $m);
            $html = (string) base64_decode(preg_replace('/\s+/', '', $m[1] ?? ''), true);

            return ! str_contains($html, 'Kabnetic Sig');
        });
    }

    public function test_jobs_keyword_search_extracts_dedupes_and_imports(): void
    {
        $user = User::factory()->create();
        JobListing::create([
            'title' => 'Existing Laravel Role',
            'company' => 'Old Co',
            'url' => 'https://remotive.com/remote-jobs/laravel-existing',
            'source' => 'remotive',
            'status' => 'saved',
        ]);

        Http::fake([
            'remotive.com/api/remote-jobs*' => Http::response([
                'jobs' => [
                    [
                        'title' => 'Existing Laravel Role',
                        'company_name' => 'Old Co',
                        'candidate_required_location' => 'Worldwide',
                        'url' => 'https://remotive.com/remote-jobs/laravel-existing/',
                        'job_type' => 'full_time',
                        'salary' => '$80k - $100k',
                        'publication_date' => '2026-12-18T10:00:00',
                        'description' => '<p>Build <strong>Laravel</strong> apps remotely.</p>',
                        'tags' => ['php', 'laravel'],
                    ],
                    [
                        'title' => 'Senior Laravel Engineer',
                        'company_name' => 'Bright Labs',
                        'candidate_required_location' => 'Worldwide',
                        'url' => 'https://remotive.com/remote-jobs/senior-laravel',
                        'job_type' => 'full_time',
                        'salary' => '$110k',
                        'publication_date' => '2026-12-19T12:00:00',
                        'description' => '<p>Remote Laravel API role.</p>',
                        'tags' => ['laravel'],
                    ],
                ],
            ], 200),
            'jobicy.com/api/v2/remote-jobs*' => Http::response(['error' => 'timeout'], 503),
            'www.arbeitnow.com/api/job-board-api*' => Http::response([
                'data' => [
                    [
                        'title' => 'Senior Laravel Engineer',
                        'company_name' => 'Bright Labs',
                        'location' => 'Berlin',
                        'remote' => true,
                        'url' => 'https://remotive.com/remote-jobs/senior-laravel', // duplicate URL
                        'job_types' => ['Full-time'],
                        'tags' => ['laravel'],
                        'created_at' => 1797600000,
                        'description' => '<p>Duplicate URL should dedupe.</p>',
                    ],
                    [
                        'title' => 'Onsite Laravel Dev',
                        'company_name' => 'Local GmbH',
                        'location' => 'Munich',
                        'remote' => false,
                        'url' => 'https://arbeitnow.com/jobs/onsite-laravel',
                        'job_types' => ['Full-time'],
                        'tags' => ['laravel'],
                        'created_at' => 1797600000,
                        'description' => '<p>Onsite role excluded by remote_only.</p>',
                    ],
                ],
            ], 200),
            '*' => Http::response('', 200),
        ]);

        $response = $this->actingAs($user)
            ->getJson(route('jobs.search', ['keywords' => 'laravel', 'remote_only' => 1]))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(2, 'jobs')
            ->assertJsonCount(1, 'errors');

        $jobs = $response->json('jobs');
        $this->assertSame('Senior Laravel Engineer', $jobs[0]['title']);
        $this->assertFalse($jobs[0]['already_saved']);
        $this->assertSame('$110k', $jobs[0]['salary']);
        $this->assertTrue($jobs[1]['already_saved']);

        $this->actingAs($user)
            ->postJson(route('jobs.import'), ['jobs' => $jobs])
            ->assertOk()
            ->assertJsonPath('saved', 1)
            ->assertJsonPath('skipped', 1);

        $this->assertDatabaseHas('job_listings', [
            'title' => 'Senior Laravel Engineer',
            'company' => 'Bright Labs',
            'source' => 'remotive',
        ]);

        $this->actingAs($user)
            ->get(route('jobs.index', ['q' => 'Bright']))
            ->assertOk()
            ->assertSee('Senior Laravel Engineer')
            ->assertDontSee('Existing Laravel Role');
    }

    public function test_jobs_search_supports_optional_serper_and_tavily_web_search(): void
    {
        $user = User::factory()->create();

        // When keys are missing, explicit selection returns a clear message
        config(['services.serper.key' => '', 'services.tavily.key' => '']);
        $this->actingAs($user)
            ->getJson(route('jobs.search', ['keywords' => 'laravel', 'source' => 'serper', 'refresh' => 1]))
            ->assertOk()
            ->assertJsonPath('jobs', [])
            ->assertJsonPath('errors.0', 'SERPER_API_KEY is not configured in .env.');

        config(['services.serper.key' => 'test-serper', 'services.tavily.key' => 'test-tavily']);

        Http::fake([
            'remotive.com/api/remote-jobs*' => Http::response(['jobs' => []], 200),
            'jobicy.com/api/v2/remote-jobs*' => Http::response(['jobs' => []], 200),
            'www.arbeitnow.com/api/job-board-api*' => Http::response(['data' => []], 200),
            'google.serper.dev/search*' => Http::response([
                'organic' => [
                    [
                        'title' => 'PHP Developer - Acme',
                        'link' => 'https://boards.greenhouse.io/acme/jobs/123',
                        'snippet' => 'Build Laravel APIs with Acme.',
                        'date' => '2026-12-19',
                    ],
                ],
            ], 200),
            'api.tavily.com/search*' => Http::response([
                'results' => [
                    [
                        'title' => 'Full Stack Engineer',
                        'url' => 'https://jobs.lever.co/globex/456',
                        'content' => 'Remote PHP and Vue role.',
                        'published_date' => '2026-12-18',
                    ],
                ],
            ], 200),
            '*' => Http::response('', 200),
        ]);

        $response = $this->actingAs($user)
            ->getJson(route('jobs.search', ['keywords' => 'laravel', 'remote_only' => 1, 'refresh' => 1]))
            ->assertOk()
            ->assertJsonPath('sources.serper', 1)
            ->assertJsonPath('sources.tavily', 1)
            ->assertJsonCount(2, 'jobs');

        $this->assertSame('serper', $response->json('jobs.0.source'));
        $this->assertSame('boards.greenhouse.io', $response->json('jobs.0.company'));
        $this->assertSame('tavily', $response->json('jobs.1.source'));
        $this->assertSame('jobs.lever.co', $response->json('jobs.1.company'));
    }

    public function test_voice_transcribe_uses_groq_whisper(): void
    {
        $user = User::factory()->create();

        config([
            'ai.providers.groq.enabled' => true,
            'ai.providers.groq.api_key' => 'test-groq-key',
            'ai.providers.groq.whisper_model' => 'whisper-large-v3-turbo',
        ]);

        Http::fake([
            'api.groq.com/openai/v1/audio/transcriptions' => Http::response([
                'text' => 'Check my latest emails from Alice.',
            ], 200),
        ]);

        $audio = \Illuminate\Http\UploadedFile::fake()->create('recording.webm', 32, 'audio/webm');

        $this->actingAs($user)
            ->postJson(route('voice.transcribe'), ['audio' => $audio])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('text', 'Check my latest emails from Alice.');
    }

    public function test_assistant_routes_image_attachments_to_gemini_and_summarizes_title(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        config([
            'ai.order' => ['groq', 'gemini'],
            'ai.providers.groq.enabled' => true,
            'ai.providers.groq.api_key' => 'test-groq-key',
            'ai.providers.gemini.enabled' => true,
            'ai.providers.gemini.api_key' => 'test-gemini-key',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push(['candidates' => [['content' => ['parts' => [['text' => 'That screenshot shows a clean dashboard.']]]]]])
                ->push(['candidates' => [['content' => ['parts' => [['text' => 'Dashboard Screenshot Review']]]]]]),
            'api.groq.com/*' => Http::response([
                'choices' => [['message' => ['content' => 'Dashboard Screenshot Review']]],
            ]),
        ]);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $image = \Illuminate\Http\UploadedFile::fake()->createWithContent('screen.png', $pngBytes);

        $response = $this->actingAs($user)
            ->post(route('assistant.messages'), [
                'message' => 'What is in this screenshot?',
                'attachments' => [$image],
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('provider', 'gemini')
            ->assertJsonPath('reply', 'That screenshot shows a clean dashboard.')
            ->assertJsonPath('conversation_title', 'Dashboard Screenshot Review');

        $this->assertCount(1, $response->json('attachments'));
        $this->assertTrue($response->json('attachments.0.is_image'));
    }

    public function test_pending_draft_can_be_edited_and_sent_directly_from_assistant(): void
    {
        $user = User::factory()->create();
        ConnectedEmail::create([
            'user_id' => $user->id,
            'email' => 'caleb@example.com',
            'access_token' => 'valid-token',
            'token_expires_at' => now()->addHour(),
            'is_active' => true,
        ]);

        $conversation = $user->conversations()->create(['title' => 'Email draft']);
        $pending = PendingAction::create([
            'type' => 'draft_reply',
            'payload' => [
                'to' => 'old@example.com',
                'subject' => 'Old subject',
                'body' => 'Old body',
            ],
            'status' => 'pending',
            'conversation_id' => $conversation->id,
        ]);

        Http::fake([
            'gmail.googleapis.com/gmail/v1/users/me/messages/send' => Http::response(['id' => 'sent-1'], 200),
        ]);

        $this->actingAs($user)
            ->postJson(route('pending-actions.approve', $pending), [
                'to' => 'alice@example.com',
                'subject' => 'Updated subject',
                'body' => 'Updated body sent from Assistant!',
                'action_mode' => 'send',
                'include_signature' => false,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'executed');

        $fresh = $pending->fresh();
        $this->assertSame('send_email', $fresh->type);
        $this->assertSame('alice@example.com', $fresh->payload['to']);
        $this->assertSame('Updated subject', $fresh->payload['subject']);
        $this->assertFalse($fresh->payload['include_signature']);
    }

    public function test_wikidata_leads_merge_into_discovery_and_leads_ui_is_cleaned_up(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertSee('Search business or email')
            ->assertDontSee('Extract from pasted link')
            ->assertDontSee('Add lead manually')
            ->assertDontSee('All statuses');

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([['lat' => '51.5074', 'lon' => '-0.1278']]),
            '*overpass*' => Http::response([
                'elements' => [
                    ['type' => 'node', 'id' => 10, 'tags' => ['name' => 'OSM Cafe', 'amenity' => 'cafe', 'email' => 'dup@cafe.test']],
                ],
            ]),
            'query.wikidata.org/*' => Http::response([
                'results' => [
                    'bindings' => [
                        [
                            'item' => ['value' => 'http://www.wikidata.org/entity/Q101'],
                            'itemLabel' => ['value' => 'Duplicate Cafe'],
                            'email' => ['value' => 'mailto:dup@cafe.test'],
                            'typeLabel' => ['value' => 'cafe'],
                        ],
                        [
                            'item' => ['value' => 'http://www.wikidata.org/entity/Q202'],
                            'itemLabel' => ['value' => 'London Studio'],
                            'email' => ['value' => 'mailto:hello@londonstudio.test'],
                            'typeLabel' => ['value' => 'design studio'],
                        ],
                    ],
                ],
            ]),
        ]);

        $this->actingAs($user)
            ->getJson(route('leads.osm.niches', ['city' => 'London', 'refresh' => 1]))
            ->assertOk()
            ->assertJsonPath('total', 2);

        $this->actingAs($user)
            ->post(route('leads.osm.import'), ['city' => 'London', 'niches' => ['design_studio']])
            ->assertRedirect();

        $this->assertDatabaseHas('leads', [
            'source' => 'wikidata',
            'osm_id' => 'Q202',
            'business_name' => 'London Studio',
            'email' => 'hello@londonstudio.test',
        ]);
    }

    public function test_jobs_search_includes_expanded_free_sources_and_duckduckgo(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'remotive.com/api/remote-jobs*' => Http::response(['jobs' => []], 200),
            'jobicy.com/api/v2/remote-jobs*' => Http::response(['jobs' => []], 200),
            'www.arbeitnow.com/api/job-board-api*' => Http::response(['data' => []], 200),
            'remoteok.com/api*' => Http::response([
                ['legal' => 'notice'],
                [
                    'position' => 'Laravel Developer',
                    'company' => 'RemoteCo',
                    'location' => 'Worldwide',
                    'url' => 'https://remoteok.com/remote-jobs/laravel-dev-1',
                    'tags' => ['laravel', 'php'],
                    'salary_min' => 90000,
                    'salary_max' => 120000,
                    'date' => '2026-12-20T00:00:00Z',
                    'description' => 'Build Laravel apps.',
                ],
            ], 200),
            'himalayas.app/jobs/api*' => Http::response([
                'jobs' => [
                    [
                        'title' => 'PHP Web Developer',
                        'companyName' => 'HimalayasCo',
                        'applicationLink' => 'https://himalayas.app/jobs/php-web-1',
                        'locationRestrictions' => [],
                        'categories' => ['Web Development'],
                        'pubDate' => 1797724800,
                        'excerpt' => 'Laravel and PHP.',
                    ],
                ],
            ], 200),
            'weworkremotely.com/remote-jobs.rss*' => Http::response(
                '<?xml version="1.0" encoding="UTF-8"?><rss><channel><item><title>Acme: Full Stack Laravel</title><link>https://weworkremotely.com/remote-jobs/acme-laravel</link><pubDate>Sun, 20 Dec 2026 10:00:00 +0000</pubDate><description>Laravel &amp; Vue</description></item></channel></rss>',
                200
            ),
            'www.workingnomads.com/api/exposed_jobs*' => Http::response([
                [
                    'title' => 'Backend Laravel Engineer',
                    'company_name' => 'NomadCorp',
                    'url' => 'https://www.workingnomads.com/jobs/backend-laravel',
                    'location' => 'Anywhere',
                    'tags' => 'laravel,php',
                    'pub_date' => '2026-12-20T12:00:00Z',
                    'description' => 'Laravel API work.',
                ],
            ], 200),
            'html.duckduckgo.com/html/*' => Http::response(
                '<div class="result"><a class="result__a" href="//duckduckgo.com/l/?uddg=https%3A%2F%2Flarajobs.com%2Fjob%2F999">Senior Laravel Job - LaraJobs</a><a class="result__snippet">Apply now for Laravel developer.</a></div>',
                200
            ),
        ]);

        $response = $this->actingAs($user)
            ->getJson(route('jobs.search', ['keywords' => 'laravel', 'remote_only' => 1, 'refresh' => 1]))
            ->assertOk()
            ->assertJsonPath('sources.remoteok', 1)
            ->assertJsonPath('sources.himalayas', 1)
            ->assertJsonPath('sources.weworkremotely', 1)
            ->assertJsonPath('sources.workingnomads', 1)
            ->assertJsonPath('sources.duckduckgo', 1)
            ->assertJsonCount(5, 'jobs');

        $urls = array_column($response->json('jobs'), 'url');
        $this->assertContains('https://larajobs.com/job/999', $urls);
    }

    public function test_leads_bulk_delete_and_jobs_ui_cleanup(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertDontSee('Paste job link (AI extract)')
            ->assertDontSee('Add job manually');

        $leadA = Lead::create(['business_name' => 'Keep Co', 'email' => 'keep@example.com', 'source' => 'osm']);
        $leadB = Lead::create(['business_name' => 'Delete One', 'email' => 'del1@example.com', 'source' => 'osm']);
        $leadC = Lead::create(['business_name' => 'Delete Two', 'email' => 'del2@example.com', 'source' => 'wikidata']);

        $this->actingAs($user)
            ->post(route('leads.bulk.destroy'), ['ids' => [$leadB->id, $leadC->id]])
            ->assertRedirect();

        $this->assertDatabaseHas('leads', ['id' => $leadA->id]);
        $this->assertDatabaseMissing('leads', ['id' => $leadB->id]);
        $this->assertDatabaseMissing('leads', ['id' => $leadC->id]);
    }

    public function test_cron_route_validates_token_and_runs_commands(): void
    {
        config(['services.cron.token' => '']);
        $this->get('/cron/any-token')->assertNotFound();

        config(['services.cron.token' => 'super-secret-cron-token']);
        $this->get('/cron/wrong-token')->assertNotFound();

        Http::fake(['*' => Http::response('', 200)]);

        $this->get('/cron/super-secret-cron-token')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('replies_exit', 0)
            ->assertJsonPath('followups_exit', 0);
    }

    public function test_job_search_location_filter_keeps_worldwide_and_africa_for_african_country(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'remotive.com/api/remote-jobs*' => Http::response([
                'jobs' => [
                    ['title' => 'Laravel Worldwide', 'company_name' => 'A', 'candidate_required_location' => 'Worldwide', 'url' => 'https://example.com/1', 'publication_date' => '2026-12-20'],
                    ['title' => 'Laravel Anywhere', 'company_name' => 'B', 'candidate_required_location' => 'Anywhere', 'url' => 'https://example.com/2', 'publication_date' => '2026-12-20'],
                    ['title' => 'Laravel Global', 'company_name' => 'C', 'candidate_required_location' => 'Global', 'url' => 'https://example.com/3', 'publication_date' => '2026-12-20'],
                    ['title' => 'Laravel Africa', 'company_name' => 'D', 'candidate_required_location' => 'Africa', 'url' => 'https://example.com/4', 'publication_date' => '2026-12-20'],
                    ['title' => 'Laravel EMEA', 'company_name' => 'E', 'candidate_required_location' => 'EMEA', 'url' => 'https://example.com/5', 'publication_date' => '2026-12-20'],
                    ['title' => 'Laravel USA Only', 'company_name' => 'F', 'candidate_required_location' => 'USA only', 'url' => 'https://example.com/6', 'publication_date' => '2026-12-20'],
                ],
            ], 200),
            '*' => Http::response('', 200),
        ]);

        $response = $this->actingAs($user)
            ->getJson(route('jobs.search', ['keywords' => 'laravel', 'location' => 'Nigeria', 'remote_only' => 1, 'refresh' => 1]))
            ->assertOk()
            ->assertJsonCount(5, 'jobs');

        $titles = array_column($response->json('jobs'), 'title');
        $this->assertContains('Laravel Worldwide', $titles);
        $this->assertContains('Laravel Anywhere', $titles);
        $this->assertContains('Laravel Global', $titles);
        $this->assertContains('Laravel Africa', $titles);
        $this->assertContains('Laravel EMEA', $titles);
        $this->assertNotContains('Laravel USA Only', $titles);
    }

    public function test_check_replies_detects_real_reply_and_updates_lead_reminders_and_pending_followups(): void
    {
        $user = User::factory()->create();
        $account = ConnectedEmail::create([
            'user_id' => $user->id,
            'email' => 'caleb@example.com',
            'access_token' => 'valid-token',
            'token_expires_at' => now()->addHour(),
            'is_active' => true,
        ]);

        $lead = Lead::create([
            'business_name' => 'Reply Bakery',
            'email' => 'owner@replybakery.test',
            'status' => 'messaged',
            'source' => 'osm',
        ]);

        OutreachLog::create([
            'lead_id' => $lead->id,
            'connected_email_id' => $account->id,
            'direction' => 'outbound',
            'subject' => 'Website idea',
            'body' => 'Hello!',
            'sent_at' => now()->subDay(),
            'gmail_message_id' => 'msg-out-1',
            'thread_id' => 'thread-reply-1',
        ]);

        $reminder = Reminder::create([
            'lead_id' => $lead->id,
            'due_at' => now()->addDay(),
            'type' => 'follow_up',
            'status' => 'waiting',
        ]);

        $pendingFollowup = PendingAction::create([
            'type' => 'send_followup',
            'status' => 'pending',
            'payload' => ['lead_id' => $lead->id, 'reminder_id' => $reminder->id, 'to' => $lead->email, 'subject' => 'Follow up', 'body' => 'Checking in'],
        ]);

        Http::fake([
            'gmail.googleapis.com/gmail/v1/users/me/threads/thread-reply-1*' => Http::response([
                'messages' => [
                    ['id' => 'msg-out-1', 'payload' => ['headers' => [['name' => 'From', 'value' => 'caleb@example.com']]]],
                    ['id' => 'msg-in-2', 'payload' => ['headers' => [['name' => 'From', 'value' => 'Owner <owner@replybakery.test>']]]],
                ],
            ], 200),
        ]);

        $this->artisan('app:check-replies')->assertSuccessful();

        $this->assertSame('replied', $lead->fresh()->status);
        $this->assertSame('done', $reminder->fresh()->status);
        $this->assertSame('rejected', $pendingFollowup->fresh()->status);
    }

    public function test_check_replies_ignores_auto_replies(): void
    {
        $user = User::factory()->create();
        $account = ConnectedEmail::create([
            'user_id' => $user->id,
            'email' => 'caleb@example.com',
            'access_token' => 'valid-token',
            'token_expires_at' => now()->addHour(),
            'is_active' => true,
        ]);

        $lead = Lead::create([
            'business_name' => 'Auto Clinic',
            'email' => 'hi@autoclinic.test',
            'status' => 'messaged',
            'source' => 'osm',
        ]);

        OutreachLog::create([
            'lead_id' => $lead->id,
            'connected_email_id' => $account->id,
            'direction' => 'outbound',
            'subject' => 'Website idea',
            'body' => 'Hello!',
            'sent_at' => now()->subDay(),
            'gmail_message_id' => 'msg-out-auto',
            'thread_id' => 'thread-auto-1',
        ]);

        $reminder = Reminder::create([
            'lead_id' => $lead->id,
            'due_at' => now()->addDay(),
            'type' => 'follow_up',
            'status' => 'waiting',
        ]);

        Http::fake([
            'gmail.googleapis.com/gmail/v1/users/me/threads/thread-auto-1*' => Http::response([
                'messages' => [
                    ['id' => 'msg-out-auto', 'payload' => ['headers' => [['name' => 'From', 'value' => 'caleb@example.com']]]],
                    ['id' => 'msg-ooo', 'payload' => ['headers' => [
                        ['name' => 'From', 'value' => 'hi@autoclinic.test'],
                        ['name' => 'Auto-Submitted', 'value' => 'auto-replied'],
                    ]]],
                ],
            ], 200),
        ]);

        $this->artisan('app:check-replies')->assertSuccessful();

        $this->assertSame('messaged', $lead->fresh()->status);
        $this->assertSame('waiting', $reminder->fresh()->status);
    }

    public function test_check_replies_handles_bounces_without_marking_replied(): void
    {
        $user = User::factory()->create();
        $account = ConnectedEmail::create([
            'user_id' => $user->id,
            'email' => 'caleb@example.com',
            'access_token' => 'valid-token',
            'token_expires_at' => now()->addHour(),
            'is_active' => true,
        ]);

        $lead = Lead::create([
            'business_name' => 'Bounce Salon',
            'email' => 'dead@bouncesalon.test',
            'status' => 'messaged',
            'source' => 'osm',
        ]);

        OutreachLog::create([
            'lead_id' => $lead->id,
            'connected_email_id' => $account->id,
            'direction' => 'outbound',
            'subject' => 'Website idea',
            'body' => 'Hello!',
            'sent_at' => now()->subDay(),
            'gmail_message_id' => 'msg-out-bounce',
            'thread_id' => 'thread-bounce-1',
        ]);

        $reminder = Reminder::create([
            'lead_id' => $lead->id,
            'due_at' => now()->addDay(),
            'type' => 'follow_up',
            'status' => 'waiting',
        ]);

        Http::fake([
            'gmail.googleapis.com/gmail/v1/users/me/threads/thread-bounce-1*' => Http::response([
                'messages' => [
                    ['id' => 'msg-out-bounce', 'payload' => ['headers' => [['name' => 'From', 'value' => 'caleb@example.com']]]],
                    ['id' => 'msg-dsn', 'payload' => ['headers' => [['name' => 'From', 'value' => 'Mail Delivery Subsystem <mailer-daemon@googlemail.com>']]]],
                ],
            ], 200),
        ]);

        $this->artisan('app:check-replies')->assertSuccessful();

        $freshLead = $lead->fresh();
        $this->assertSame('messaged', $freshLead->status);
        $this->assertStringContainsString('Bounce detected', (string) $freshLead->notes);
        $this->assertSame('cancelled', $reminder->fresh()->status);
    }

    public function test_no_followup_after_reply_and_sending_email_preserves_replied_status(): void
    {
        $user = User::factory()->create();
        $account = ConnectedEmail::create([
            'user_id' => $user->id,
            'email' => 'caleb@example.com',
            'access_token' => 'valid-token',
            'token_expires_at' => now()->addHour(),
            'is_active' => true,
        ]);

        $repliedLead = Lead::create([
            'business_name' => 'Already Replied Co',
            'email' => 'owner@replied.test',
            'status' => 'replied',
            'source' => 'osm',
        ]);

        $dueReminder = Reminder::create([
            'lead_id' => $repliedLead->id,
            'due_at' => now()->subHour(),
            'type' => 'follow_up',
            'status' => 'waiting',
        ]);

        // ProcessFollowups must skip replied/closed leads
        $this->artisan('app:process-followups')->assertSuccessful();
        $this->assertSame('waiting', $dueReminder->fresh()->status);
        $this->assertDatabaseCount('pending_actions', 0);

        // Approving a queued send_followup for a lead that has since replied must not send it
        $pendingFollowup = PendingAction::create([
            'type' => 'send_followup',
            'status' => 'pending',
            'payload' => [
                'lead_id' => $repliedLead->id,
                'reminder_id' => $dueReminder->id,
                'to' => $repliedLead->email,
                'subject' => 'Follow up',
                'body' => 'Checking in',
            ],
        ]);

        Http::fake([
            'gmail.googleapis.com/gmail/v1/users/me/messages/send' => Http::response(['id' => 'should-not-send'], 200),
        ]);

        $this->actingAs($user)
            ->postJson(route('pending-actions.approve', $pendingFollowup))
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        $this->assertSame('rejected', $pendingFollowup->fresh()->status);
        $this->assertSame(0, Http::recorded()->count());

        // Sending a regular email to a replied lead must never revert status back to messaged
        $manualEmail = PendingAction::create([
            'type' => 'send_email',
            'status' => 'pending',
            'payload' => [
                'lead_id' => $repliedLead->id,
                'to' => $repliedLead->email,
                'subject' => 'Thanks!',
                'body' => 'Appreciate your reply!',
            ],
        ]);

        $this->actingAs($user)
            ->postJson(route('pending-actions.approve', $manualEmail))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertSame('replied', $repliedLead->fresh()->status);
    }
}
