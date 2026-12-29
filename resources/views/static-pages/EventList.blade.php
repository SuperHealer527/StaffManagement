<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>イベント一覧</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;500;700&display=swap" rel="stylesheet">
  @vite(['resources/css/static-design.css', 'resources/js/static-design.js'])
</head>
<body class="page page--eventlist" data-static-screen="EventList">
    <div class="app-root">
      <div class="screen">
        <div class="layout-061">
          <div class="layout-002">
            <nav aria-label="エリア切り替え" class="layout-003">
              <div aria-hidden="true" class="layout-004">HC</div>
              <a href="#" aria-current="page" class="layout-005"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"></rect><line x1="3" y1="10" x2="21" y2="10"></line><line x1="8" y1="3" x2="8" y2="7"></line><line x1="16" y1="3" x2="16" y2="7"></line></svg><span class="text-001">事業</span></a><a href="SalesHome.dc.html" class="layout-006"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 17 9 11 13 15 21 7"></polyline><polyline points="14 7 21 7 21 14"></polyline></svg><span class="text-001">営業</span></a><a href="Coaching.dc.html" class="layout-006"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H9l-4 3v-3a2 2 0 0 1-2-2z"></path><path d="M19 9a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2v3l-4-3h-3"></path></svg><span class="text-001">面談</span></a><a href="PhoneLog.dc.html" class="layout-006"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"></rect><rect x="9" y="2" width="6" height="4" rx="1"></rect><line x1="9" y1="11" x2="15" y2="11"></line><line x1="9" y1="15" x2="15" y2="15"></line></svg><span class="text-001">総務</span></a><a href="PayManage.dc.html" class="layout-006"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 4l5 7 5-7"></path><line x1="12" y1="11" x2="12" y2="20"></line><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg><span class="text-001">会計</span></a>
              <div class="layout-007"><a href="Accounts.dc.html" class="layout-006"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="7" x2="20" y2="7"></line><circle cx="9" cy="7" r="2.2" fill="#16213A"></circle><line x1="4" y1="17" x2="20" y2="17"></line><circle cx="15" cy="17" r="2.2" fill="#16213A"></circle></svg><span class="text-001">設定</span></a></div>
            </nav>
            <nav aria-label="メインメニュー" class="layout-008">
              <div class="space-001">
                <div class="text-002">HIKARAS 業務管理システム</div>
                <div class="text-003">事業(イベント運営)</div>
              </div>
              <a href="Main.dc.html" class="layout-010"><span>ホーム</span></a><a href="#" aria-current="page" class="layout-009"><span>イベント</span></a><a href="Assign.dc.html" class="layout-010"><span>アサイン</span></a><a href="Shortage.dc.html" class="layout-010"><span>人数不足一覧</span></a><a href="ReportView.dc.html" class="layout-010"><span>報告書</span></a><a href="StaffList.dc.html" class="layout-010"><span>スタッフ</span></a><a href="Clients.dc.html" class="layout-010"><span>依頼先</span><span class="surface-001">共通</span></a><a href="{{ route('profile.edit') }}" aria-label="自分への依頼・支払明細・マイプロフィールを開く" class="layout-011"><span>{{ auth()->user()->name }}({{ auth()->user()->isEmployee() ? '社員' : '準社員' }})</span><span class="text-004">自分のページを開く ›</span></a></nav>
          </div>
          <main class="space-005">
            <div class="layout-040">
              <div class="layout-013">
                <div>
                  <h1 class="text-044">イベント</h1>
                  <div class="text-060">今後分は日付の近い順、過去分は新しい順です。社員は一覧から編集・アサイン・複製ができます。</div>
                </div>
                @if (auth()->user()->isEmployee())<a href="{{ route('events.create') }}" class="surface-021">+ イベントを登録</a>@endif</div>
              <form method="GET" action="{{ route('events.index') }}" aria-label="絞り込み" class="layout-151" data-auto-filter-form>
                @php
                  $selectedPeriod = request('period', 'upcoming');
                  $selectedStatus = $selectedStatus ?? request('status', $selectedPeriod === 'past' ? 'all' : 'active');
                @endphp
                <div role="group" aria-label="期間" class="layout-152"><span class="text-147">期間</span>@foreach (['upcoming' => '今後すべて', 'past' => '過去', 'today' => '今日', 'week' => '今週', 'month' => '今月', 'next_month' => '来月', 'custom' => '日付を指定'] as $value => $label)<button type="submit" name="period" value="{{ $value }}" data-period-default-status="{{ $value === 'past' ? 'all' : 'active' }}" aria-pressed="{{ $selectedPeriod === $value ? 'true' : 'false' }}" class="{{ $selectedPeriod === $value ? 'control-009' : 'control-008' }}"><span>{{ $label }}</span></button>@endforeach</div>
                <div class="layout-071">
                  <div class="layout-051"><label for="el-q" class="text-002">キーワード</label><input id="el-q" name="q" value="{{ request('q') }}" type="search" placeholder="イベント名・事業名で探す" class="text-071"></div>
                  <div class="layout-051"><label for="el-client" class="text-002">依頼先</label><select id="el-client" name="client_id" class="surface-017"><option value="">すべて</option>@foreach ($clients as $clientOption)<option value="{{ $clientOption->id }}" @selected((string) request('client_id') === (string) $clientOption->id)>{{ $clientOption->name }}</option>@endforeach</select></div>
                  <div class="layout-051"><label for="el-status" class="text-002">状況</label><select id="el-status" name="status" class="surface-017">@foreach (['active' => '中止・実施済み以外', 'draft' => '下書き', 'recruiting' => '募集中', 'confirmed' => '確定', 'completed' => '実施済み', 'cancelled' => '中止', 'all' => 'すべて'] as $value => $label)<option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>@endforeach</select></div>
                  <label class="control-010"><input type="checkbox" name="shortage" value="1" @checked(request()->boolean('shortage')) class="space-006">人数不足のイベントだけ</label>@if ($selectedPeriod === 'custom')<input name="from" type="date" value="{{ request('from', today()->format('Y-m-d')) }}" class="text-071"><input name="to" type="date" value="{{ request('to', today()->format('Y-m-d')) }}" class="text-071">@endif</div>
              </form>
              <section aria-labelledby="el-list" class="surface-006">
                <h2 id="el-list" class="text-020"><span>{{ method_exists($events, 'total') ? $events->total() : $events->count() }}</span>件</h2>
                <div class="utility-001">
                  <table class="text-148">
                    <colgroup><col class="event-list__status-column"><col class="event-list__staffing-column"><col class="event-list__schedule-column"><col class="event-list__event-column"><col class="event-list__assignee-column"><col class="event-list__report-column"><col class="event-list__actions-column"></colgroup>
                    <thead>
                       <tr class="text-023"><th class="cell-009 event-list__status-heading">状況</th><th class="cell-048 event-list__staffing-heading">承諾 / 必要</th><th class="cell-002 event-list__schedule-heading">実施日・時間</th><th class="cell-002 event-list__event-heading">イベント</th><th class="cell-002 event-list__assignee-heading">担当者</th><th class="cell-002 event-list__report-heading">報告書</th><th class="cell-020 event-list__actions-heading">操作</th></tr>
                    </thead>
                    <tbody>
                      @php $eventStatusLabels = ['draft' => '下書き', 'recruiting' => '募集中', 'confirmed' => '確定', 'completed' => '実施済み', 'cancelled' => '中止']; $eventStatusClasses = ['draft' => 'surface-079', 'recruiting' => 'surface-077', 'confirmed' => 'surface-078', 'completed' => 'surface-080', 'cancelled' => 'surface-081']; @endphp
                      @forelse ($events as $listedEvent)
                        @php $confirmedCount = $listedEvent->confirmed_count ?? $listedEvent->assignments->whereIn('status', \App\Models\Assignment::STAFFING_STATUSES)->count(); $shortageCount = max(0, $listedEvent->required_staff - $confirmedCount); @endphp
                         @php $assigneeNames = $listedEvent->assignments->whereIn('status', \App\Models\Assignment::STAFFING_STATUSES)->pluck('user.name')->filter()->unique()->values(); @endphp
                         <tr><td class="cell-049 event-list__status-cell"><span class="{{ $eventStatusClasses[$listedEvent->status] ?? 'surface-079' }}"><span>{{ $eventStatusLabels[$listedEvent->status] ?? $listedEvent->status }}</span></span></td><td class="cell-021 event-list__staffing-cell"><div class="text-067"><span>{{ $confirmedCount }} / {{ $listedEvent->required_staff }}人</span></div>@if ($shortageCount > 0 && ! in_array($listedEvent->status, ['draft', 'cancelled', 'completed'], true))<div class="text-149"><span>あと{{ $shortageCount }}人</span></div>@endif</td><td class="cell-022 event-list__schedule-cell"><div class="text-015"><span>{{ $listedEvent->event_date->isoFormat('M/D(ddd)') }}　集合{{ substr($listedEvent->meeting_time, 0, 5) }}</span></div><div class="text-018"><span>開始{{ substr($listedEvent->start_time, 0, 5) }}～解散{{ substr($listedEvent->dismissal_time, 0, 5) }}</span></div></td><td class="cell-022 event-list__event-cell"><a href="{{ auth()->user()->isEmployee() ? route('events.edit', $listedEvent) : route('events.show', $listedEvent) }}" class="text-072"><span>{{ $listedEvent->name ?: $listedEvent->business_name }}</span></a><div class="text-018"><span>{{ $listedEvent->client->name }}</span>@if($listedEvent->business_name) / <span>{{ $listedEvent->business_name }}</span>@endif</div></td><td class="cell-050 event-list__assignee-cell">@forelse($assigneeNames as $assigneeName)<span>{{ $assigneeName }}{{ $loop->last ? '' : '、' }}</span>@if(! $loop->last)<br>@endif @empty<span>—</span>@endforelse</td><td class="cell-051 event-list__report-cell"><span class="{{ $listedEvent->report_required ? 'event-report-required' : 'event-report-not-required' }}">{{ $listedEvent->report_required ? '必要' : '不要' }}</span></td><td class="cell-023 event-list__actions-cell"><div class="event-list-actions"><a href="{{ route('events.assignments.index', $listedEvent) }}" class="text-073">アサイン</a>@if (auth()->user()->isEmployee())<a href="{{ route('events.copy', $listedEvent) }}" class="text-073">複製</a>@endif</div></td></tr>
                      @empty
                        <tr><td colspan="7" class="cell-022">条件に一致するイベントはありません。</td></tr>
                      @endforelse
                      @if (false)
                      <tr><td class="cell-049"><span class="surface-077"><span>募集中</span></span></td><td class="cell-021">
                        <div class="text-067"><span>2 / 5人</span></div>
                        <div class="text-149"><span>あと3人</span></div>
                        </td><td class="cell-022">
                        <div class="text-015"><span>10/21(水)</span></div>
                        <div class="text-018"><span>集合 8:30 〜 解散 17:30</span></div>
                        </td><td class="cell-022"><a href="EventEdit.dc.html" class="text-072"><span>秋季健康フェア</span></a>
                        <div class="text-018"><span>サンプル商事</span> / <span>地域イベント運営</span></div>
                        </td><td class="cell-050"><span>駐車場なし。公共交通機関で来場</span></td><td class="cell-051"><span>必要</span></td><td class="cell-023"><a href="Assign.dc.html" class="text-073">アサイン</a></td></tr>
                      <tr><td class="cell-049"><span class="surface-077"><span>募集中</span></span></td><td class="cell-021">
                        <div class="text-067"><span>4 / 6人</span></div>
                        <div class="text-149"><span>あと2人</span></div>
                        </td><td class="cell-022">
                        <div class="text-015"><span>10/24(土)</span></div>
                        <div class="text-018"><span>集合 7:30 〜 解散 16:00</span></div>
                        </td><td class="cell-022"><a href="EventEdit.dc.html" class="text-072"><span>ハロウィンマルシェ</span></a>
                        <div class="text-018"><span>サンプル開発</span> / <span>商業施設イベント</span></div>
                        </td><td class="cell-050"><span>搬入口は建物裏手。軍手持参</span></td><td class="cell-051"><span>必要</span></td><td class="cell-023"><a href="Assign.dc.html" class="text-073">アサイン</a></td></tr>
                      <tr><td class="cell-049"><span class="surface-078"><span>確定</span></span></td><td class="cell-021">
                        <div class="text-067"><span>6 / 6人</span></div>
                        </td><td class="cell-022">
                        <div class="text-015"><span>10/25(日)</span></div>
                        <div class="text-018"><span>集合 9:00 〜 解散 15:00</span></div>
                        </td><td class="cell-022"><a href="EventEdit.dc.html" class="text-072"><span>体力測定会</span></a>
                        <div class="text-018"><span>サンプル市</span> / <span>健康づくり事業</span></div>
                        </td><td class="cell-050"><span>雨天時は屋内会場に変更</span></td><td class="cell-051"><span>必要</span></td><td class="cell-023"><a href="Assign.dc.html" class="text-073">アサイン</a></td></tr>
                      <tr><td class="cell-049"><span class="surface-077"><span>募集中</span></span></td><td class="cell-021">
                        <div class="text-067"><span>7 / 8人</span></div>
                        <div class="text-149"><span>あと1人</span></div>
                        </td><td class="cell-022">
                        <div class="text-015"><span>10/31(土)</span></div>
                        <div class="text-018"><span>集合 6:30 〜 解散 13:00</span></div>
                        </td><td class="cell-022"><a href="EventEdit.dc.html" class="text-072"><span>市民マラソン</span></a>
                        <div class="text-018"><span>サンプル協会</span> / <span>スポーツ大会</span></div>
                        </td><td class="cell-050"><span>早朝集合のため前日に再確認</span></td><td class="cell-051"><span>不要</span></td><td class="cell-023"><a href="Assign.dc.html" class="text-073">アサイン</a></td></tr>
                      <tr><td class="cell-049"><span class="surface-078"><span>確定</span></span></td><td class="cell-021">
                        <div class="text-067"><span>4 / 4人</span></div>
                        </td><td class="cell-022">
                        <div class="text-015"><span>11/3(火)</span></div>
                        <div class="text-018"><span>集合 9:00 〜 解散 17:00</span></div>
                        </td><td class="cell-022"><a href="EventEdit.dc.html" class="text-072"><span>文化祭</span></a>
                        <div class="text-018"><span>サンプル町会</span> / <span>文化祭</span></div>
                        </td><td class="cell-050"><span>—</span></td><td class="cell-051"><span>不要</span></td><td class="cell-023"><a href="Assign.dc.html" class="text-073">アサイン</a></td></tr>
                      <tr><td class="cell-049"><span class="surface-077"><span>募集中</span></span></td><td class="cell-021">
                        <div class="text-067"><span>0 / 5人</span></div>
                        <div class="text-149"><span>あと5人</span></div>
                        </td><td class="cell-022">
                        <div class="text-015"><span>11/4(水)</span></div>
                        <div class="text-018"><span>集合 8:30 〜 解散 17:30</span></div>
                        </td><td class="cell-022"><a href="EventEdit.dc.html" class="text-072"><span>秋季健康フェア</span></a>
                        <div class="text-018"><span>サンプル商事</span> / <span>地域イベント運営</span></div>
                        </td><td class="cell-050"><span>—</span></td><td class="cell-051"><span>必要</span></td><td class="cell-023"><a href="Assign.dc.html" class="text-073">アサイン</a></td></tr>
                      <tr><td class="cell-049"><span class="surface-079"><span>下書き</span></span></td><td class="cell-021">
                        <div class="text-067"><span>0 / 3人</span></div>
                        </td><td class="cell-022">
                        <div class="text-015"><span>11/8(日)</span></div>
                        <div class="text-018"><span>集合 9:00 〜 解散 15:00</span></div>
                        </td><td class="cell-022"><a href="EventEdit.dc.html" class="text-072"><span>子ども食堂まつり</span></a>
                        <div class="text-018"><span>サンプル町会</span> / <span>地域交流</span></div>
                        </td><td class="cell-050"><span>時間は依頼先と調整中(下書きのため依頼はまだ送れません)</span></td><td class="cell-051"><span>不要</span></td><td class="cell-023"><a href="Assign.dc.html" class="text-073">アサイン</a></td></tr>
                      @endif
                    </tbody>
                  </table>
                </div>
              </section>
            </div>
          </main>
        </div>
      </div>
    </div>
    
    
    <x-page-utilities />
  </body>
</html>
