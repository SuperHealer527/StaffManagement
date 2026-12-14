<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_authenticated_employee_sees_the_exact_client_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        Event::factory()->create(['name' => '秋季健康フェア', 'event_date' => today()->addWeek()]);
        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertSee('ホーム')
            ->assertSee('秋季健康フェア')
            ->assertSee('人数不足のイベント');
    }

    public function test_dashboard_renders_the_client_confirmation_sections_without_lazy_loading(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $this->actingAs($employee)->get('/dashboard')
            ->assertOk()
            ->assertSee('当日確認が済んでいない人')
            ->assertSee('7日前確認が済んでいない人')
            ->assertSee('回答が来ていない依頼');
    }

    public function test_dashboard_shortages_exclude_draft_cancelled_and_completed_events(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        Event::factory()->create(['name' => '表示対象の不足イベント', 'status' => 'recruiting']);
        Event::factory()->create(['name' => '下書き不足イベント', 'status' => 'draft']);
        Event::factory()->create(['name' => '中止不足イベント', 'status' => 'cancelled']);
        Event::factory()->create(['name' => '完了不足イベント', 'status' => 'completed']);

        $this->actingAs($employee)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('表示対象の不足イベント')
            ->assertDontSee('下書き不足イベント')
            ->assertDontSee('中止不足イベント')
            ->assertDontSee('完了不足イベント');
    }

    public function test_dashboard_shows_pending_request_elapsed_time_in_hours(): void
    {
        $this->travelTo('2026-11-26 12:00:00');
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        Assignment::factory()->create([
            'status' => 'requested',
            'requested_at' => now()->subHours(5),
        ]);

        $this->actingAs($employee)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('5時間')
            ->assertSee('送信失敗・折り返し待ち・3日以上未回答');
    }

    public function test_dashboard_notice_counts_only_accepted_assignments_waiting_for_confirmation(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $upcomingEvent = Event::factory()->create(['event_date' => today()->addWeek(), 'status' => 'recruiting']);
        $cancelledEvent = Event::factory()->create(['event_date' => today()->addWeek(), 'status' => 'cancelled']);
        $pastEvent = Event::factory()->create(['event_date' => today()->subDay(), 'status' => 'recruiting']);

        Assignment::factory()->create(['event_id' => $upcomingEvent->id, 'status' => 'accepted']);
        Assignment::factory()->create(['event_id' => $upcomingEvent->id, 'status' => 'confirmed']);
        Assignment::factory()->create(['event_id' => $cancelledEvent->id, 'status' => 'accepted']);
        Assignment::factory()->create(['event_id' => $pastEvent->id, 'status' => 'accepted']);

        $this->actingAs($employee)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('確定待ちが1件あります')
            ->assertSee(route('events.index'), false);
    }

    public function test_unknown_screen_returns_not_found(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)->get('/screens/not-real')->assertNotFound();
    }

    public function test_all_client_screen_routes_render(): void
    {
        $this->seed();
        $user = User::query()->where('email', 'admin@staffmanagement.test')->firstOrFail();
        $screens = ['staff-home', 'semi-home', 'assignments', 'event-form', 'event-copy', 'event-detail', 'assignment-response', 'attendance-confirmed', 'report-submit', 'payments', 'profit-loss', 'payment-statement', 'profile', 'reports', 'clients', 'client-detail', 'events', 'staff', 'staff-detail', 'shortages', 'accounts', 'notifications', 'my-requests', 'first-password', 'mobile-areas', 'sales-home', 'proposal-board', 'meeting-history', 'interviews', 'interview-select', 'phone-log', 'line-connect', 'temporary-bank'];

        foreach ($screens as $screen) {
            $this->actingAs($user)->get('/screens/'.$screen)->assertOk();
        }
    }
}
