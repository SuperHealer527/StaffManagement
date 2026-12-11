<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Event;
use App\Models\SecureActionToken;
use App\Models\User;
use App\Services\NotificationDeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LineWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_line_postback_records_assignment_response_after_link_preview(): void
    {
        config(['services.line.channel_secret' => 'webhook-secret']);
        $assignment = Assignment::factory()->create(['status' => 'requested']);
        SecureActionToken::query()->create([
            'user_id' => $assignment->user_id,
            'actionable_type' => Assignment::class,
            'actionable_id' => $assignment->id,
            'purpose' => 'assignment_response',
            'token_hash' => hash('sha256', 'line-action-token'),
            'expires_at' => now()->addDay(),
            'opened_at' => now()->subHour(),
        ]);
        $payload = json_encode(['events' => [[
            'type' => 'postback',
            'postback' => ['data' => 'token=line-action-token&response=accepted'],
        ]]], JSON_THROW_ON_ERROR);

        $this->call('POST', '/api/webhooks/line', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_LINE_SIGNATURE' => $this->signature($payload),
        ], $payload)->assertNoContent();

        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'status' => 'accepted']);
        $this->assertDatabaseHas('audit_logs', ['auditable_id' => $assignment->id, 'action' => 'line_assignment_response']);
        $this->assertNotNull(SecureActionToken::query()->firstOrFail()->used_at);
    }

    public function test_line_unknown_response_can_be_changed_to_acceptance_later(): void
    {
        config(['services.line.channel_secret' => 'webhook-secret']);
        $assignment = Assignment::factory()->create(['status' => 'requested']);
        SecureActionToken::query()->create([
            'user_id' => $assignment->user_id,
            'actionable_type' => Assignment::class,
            'actionable_id' => $assignment->id,
            'purpose' => 'assignment_response',
            'token_hash' => hash('sha256', 'reusable-line-token'),
            'expires_at' => now()->addDay(),
        ]);

        foreach (['unknown', 'accepted'] as $response) {
            $payload = json_encode(['events' => [[
                'type' => 'postback',
                'postback' => ['data' => 'token=reusable-line-token&response='.$response],
            ]]], JSON_THROW_ON_ERROR);

            $this->call('POST', '/api/webhooks/line', [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_LINE_SIGNATURE' => $this->signature($payload),
            ], $payload)->assertNoContent();
        }

        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'status' => 'accepted']);
        $this->assertNotNull(SecureActionToken::query()->firstOrFail()->used_at);
    }

    public function test_line_push_uses_postback_buttons_for_assignment_request(): void
    {
        config([
            'services.line.channel_access_token' => 'channel-token',
        ]);
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $event = Event::factory()->create([
            'name' => 'イベント判別テスト',
            'event_date' => '2027-01-14',
        ]);
        $assignment = Assignment::factory()->create(['event_id' => $event->id]);
        $assignment->user->update([
            'notification_method' => 'line',
            'line_user_id' => 'line-user-id',
        ]);

        app(NotificationDeliveryService::class)->deliver(
            $assignment->user->fresh(),
            $assignment,
            'assignment_request',
            'お仕事のご依頼',
            'イベントのお仕事をお願いします。',
            'https://example.test/action/plain-token',
            '回答する',
        );

        Http::assertSent(function ($request): bool {
            $actions = $request['messages'][0]['template']['actions'];
            $calendarAction = $request['messages'][1]['template']['actions'][0];

            return $request['messages'][0]['type'] === 'template'
                && $actions[0]['type'] === 'postback'
                && str_contains($actions[0]['data'], 'response=accepted')
                && $actions[0]['displayText'] === '「イベント判別テスト（1/14）」を承諾します'
                && $actions[3]['type'] === 'uri'
                && $calendarAction['label'] === 'カレンダーに登録'
                && str_starts_with($calendarAction['uri'], 'https://calendar.google.com/calendar/render?')
                && str_contains(urldecode($calendarAction['uri']), 'dates=');
        });
    }

    public function test_line_acceptance_is_immediately_visible_on_admin_assignment_page(): void
    {
        config([
            'services.line.channel_secret' => 'webhook-secret',
            'services.line.channel_access_token' => 'channel-token',
        ]);
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $staff = User::factory()->create([
            'name' => 'LINE回答スタッフ',
            'role' => 'staff',
            'account_status' => 'active',
            'line_user_id' => 'line-answer-user',
        ]);
        $event = Event::factory()->create([
            'created_by' => $employee->id,
            'name' => 'LINE承諾確認イベント',
            'event_date' => '2027-01-14',
            'required_staff' => 1,
            'status' => 'recruiting',
        ]);
        $assignment = Assignment::factory()->create([
            'event_id' => $event->id,
            'user_id' => $staff->id,
            'status' => 'requested',
        ]);
        SecureActionToken::factory()->create([
            'user_id' => $staff->id,
            'actionable_type' => Assignment::class,
            'actionable_id' => $assignment->id,
            'purpose' => 'assignment_response',
            'token_hash' => hash('sha256', 'admin-reflection-token'),
            'expires_at' => now()->addDay(),
        ]);
        $payload = json_encode(['events' => [[
            'type' => 'postback',
            'replyToken' => 'reply-token',
            'source' => ['type' => 'user', 'userId' => 'line-answer-user'],
            'postback' => ['data' => 'token=admin-reflection-token&response=accepted'],
        ]]], JSON_THROW_ON_ERROR);

        $this->call('POST', '/api/webhooks/line', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_LINE_SIGNATURE' => $this->signature($payload),
        ], $payload)->assertNoContent();

        $this->actingAs($employee)->get(route('events.assignments.index', $event))
            ->assertOk()
            ->assertSee('LINE回答スタッフ')
            ->assertSee('承諾')
            ->assertSee('必要1人のうち1人が承諾または確定');
        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'status' => 'accepted']);
        $this->assertDatabaseHas('events', ['id' => $event->id, 'status' => 'recruiting']);
        Http::assertSent(fn ($request): bool => data_get($request->data(), 'messages.0.text') === '「LINE承諾確認イベント（1/14）」を「承諾」で回答しました。管理画面にも反映されています。');
    }

    public function test_superseded_line_button_explains_that_the_latest_request_must_be_used(): void
    {
        config([
            'services.line.channel_secret' => 'webhook-secret',
            'services.line.channel_access_token' => 'channel-token',
        ]);
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $event = Event::factory()->create(['name' => '再送テストイベント', 'event_date' => '2027-01-14']);
        $assignment = Assignment::factory()->create(['event_id' => $event->id, 'status' => 'requested']);
        SecureActionToken::factory()->create([
            'user_id' => $assignment->user_id,
            'actionable_type' => Assignment::class,
            'actionable_id' => $assignment->id,
            'purpose' => 'assignment_response',
            'token_hash' => hash('sha256', 'old-line-token'),
            'expires_at' => now()->addDay(),
            'used_at' => now(),
        ]);
        $payload = json_encode(['events' => [[
            'type' => 'postback',
            'replyToken' => 'reply-token',
            'postback' => ['data' => 'token=old-line-token&response=accepted'],
        ]]], JSON_THROW_ON_ERROR);

        $this->call('POST', '/api/webhooks/line', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_LINE_SIGNATURE' => $this->signature($payload),
        ], $payload)->assertNoContent();

        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'status' => 'requested']);
        Http::assertSent(fn ($request): bool => str_contains(
            (string) data_get($request->data(), 'messages.0.text'),
            '最新の依頼メッセージから回答してください。',
        ));
    }

    public function test_line_webhook_rejects_invalid_signature(): void
    {
        config(['services.line.channel_secret' => 'webhook-secret']);

        $this->withHeader('X-Line-Signature', 'invalid')
            ->postJson('/api/webhooks/line', ['events' => []])
            ->assertForbidden();
    }

    private function signature(string $payload): string
    {
        return base64_encode(hash_hmac('sha256', $payload, 'webhook-secret', true));
    }
}
