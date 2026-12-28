<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Client;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_employee_creates_event_with_report_invoice_and_expense_data(): void
    {
        Storage::fake('local');
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $client = Client::factory()->create();

        $response = $this->actingAs($employee)->post(route('events.store'), [
            ...$this->validEventData($client),
            'items' => ['lunch', 'other'],
            'other_item' => '筆記用具',
            'emergency_contacts' => ['line' => true, 'employee_id' => $employee->id, 'leader' => true],
            'report_questions' => [[
                'type' => 'select',
                'question' => '無事終了しましたか？',
                'options' => ['はい', '報告事項あり'],
            ]],
            'invoice_items' => [['type' => 'work', 'memo' => '運営費', 'amount' => 50000]],
            'expenses' => [[
                'type' => 'supplies',
                'memo' => '名札',
                'amount' => 1000,
                'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
            ]],
        ]);

        $event = Event::query()->where('name', '機能テストイベント')->firstOrFail();
        $response->assertRedirect(route('events.edit', $event));
        $this->assertContains('other:筆記用具', $event->items);
        $this->assertDatabaseHas('report_questions', ['event_id' => $event->id, 'question' => '無事終了しましたか？']);
        $this->assertDatabaseHas('invoice_items', ['event_id' => $event->id, 'amount' => 50000]);
        $expense = $event->expenses()->firstOrFail();
        Storage::disk('local')->assertExists($expense->receipt_path);
    }

    public function test_event_list_filters_keyword_status_and_shortage(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $client = Client::factory()->create();
        $shortEvent = Event::factory()->create([
            'client_id' => $client->id,
            'name' => '不足対象イベント',
            'event_date' => today(),
            'required_staff' => 2,
            'status' => 'recruiting',
        ]);
        Assignment::factory()->create(['event_id' => $shortEvent->id, 'status' => 'confirmed']);
        Event::factory()->create([
            'client_id' => $client->id,
            'name' => '表示対象外イベント',
            'event_date' => today(),
            'required_staff' => 1,
            'status' => 'confirmed',
        ]);

        $this->actingAs($employee)->get(route('events.index', [
            'period' => 'today',
            'q' => '不足対象',
            'status' => 'recruiting',
            'shortage' => 1,
        ]))->assertOk()->assertSee('不足対象イベント')->assertDontSee('表示対象外イベント');
    }

    public function test_event_list_shows_all_upcoming_events_by_default(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $client = Client::factory()->create();
        $nextMonthEvent = Event::factory()->create([
            'client_id' => $client->id,
            'name' => '翌月以降のイベント',
            'event_date' => today()->addMonths(2),
            'status' => 'recruiting',
        ]);
        Event::factory()->create([
            'client_id' => $client->id,
            'name' => '過去のイベント',
            'event_date' => today()->subDay(),
            'status' => 'recruiting',
        ]);

        $this->actingAs($employee)->get(route('events.index'))
            ->assertOk()
            ->assertSee($nextMonthEvent->name)
            ->assertDontSee('過去のイベント')
            ->assertSee('今後すべて');
    }

    public function test_event_list_can_search_past_events_and_links_to_duplication(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $pastEvent = Event::factory()->create([
            'name' => '過去の複製対象イベント',
            'event_date' => today()->subMonth(),
            'status' => 'completed',
        ]);
        Event::factory()->create([
            'name' => '今後のイベント',
            'event_date' => today()->addMonth(),
            'status' => 'recruiting',
        ]);

        $this->actingAs($employee)->get(route('events.index', ['period' => 'past']))
            ->assertOk()
            ->assertSee('過去の複製対象イベント')
            ->assertDontSee('今後のイベント')
            ->assertSee('複製')
            ->assertSeeInOrder(['アサイン', '複製'])
            ->assertSee(route('events.copy', $pastEvent), false);
    }

    public function test_event_create_page_selects_client_from_query_string(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $selectedClient = Client::factory()->create([
            'name' => '選択済み依頼先',
            'proposal_status' => 'won',
        ]);
        Client::factory()->create(['name' => '別の依頼先']);

        $response = $this->actingAs($employee)->get(route('events.create', ['client_id' => $selectedClient->id]));

        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '/<option value="'.$selectedClient->id.'"[^>]*selected>'.$selectedClient->name.'<\/option>/',
            $response->getContent(),
        );
    }

    public function test_event_create_page_uses_requested_defaults_and_item_layout(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        Client::factory()->create(['proposal_status' => 'won']);

        $response = $this->actingAs($employee)->get(route('events.create'));

        $response->assertOk()
            ->assertSee("name='report_required' value='0' checked", false)
            ->assertDontSee("name='report_required' value='1' checked", false)
            ->assertSee('name="emergency_contacts[line]" value="1" type="checkbox" checked', false)
            ->assertSee("class='layout-131 event-items-standard'", false)
            ->assertSee("class='space-016 event-item-other'", false);
    }

    public function test_event_edit_page_keeps_saved_report_and_emergency_contact_values(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $event = Event::factory()->create([
            'report_required' => true,
            'emergency_contacts' => ['line' => false],
        ]);

        $response = $this->actingAs($employee)->get(route('events.edit', $event));

        $response->assertOk()
            ->assertSee("name='report_required' value='1' checked", false)
            ->assertDontSee('name="emergency_contacts[line]" value="1" type="checkbox" checked', false);
    }

    public function test_employee_duplicates_event_for_multiple_dates_without_assignments(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $event = Event::factory()->create(['created_by' => $employee->id]);
        $event->reportQuestions()->create(['type' => 'text', 'question' => '報告内容', 'display_order' => 0]);
        Assignment::factory()->create(['event_id' => $event->id]);

        $this->actingAs($employee)->post(route('events.duplicate', $event), [
            'dates' => ['2026-12-01', '2026-12-08'],
            'status' => 'draft',
            'copy_name' => 1,
            'copy_schedule' => 1,
            'copy_location' => 1,
            'copy_details' => 1,
            'copy_report' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $duplicates = Event::query()->where('id', '!=', $event->id)->get();
        $this->assertCount(2, $duplicates);
        $this->assertEqualsCanonicalizing(['2026-12-01', '2026-12-08'], $duplicates->map(fn (Event $duplicate) => $duplicate->event_date->format('Y-m-d'))->all());
        foreach ($duplicates as $duplicate) {
            $this->assertSame(0, $duplicate->assignments()->count());
            $this->assertSame(1, $duplicate->reportQuestions()->count());
        }
    }

    public function test_cancelling_event_cancels_active_assignments_and_creates_notifications(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $event = Event::factory()->create(['status' => 'recruiting']);
        $assignment = Assignment::factory()->create(['event_id' => $event->id, 'status' => 'confirmed']);

        $this->actingAs($employee)->post(route('events.cancel', $event), ['confirmation' => '1'])
            ->assertRedirect(route('events.show', $event));

        $this->assertDatabaseHas('events', ['id' => $event->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $assignment->user_id,
            'type' => 'event_cancelled',
        ]);
    }

    public function test_event_edit_page_renders_database_values_and_real_nested_form_controls(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $event = Event::factory()->create([
            'created_by' => $employee->id,
            'name' => 'DB表示イベント',
            'details' => 'DBから表示する詳細',
        ]);
        $event->reportQuestions()->create(['type' => 'text', 'question' => 'DB設問', 'display_order' => 0]);
        $event->invoiceItems()->create(['type' => 'work', 'memo' => 'DB請求', 'amount' => 10000]);
        $event->expenses()->create(['type' => 'supplies', 'memo' => '備品', 'amount' => 1000]);
        Assignment::factory()->create([
            'event_id' => $event->id,
            'status' => 'confirmed',
            'fee' => 12000,
            'transportation' => 800,
            'reimbursement' => 500,
            'withholding_tax' => 1000,
        ]);

        $this->actingAs($employee)->get(route('events.edit', $event))
            ->assertOk()
            ->assertSee('DB表示イベント')
            ->assertSee('DBから表示する詳細')
            ->assertSee('DB設問')
            ->assertSee('name="report_questions[0][question]"', false)
            ->assertSee('name="invoice_items[0][amount]"', false)
            ->assertSeeInOrder(['売上', '金額(円)', '項目', 'メモ'])
            ->assertSeeInOrder(['報酬・経費', '報酬', '交通費', '立替', '源泉税', 'その他経費'])
            ->assertSee('¥12,000')
            ->assertSee('¥1,000')
            ->assertSee('data-cancel-event-url', false);
    }

    public function test_expense_receipt_is_private_to_employee(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('expense-receipts/private.pdf', 'receipt');
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $semiEmployee = User::factory()->create(['role' => 'semi_employee', 'account_status' => 'active']);
        $event = Event::factory()->create(['created_by' => $employee->id]);
        $expense = $event->expenses()->create([
            'type' => 'supplies',
            'amount' => 1000,
            'receipt_path' => 'expense-receipts/private.pdf',
        ]);

        $this->actingAs($employee)->get(route('events.expenses.receipt', [$event, $expense]))->assertOk();
        $this->actingAs($semiEmployee)->get(route('events.expenses.receipt', [$event, $expense]))->assertForbidden();
    }

    public function test_staff_can_view_only_events_assigned_to_them(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'account_status' => 'active']);
        $assignedEvent = Event::factory()->create(['name' => '本人のイベント']);
        $otherEvent = Event::factory()->create(['name' => '他人のイベント']);
        Assignment::factory()->create(['event_id' => $assignedEvent->id, 'user_id' => $staff->id]);

        $this->actingAs($staff)->get(route('events.show', $assignedEvent))
            ->assertOk()
            ->assertSee('本人のイベント')
            ->assertDontSee('アサインを開く');
        $this->actingAs($staff)->get(route('events.show', $otherEvent))->assertForbidden();
    }

    public function test_event_name_is_required_and_business_name_is_optional(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'account_status' => 'active']);
        $client = Client::factory()->create(['business_names' => []]);
        $values = $this->validEventData($client);
        $values['business_name'] = '';
        $values['name'] = '';

        $this->actingAs($employee)->post(route('events.store'), $values)
            ->assertSessionHasErrors('name')
            ->assertSessionDoesntHaveErrors('business_name');

        $values['name'] = '必須イベント名';
        $this->actingAs($employee)->post(route('events.store'), $values)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('events', [
            'client_id' => $client->id,
            'name' => '必須イベント名',
            'business_name' => null,
        ]);
    }

    /** @return array<string, mixed> */
    private function validEventData(Client $client): array
    {
        $client->update(['business_names' => ['地域事業']]);

        return [
            'client_id' => $client->id,
            'business_name' => '地域事業',
            'name' => '機能テストイベント',
            'event_date' => '2026-12-20',
            'meeting_time' => '08:30',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'dismissal_time' => '17:30',
            'required_staff' => 5,
            'status' => 'recruiting',
            'report_required' => true,
        ];
    }
}
