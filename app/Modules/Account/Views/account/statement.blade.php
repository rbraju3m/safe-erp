@extends('backend.layout.master')

@section('body')
    <div class="content-wrapper">
        @include('Account::account._header')

        <section class="content">
            @include('backend.layout.msg')

            <div class="box">
                <div class="box-header">
                    <h3 class="box-title">{{ $pageTitle }}</h3>
                    <form method="GET" action="{{ route('admin.account.statement', $account->id) }}" class="form-inline pull-right">
                        <label>From</label> <input type="date" name="from" value="{{ $from }}" class="form-control input-sm">
                        <label>To</label> <input type="date" name="to" value="{{ $to }}" class="form-control input-sm">
                        <button type="submit" class="btn btn-sm btn-primary">Show</button>
                        @if ($from || $to)<a href="{{ route('admin.account.statement', $account->id) }}" class="btn btn-sm btn-default">All</a>@endif
                    </form>
                </div>
                <div class="box-body table-responsive no-padding">
                    @if (!$account->opening_date)
                        <p class="text-muted" style="padding: 15px;">This account has no opening balance yet, so there is no statement.
                            @if (Auth::user()->type == 'Admin')<a href="{{ route('admin.account.edit', $account->id) }}">Set the opening balance</a>.@endif
                        </p>
                    @else
                        <table class="table table-bordered table-striped table-cards">
                            <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th class="text-right">Money in</th>
                                <th class="text-right">Money out</th>
                                <th class="text-right">Balance</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr class="info">
                                <td data-label="Date">{{ $from ? date('d-M-Y', strtotime($from)) : $account->opening_date->format('d-M-Y') }}</td>
                                <td class="card-head"><strong>{{ $from ? 'Balance brought forward' : 'Opening balance' }}</strong></td>
                                <td></td><td></td>
                                <td class="text-right card-strong" data-label="Balance"><strong>{{ number_format($openingShown, 2) }}</strong></td>
                            </tr>
                            @foreach ($lines as $l)
                                <tr>
                                    <td data-label="Date">{{ date('d-M-Y', strtotime($l['date'])) }}</td>
                                    <td class="card-head">{{ $l['description'] }} <span class="text-muted">#{{ $l['id'] }}</span></td>
                                    <td class="text-right" data-label="Money in">{{ $l['in'] ? number_format($l['in'], 2) : '' }}</td>
                                    <td class="text-right" data-label="Money out">{{ $l['out'] ? number_format($l['out'], 2) : '' }}</td>
                                    <td class="text-right card-strong" data-label="Balance">{{ number_format($l['balance'], 2) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot>
                            <tr>
                                <th colspan="2" class="text-right">Totals / closing balance</th>
                                <th class="text-right" data-label="Money in">{{ number_format($lines->sum('in'), 2) }}</th>
                                <th class="text-right" data-label="Money out">{{ number_format($lines->sum('out'), 2) }}</th>
                                <th class="text-right" data-label="Closing balance">{{ number_format($closing, 2) }}</th>
                            </tr>
                            </tfoot>
                        </table>
                    @endif
                </div>
            </div>
        </section>
    </div>
@endsection
