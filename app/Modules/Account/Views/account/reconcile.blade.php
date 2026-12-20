@extends('backend.layout.master')

@php
    $tk = fn ($v) => number_format((float) $v, 2);
    $isAdmin = Auth::user()->type == 'Admin';
@endphp

@section('body')
    <div class="content-wrapper">
        @include('Account::account._header')

        <section class="content">
            @include('backend.layout.msg')
            @if ($errors->any())
                <div class="alert alert-danger">@foreach ($errors->all() as $e) {{ $e }}<br> @endforeach</div>
            @endif

            @if (!$account->opening_date)
                <div class="alert alert-warning" style="font-size: 15px;">
                    {{ $account->name }} has no opening balance yet, so there is no book balance to compare with a statement.
                    @if ($isAdmin)<a href="{{ route('admin.account.edit', $account->id) }}">Set the opening balance</a> first.@endif
                </div>
            @endif

            <div class="row">
                {{-- STATEMENT BALANCES vs BOOK --}}
                <div class="col-md-7">
                    <div class="box box-primary">
                        <div class="box-header with-border">
                            <h3 class="box-title">{{ $pageTitle }}</h3>
                            <a href="{{ route('admin.account.statement', $account->id) }}" class="pull-right">Account statement</a>
                        </div>
                        <div class="box-body">
                            <p class="text-muted">
                                Type the balance shown on the {{ $account->type === 'Cash' ? 'cash count' : 'bank statement' }} for a date.
                                The book balance is worked out from the records linked to {{ $account->name }}
                                @if ($account->opening_date) (opening balance {{ $tk($account->opening_balance) }} at the end of {{ $account->opening_date->format('d M Y') }}) @endif.
                                A difference means a record is missing, wrong, or linked to another account.
                            </p>
                            @if ($isAdmin)
                                <form method="POST" action="{{ route('admin.account.reconcile.store', $account->id) }}" class="form-inline" style="margin-bottom: 15px;">
                                    @csrf
                                    <label for="rec-date">Statement date</label>
                                    <input id="rec-date" type="date" name="statement_date" value="{{ old('statement_date') }}" max="{{ date('Y-m-d') }}" class="form-control input-sm" required>
                                    <label for="rec-bal">Balance</label>
                                    <input id="rec-bal" type="text" name="statement_balance" value="{{ old('statement_balance') }}" class="form-control input-sm" placeholder="e.g. 2,450,000.00" required>
                                    <input type="text" name="note" value="{{ old('note') }}" class="form-control input-sm" placeholder="Note (optional)" maxlength="255">
                                    <button type="submit" class="btn btn-sm btn-primary">Check</button>
                                </form>
                            @endif
                        </div>
                        <div class="box-body table-responsive no-padding">
                            <table class="table table-bordered table-striped rec-checks">
                                <thead>
                                <tr>
                                    <th>Statement date</th>
                                    <th class="text-right">Statement balance</th>
                                    <th class="text-right">Book balance</th>
                                    <th class="text-right">Difference</th>
                                    <th>Note</th>
                                    @if ($isAdmin)<th></th>@endif
                                </tr>
                                </thead>
                                <tbody>
                                @forelse ($checks as $c)
                                    <tr>
                                        <td data-label="Statement date">{{ $c['row']->statement_date->format('d-M-Y') }}</td>
                                        <td data-label="Statement balance" class="text-right">{{ $tk($c['row']->statement_balance) }}</td>
                                        <td data-label="Book balance" class="text-right">{{ $c['book'] === null ? 'before opening date' : $tk($c['book']) }}</td>
                                        <td data-label="Difference" class="text-right rec-diff">
                                            @if ($c['difference'] === null)
                                                -
                                            @elseif (abs($c['difference']) < 0.005)
                                                <span class="text-green"><i class="fa fa-check"></i> Matches</span>
                                            @else
                                                <span class="text-red"><i class="fa fa-exclamation-triangle"></i> {{ $tk($c['difference']) }}</span>
                                                <br><small class="text-muted">{{ $c['difference'] > 0 ? 'bank has more: money in not entered, or money out entered twice' : 'bank has less: money out not entered, or money in entered twice' }}</small>
                                            @endif
                                        </td>
                                        <td data-label="Note">{{ $c['row']->note }}</td>
                                        @if ($isAdmin)
                                            <td class="rec-actions">@include('backend.layout.post_button', ['action' => route('admin.account.reconcile.destroy', [$account->id, $c['row']->id]), 'confirm' => 'Remove this statement balance?', 'title' => 'Remove', 'class' => 'btn btn-xs btn-default', 'icon' => 'fa-times', 'label' => 'Remove'])</td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ $isAdmin ? 6 : 5 }}" class="text-muted">No statement balances entered yet.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- LINK OLD RECORDS --}}
                    @if ($isAdmin && $account->opening_date && $account->status === 'active')
                        <div class="box box-warning">
                            <div class="box-header with-border">
                                <h3 class="box-title">Records with no account since {{ date('d M Y', strtotime($linkFrom)) }}</h3>
                            </div>
                            <div class="box-body">
                                @if (array_sum($unlinked) === 0)
                                    <p class="text-green"><i class="fa fa-check"></i> Every record after the opening date is linked to an account.</p>
                                @else
                                    <p class="text-muted">These records are dated after the opening date but are not linked to any account, so they
                                        are missing from every account balance. Link the ones that went through {{ $account->name }}.
                                        Records already linked are never changed. To split them between accounts, use a narrower date range
                                        or edit records one by one.</p>
                                    <form method="POST" action="{{ route('admin.account.reconcile.link', $account->id) }}">
                                        @csrf
                                        @foreach ($unlinked as $key => $n)
                                            @if ($n > 0)
                                                <label class="checkbox-inline" style="margin-left: 0; margin-right: 15px;">
                                                    <input type="checkbox" name="sources[]" value="{{ $key }}"> {{ $sourceLabels[$key] }} ({{ $n }})
                                                </label>
                                            @endif
                                        @endforeach
                                        <div class="form-inline" style="margin-top: 10px;">
                                            <label for="link-from">From</label>
                                            <input id="link-from" type="date" name="from" value="{{ $linkFrom }}" min="{{ $linkFrom }}" class="form-control input-sm" required>
                                            <label for="link-to">To</label>
                                            <input id="link-to" type="date" name="to" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" class="form-control input-sm" required>
                                            <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm('Link the ticked records in this date range to {{ addslashes($account->name) }}?')">Link to {{ $account->name }}</button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                {{-- MONTH BY MONTH --}}
                <div class="col-md-5">
                    <div class="box box-default">
                        <div class="box-header with-border">
                            <h3 class="box-title">Bank entries by month</h3>
                            <form method="GET" action="{{ route('admin.account.reconcile', $account->id) }}" class="form-inline pull-right">
                                <label for="since" class="small">Since</label>
                                <input id="since" type="month" name="since" value="{{ $since }}" class="form-control input-sm">
                                <button type="submit" class="btn btn-xs btn-default">Show</button>
                            </form>
                        </div>
                        <div class="box-body table-responsive no-padding">
                            <table class="table table-condensed table-striped text-right rec-months">
                                <thead>
                                <tr>
                                    <th class="text-left">Month</th>
                                    <th class="text-right">Interest</th>
                                    <th class="text-right">Other income</th>
                                    <th class="text-right">Charges / tax</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach ($months as $m)
                                    <tr>
                                        <td class="text-left">
                                            {{ $m['label'] }}
                                            @if ($account->type !== 'Cash' && $m['entries'] === 0)<span class="label label-default">no entries</span>@endif
                                        </td>
                                        <td>{{ $m['interest'] ? $tk($m['interest']) : '' }}</td>
                                        <td>{{ $m['otherIncome'] ? $tk($m['otherIncome']) : '' }}</td>
                                        <td>{{ $m['charges'] ? $tk($m['charges']) : '' }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if ($isAdmin)
                            <div class="box-footer">
                                <a href="{{ route('admin.bank.bulk', ['account_id' => $account->id]) }}" class="btn btn-sm btn-primary">Enter several bank entries</a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('per_page_js')
    <style>
        @media (max-width: 767px) {
            /* Statement checks: one card per check, so the difference is always on screen. */
            .rec-checks, .rec-checks tbody, .rec-checks tr, .rec-checks td { display: block; width: 100%; }
            .rec-checks thead { display: none; }
            .rec-checks { border: 0; }
            .rec-checks tr { border-bottom: 2px solid #ddd; padding: 6px 0; }
            .table-responsive > .rec-checks > tbody > tr > td { white-space: normal; }
            .rec-checks > tbody > tr > td { border: 0; padding: 3px 10px; text-align: right; overflow: hidden; }
            .rec-checks td[data-label]::before { content: attr(data-label); float: left; font-weight: 600; color: #555; margin-right: 10px; }
            .rec-checks td[data-label="Note"]:empty { display: none; }
            .rec-checks td.rec-diff small { display: block; clear: both; }
            .rec-checks td.rec-actions { text-align: left; }
            .rec-checks td[colspan] { text-align: left; }
            /* Months: four columns fit a phone. */
            .rec-months { font-size: 12px; }
            .rec-months > thead > tr > th { white-space: normal; vertical-align: bottom; }
            .rec-months > thead > tr > th, .rec-months > tbody > tr > td { padding: 5px 6px; }
            .rec-months .label { font-size: 9px; }
        }
    </style>
@endpush
