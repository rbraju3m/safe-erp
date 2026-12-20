@extends('backend.layout.master')

@php
    $tk = fn ($v) => number_format((float) $v, 2);
    $t = $summary['totals'];
    $c = $summary['byCategory'];
    $period = array_filter(['from' => $from, 'to' => $to]);
    $txn = fn (array $q) => route('admin.report.transactions', array_merge($period, $q));
    $isAdmin = Auth::user()->type == 'Admin';
    $thisMonth = [date('Y-m-01'), date('Y-m-t')];
    $last12 = [date('Y-m-01', strtotime('first day of -11 months')), date('Y-m-d')];
    $asOfLabel = $asOf ? date('d M Y', strtotime($asOf)) : 'today';
@endphp

@section('body')
    <div class="content-wrapper">
        <section class="content-header">
            <h1>
                Dashboard
                <small>{{ $periodLabel }}</small>
            </h1>
            <ol class="breadcrumb">
                <li><a href="{{ route('admin-dashboard') }}"><i class="fa fa-dashboard"></i> Home</a></li>
                <li class="active">Dashboard</li>
            </ol>
        </section>

        <section class="content dash">
            @include('backend.layout.msg')
            @if ($periodError)
                <div class="alert alert-warning">{{ $periodError }}</div>
            @endif

            {{-- PERIOD FILTER: one row above everything it controls --}}
            <div class="box box-solid dash-filter">
                <div class="box-body">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Period">
                        <a href="{{ route('admin-dashboard') }}" class="btn btn-default {{ !$from && !$to ? 'active' : '' }}">All time</a>
                        @foreach ($years as $y)
                            <a href="{{ route('admin-dashboard', ['from' => "$y-01-01", 'to' => "$y-12-31"]) }}"
                               class="btn btn-default {{ $from === "$y-01-01" && $to === "$y-12-31" ? 'active' : '' }}">{{ $y }}</a>
                        @endforeach
                        <a href="{{ route('admin-dashboard', ['from' => $last12[0], 'to' => $last12[1]]) }}"
                           class="btn btn-default {{ [$from, $to] === $last12 ? 'active' : '' }}">Last 12 months</a>
                        <a href="{{ route('admin-dashboard', ['from' => $thisMonth[0], 'to' => $thisMonth[1]]) }}"
                           class="btn btn-default {{ [$from, $to] === $thisMonth ? 'active' : '' }}">This month</a>
                    </div>
                    <form method="GET" action="{{ route('admin-dashboard') }}" class="form-inline dash-range">
                        <label for="dash-from">From</label>
                        <input id="dash-from" type="date" name="from" value="{{ $from }}" class="form-control input-sm">
                        <label for="dash-to">To</label>
                        <input id="dash-to" type="date" name="to" value="{{ $to }}" class="form-control input-sm">
                        <button type="submit" class="btn btn-sm btn-primary">Show</button>
                    </form>
                </div>
            </div>

            {{-- BALANCES (end of the period) --}}
            <h4 class="dash-section">Balances <small>as of {{ $asOfLabel }}</small></h4>
            <div class="row">
                <div class="col-md-3 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-navy"><i class="fa fa-balance-scale"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Overall Balance</span>
                            <span class="info-box-number">{{ $tk($summary['closing']) }} Tk</span>
                            <span class="dash-note">all records, every account</span>
                        </div>
                    </div>
                </div>
                @foreach ([['Current Bank Balance', 'bank', 'fa-university', 'bank accounts'], ['Cash in Hand', 'cash', 'fa-money', 'cash accounts'], ['Total Available Cash', null, 'fa-briefcase', 'bank + cash']] as [$label, $key, $icon, $note])
                    <div class="col-md-3 col-sm-6 col-xs-12">
                        <div class="info-box">
                            <span class="info-box-icon bg-blue"><i class="fa {{ $icon }}"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">{{ $label }}</span>
                                @if ($accountsReady)
                                    <span class="info-box-number">{{ $tk($key ? $balances[$key] : $balances['bank'] + $balances['cash']) }} Tk</span>
                                    <span class="dash-note">{{ $note }}</span>
                                @else
                                    <span class="info-box-number text-muted">Not set</span>
                                    <a class="dash-note" href="{{ route('admin.account.index') }}">Set opening balances</a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- FLOWS (within the period) --}}
            <h4 class="dash-section">In this period <small>{{ $periodLabel }}</small></h4>
            <div class="row">
                @foreach ([
                    ['Member Deposits', $t['memberDeposits'], 'fa-users', 'bg-aqua', ['category' => 'Member Deposits']],
                    ['Total Income', $t['totalIncome'], 'fa-arrow-down', 'bg-green', ['group' => 'income']],
                    ['Total Expenses', $t['totalExpenses'], 'fa-arrow-up', 'bg-yellow', ['group' => 'expense']],
                    ['Net Surplus', $t['netSurplus'], 'fa-line-chart', 'bg-gray', null],
                ] as [$label, $value, $icon, $bg, $q])
                    <div class="col-md-3 col-sm-6 col-xs-12">
                        <div class="info-box">
                            <span class="info-box-icon {{ $bg }}"><i class="fa {{ $icon }}"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">{{ $label }}</span>
                                <span class="info-box-number">{{ $tk($value) }} Tk</span>
                                @if ($q)
                                    <a class="dash-note" href="{{ $txn($q) }}">View transactions</a>
                                @else
                                    <span class="dash-note">income &minus; expenses</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- CHARTS --}}
            <div class="row">
                <div class="col-md-7">
                    <div class="box box-primary">
                        <div class="box-header with-border">
                            <h3 class="box-title">Income vs expenses, by {{ $series['yearly'] ? 'year' : 'month' }}</h3>
                        </div>
                        <div class="box-body">
                            <div class="dash-chart">
                                <canvas id="chart-income-expense" role="img"
                                        aria-label="Income and expenses by {{ $series['yearly'] ? 'year' : 'month' }}; the same figures are in the summary table below."></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="box box-primary">
                        <div class="box-header with-border">
                            <h3 class="box-title">Overall balance, end of each {{ $series['yearly'] ? 'year' : 'month' }}</h3>
                        </div>
                        <div class="box-body">
                            <div class="dash-chart">
                                <canvas id="chart-balance" role="img"
                                        aria-label="Overall balance at the end of each {{ $series['yearly'] ? 'year' : 'month' }}; the same figures are in the summary table below."></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                {{-- STATEMENT FOR THE PERIOD: every figure, adding up from opening to closing balance --}}
                <div class="col-md-6">
                    <div class="box box-success">
                        <div class="box-header with-border">
                            <h3 class="box-title">Statement for {{ $periodLabel }}</h3>
                        </div>
                        <div class="box-body table-responsive no-padding">
                            <table class="table table-condensed dash-statement">
                                <tr class="dash-total">
                                    <th>Opening balance</th>
                                    <td class="text-right">{{ $tk($summary['opening']) }}</td>
                                </tr>
                                <tr>
                                    <td>(+) <a href="{{ $txn(['category' => 'Member Deposits']) }}">Member deposits</a></td>
                                    <td class="text-right">{{ $tk($c['Member Deposits']) }}</td>
                                </tr>

                                <tr class="dash-group"><th colspan="2">Income</th></tr>
                                @foreach (['Bank Interest' => 'Bank profit (interest)', 'Investment Return' => 'Investment returns', 'Other Income' => 'Other income', 'Registration Fees' => 'Registration fees', 'Leave Fees' => 'Leave fees (fees + 50% profit deduction)'] as $cat => $label)
                                    <tr>
                                        <td class="dash-indent"><a href="{{ $txn(['category' => $cat]) }}">{{ $label }}</a></td>
                                        <td class="text-right">{{ $tk($c[$cat]) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="dash-sub">
                                    <td>(+) <a href="{{ $txn(['group' => 'income']) }}">Total income</a></td>
                                    <td class="text-right">{{ $tk($t['totalIncome']) }}</td>
                                </tr>

                                <tr class="dash-group"><th colspan="2">Expenses</th></tr>
                                @foreach (['Bank Charges' => 'Bank charges', 'Tax / Excise Duty' => 'Tax / excise duty', 'Operating Expenses' => 'Other (operating) expenses'] as $cat => $label)
                                    <tr>
                                        <td class="dash-indent"><a href="{{ $txn(['category' => $cat]) }}">{{ $label }}</a></td>
                                        <td class="text-right">{{ $tk($c[$cat]) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="dash-sub">
                                    <td>(&minus;) <a href="{{ $txn(['group' => 'expense']) }}">Total expenses</a></td>
                                    <td class="text-right">{{ $tk($t['totalExpenses']) }}</td>
                                </tr>

                                <tr class="dash-group"><th colspan="2">Paid out of the fund</th></tr>
                                <tr>
                                    <td class="dash-indent"><a href="{{ $txn(['category' => 'Member Withdrawals']) }}">Profit share of members who left</a>
                                        <br><small class="text-muted">paid to them + 50% kept as leave fee</small></td>
                                    <td class="text-right">{{ $tk($c['Member Withdrawals']) }}</td>
                                </tr>
                                <tr>
                                    <td class="dash-indent"><a href="{{ $txn(['category' => 'Deposit Refunds']) }}">Deposits refunded to members who left</a></td>
                                    <td class="text-right">{{ $tk($c['Deposit Refunds']) }}</td>
                                </tr>
                                <tr>
                                    <td class="dash-indent"><a href="{{ $txn(['category' => 'Investments']) }}">Invested in projects</a></td>
                                    <td class="text-right">{{ $tk($c['Investments']) }}</td>
                                </tr>
                                <tr class="dash-sub">
                                    <td>(&minus;) Total paid out</td>
                                    <td class="text-right">{{ $tk($t['withdrawals'] + $t['investments']) }}</td>
                                </tr>

                                <tr class="dash-total">
                                    <th>Closing balance</th>
                                    <td class="text-right">{{ $tk($summary['closing']) }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="box-footer text-muted small">
                            Opening + deposits + income &minus; expenses &minus; paid out = closing. Transfers between the society's own
                            accounts are not income or expense and are left out. Click a line to see its transactions.
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    {{-- ACCOUNT BALANCES --}}
                    <div class="box box-info">
                        <div class="box-header with-border">
                            <h3 class="box-title">Accounts <small>as of {{ $asOfLabel }}</small></h3>
                            <a href="{{ route('admin.account.index') }}" class="pull-right">All accounts</a>
                        </div>
                        <div class="box-body table-responsive no-padding">
                            <table class="table table-condensed">
                                <thead>
                                <tr><th>Account</th><th>Type</th><th class="text-right">Balance</th></tr>
                                </thead>
                                <tbody>
                                @forelse ($accounts as $a)
                                    <tr>
                                        <td><a href="{{ route('admin.account.statement', $a['account']->id) }}">{{ $a['account']->name }}</a></td>
                                        <td>{{ $a['account']->type }}</td>
                                        <td class="text-right">
                                            @if ($a['balance'] === null)
                                                <span class="text-muted">{{ $a['account']->opening_date ? 'before opening date' : 'no opening balance' }}</span>
                                            @else
                                                {{ $tk($a['balance']) }}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-muted">No accounts yet.</td></tr>
                                @endforelse
                                </tbody>
                                @if ($accountsReady)
                                    <tfoot>
                                    <tr class="dash-sub"><td colspan="2">Total in accounts</td><td class="text-right">{{ $tk($balances['total']) }}</td></tr>
                                    <tr>
                                        <td colspan="2">Difference from overall balance
                                            <span class="text-muted small">(should be 0 once every record is entered and linked)</span></td>
                                        <td class="text-right">{{ $tk($summary['closing'] - $balances['total']) }}</td>
                                    </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>

                    @if ($isAdmin)
                        <div class="box box-default">
                            <div class="box-header with-border">
                                <h3 class="box-title">Quick actions</h3>
                            </div>
                            <div class="box-body">
                                <a href="{{ route('admin.deposit.create') }}" class="btn btn-success btn-sm">Add Deposit</a>
                                <a href="{{ route('admin.bank.create') }}" class="btn btn-primary btn-sm">Add Bank Profit / Expense</a>
                                <a href="{{ route('admin.expense.create') }}" class="btn btn-warning btn-sm">Add Expense</a>
                                <a href="{{ route('admin.transfer.create') }}" class="btn btn-info btn-sm">Add Transfer</a>
                                <a href="{{ route('admin.member.create') }}" class="btn btn-default btn-sm">Add Member</a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- SUMMARY TABLE: the table view of both charts --}}
            <div class="box box-default">
                <div class="box-header with-border">
                    <h3 class="box-title">{{ $series['yearly'] ? 'Yearly' : 'Monthly' }} summary</h3>
                </div>
                <span class="dash-swipe"><i class="fa fa-arrows-h"></i> Swipe the table sideways to see all columns.</span>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-bordered table-striped table-condensed text-right dash-summary">
                        <thead>
                        <tr>
                            <th class="text-left">{{ $series['yearly'] ? 'Year' : 'Month' }}</th>
                            <th class="text-right">Deposits</th>
                            <th class="text-right">Income</th>
                            <th class="text-right">Expenses</th>
                            <th class="text-right">Surplus</th>
                            <th class="text-right">Leavers' profit share</th>
                            <th class="text-right">Invested</th>
                            <th class="text-right">Closing balance</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach (array_reverse($series['rows']) as $r)
                            @php
                                $bucketFrom = $series['yearly'] ? $r['key'].'-01-01' : $r['key'].'-01';
                                $bucketTo = $series['yearly'] ? $r['key'].'-12-31' : date('Y-m-t', strtotime($r['key'].'-01'));
                            @endphp
                            <tr>
                                <td class="text-left"><a href="{{ route('admin-dashboard', ['from' => $bucketFrom, 'to' => $bucketTo]) }}">{{ $r['label'] }}</a></td>
                                <td>{{ $tk($r['deposits']) }}</td>
                                <td>{{ $tk($r['income']) }}</td>
                                <td>{{ $tk($r['expense']) }}</td>
                                <td>{{ $tk($r['income'] - $r['expense']) }}</td>
                                <td>{{ $tk($r['withdrawals']) }}</td>
                                <td>{{ $tk($r['investment']) }}</td>
                                <td><strong>{{ $tk($r['closing']) }}</strong></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- MEMBERS --}}
            <div class="box box-default">
                <div class="box-header with-border">
                    <h3 class="box-title">Active Members ({{ $totalMember }})</h3>
                </div>
                <div class="box-body">
                    <div class="row dash-members">
                        @forelse ($allMember as $member)
                            <div class="col-md-2 col-sm-3 col-xs-6 text-center" style="margin-bottom:15px;">
                                <a href="javascript:void(0)"
                                   class="view-member"
                                   member_id="{{ $member->id }}"
                                   data-href="{{ route('admin.member.specificData') }}"
                                   id="view_specific_member">
                                    <img src="{{ asset('uploads/member/'.$member->image_link) }}"
                                         onerror="this.onerror=null;this.src='{{ asset('uploads/member/default.png') }}'"
                                         class="img-circle"
                                         style="width:60px;height:60px;" alt="">
                                    <p style="margin-top:8px;font-weight:600;color:#333;">{{ $member->name }}</p>
                                </a>
                            </div>
                        @empty
                            <div class="col-md-12 text-center text-muted">No active members found</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- Member Modal --}}
    <div class="modal fade" id="memberModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title text-white">Member Details</h4>
                </div>
                <div class="modal-body text-center" id="memberModalBody">
                    <i class="fa fa-spinner fa-spin"></i> Loading...
                </div>
            </div>
        </div>
    </div>
@endsection

@push('per_page_js')
    <style>
        .dash { --surface-1: #ffffff; --text-primary: #333333; --text-secondary: #777777; --grid: #ececec;
                --series-income: #257de0; --series-expense: #f47230; --series-balance: #00b894; }
        .dash-filter .box-body { display: flex; flex-wrap: wrap; gap: 8px 16px; align-items: center; }
        .dash-range label { font-weight: normal; margin: 0 4px 0 8px; }
        .dash-section { margin: 4px 0 10px; font-weight: 600; color: var(--text-primary); }
        .dash-section small { color: var(--text-secondary); }
        .dash .info-box-number { font-size: 17px; }
        .dash-note { display: block; font-size: 12px; color: var(--text-secondary); }
        .dash-chart { position: relative; height: 280px; }
        .dash-statement td, .dash-statement th { padding-left: 12px !important; padding-right: 12px !important; }
        .dash-statement .dash-indent { padding-left: 32px !important; }
        .dash-statement .dash-group th { background: #f7f7f7; color: var(--text-secondary); font-weight: 600; }
        .dash-sub td { font-weight: 600; border-top: 1px solid #ddd !important; }
        .dash-total th, .dash-total td { font-weight: 700; font-size: 15px; background: #f0f7ff; }
        .dash-summary td, .dash-summary th { white-space: nowrap; }
        .dash-swipe { display: none; }
        .dash-members { display: flex; flex-wrap: wrap; }   /* long names don't break the grid */
        .dash-members:before, .dash-members:after { display: none; }
        @media (max-width: 767px) {
            /* Phones: the statement fits the screen (labels wrap, amounts stay whole and visible). */
            .dash .table-responsive { border: 0; margin-bottom: 0; }
            .dash .table-responsive > .dash-statement td:first-child,
            .dash .table-responsive > .dash-statement th:first-child { white-space: normal; }
            .dash-statement td, .dash-statement th { padding-left: 8px !important; padding-right: 8px !important; font-size: 13px; }
            .dash-statement .dash-indent { padding-left: 18px !important; }
            .dash-statement .text-right { white-space: nowrap; }
            .dash-total th, .dash-total td { font-size: 14px; }
            /* The summary has 8 columns: it scrolls sideways with the period column pinned. */
            .dash-swipe { display: block; padding: 6px 10px; font-size: 12px; color: var(--text-secondary); }
            .dash-summary td, .dash-summary th { font-size: 12px; }
            .dash-summary tr > :first-child { position: sticky; left: 0; z-index: 1; background: #fff; box-shadow: 1px 0 0 #ddd; }
            .dash-summary tbody tr:nth-of-type(odd) > :first-child { background: #f9f9f9; }
            /* Tiles: narrower icon, more room for the amount. */
            .dash .info-box { min-height: 70px; }
            .dash .info-box-icon { width: 60px; height: 70px; line-height: 70px; font-size: 30px; }
            .dash .info-box-content { margin-left: 60px; padding: 6px 10px; }
            .dash .info-box-number { font-size: 16px; }
            .dash-chart { height: 230px; }
        }
    </style>
    <script src="{{ asset('backend/js/chartjs4/chart.umd.js') }}"></script>
    <script>
        (function () {
            var css = getComputedStyle(document.querySelector('.dash'));
            var v = function (name) { return css.getPropertyValue(name).trim(); };
            var rows = @json($series['rows']);
            var labels = rows.map(function (r) { return r.label; });
            var tk = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            var short = new Intl.NumberFormat('en-US', { notation: 'compact', maximumFractionDigits: 1 });

            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.color = v('--text-secondary');

            var axes = {
                x: { grid: { display: false }, ticks: { color: v('--text-secondary'), maxRotation: 0, autoSkipPadding: 12 } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: v('--grid') },
                     ticks: { color: v('--text-secondary'), maxTicksLimit: 6, callback: function (val) { return short.format(val); } } }
            };
            var tooltip = {
                backgroundColor: '#ffffff', titleColor: v('--text-primary'), bodyColor: v('--text-primary'),
                borderColor: '#d2d6de', borderWidth: 1, padding: 10, boxPadding: 4, usePointStyle: true,
                callbacks: { label: function (ctx) { return ' ' + ctx.dataset.label + ': ' + tk.format(ctx.parsed.y) + ' Tk'; } }
            };

            // Income vs expenses: two series, grouped, thin bars rounded at the data end only.
            var bar = function (label, key, color) {
                return { label: label, data: rows.map(function (r) { return r[key]; }), backgroundColor: color,
                         borderRadius: 4, borderSkipped: 'start', maxBarThickness: 24, barPercentage: 0.8, categoryPercentage: 0.7 };
            };
            new Chart(document.getElementById('chart-income-expense'), {
                type: 'bar',
                data: { labels: labels, datasets: [bar('Income', 'income', v('--series-income')), bar('Expenses', 'expense', v('--series-expense'))] },
                options: {
                    maintainAspectRatio: false, animation: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: axes,
                    plugins: {
                        legend: { position: 'top', align: 'start',
                                  labels: { color: v('--text-primary'), usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 10, boxHeight: 10 } },
                        tooltip: tooltip
                    }
                }
            });

            // Overall balance: one series, no legend (the title names it); the last value is labelled.
            var endLabel = {
                id: 'endLabel',
                afterDatasetsDraw: function (chart) {
                    var meta = chart.getDatasetMeta(0), last = meta.data[meta.data.length - 1];
                    if (!last) { return; }
                    var ctx = chart.ctx, value = chart.data.datasets[0].data[meta.data.length - 1];
                    ctx.save();
                    ctx.font = '600 12px ' + Chart.defaults.font.family;
                    ctx.fillStyle = v('--text-primary');
                    ctx.textAlign = 'right';
                    ctx.textBaseline = 'bottom';
                    ctx.fillText(short.format(value), last.x, last.y - 8);
                    ctx.restore();
                }
            };
            new Chart(document.getElementById('chart-balance'), {
                type: 'line',
                data: { labels: labels, datasets: [{
                    label: 'Overall balance', data: rows.map(function (r) { return r.closing; }),
                    borderColor: v('--series-balance'), backgroundColor: v('--series-balance'),
                    borderWidth: 2, borderCapStyle: 'round', borderJoinStyle: 'round', tension: 0,
                    pointRadius: rows.length === 1 ? 4 : 0, pointHoverRadius: 5, pointHitRadius: 12,
                    pointBorderColor: v('--surface-1'), pointBorderWidth: 2, pointHoverBorderWidth: 2
                }] },
                options: {
                    maintainAspectRatio: false, animation: false,
                    layout: { padding: { top: 22 } },
                    interaction: { mode: 'index', intersect: false },
                    scales: axes,
                    plugins: { legend: { display: false }, tooltip: tooltip }
                },
                plugins: [endLabel]
            });
        })();
    </script>
@endpush
