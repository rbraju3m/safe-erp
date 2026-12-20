@extends('backend.layout.master')

@section('body')
    <div class="content-wrapper">
        <section class="content-header">
            <h1>{{ $ModuleTitle }}</h1>
            <ol class="breadcrumb">
                <li><a href="{{ route('admin-dashboard', array_filter(['from' => $from, 'to' => $to])) }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
                <li class="active">Transactions</li>
            </ol>
        </section>

        <section class="content">
            <div class="box">
                <div class="box-header">
                    <h3 class="box-title">{{ $pageTitle }}</h3>
                    <form method="GET" action="{{ route('admin.report.transactions') }}" class="form-inline" style="margin-top: 10px;">
                        <select name="category" class="form-control input-sm">
                            <option value="">All categories</option>
                            @foreach ($groups as $g => $gLabel)
                                <optgroup label="{{ $gLabel }}">
                                    @foreach ($categories as $c => $cg)
                                        @if ($cg === $g)<option value="{{ $c }}" @if ($category === $c) selected @endif>{{ $c }}</option>@endif
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @if ($group)<input type="hidden" name="group" value="{{ $group }}">@endif
                        <label>From</label> <input type="date" name="from" value="{{ $from }}" class="form-control input-sm">
                        <label>To</label> <input type="date" name="to" value="{{ $to }}" class="form-control input-sm">
                        <button type="submit" class="btn btn-sm btn-primary">Show</button>
                        <a href="{{ route('admin.report.transactions') }}" class="btn btn-sm btn-default">Reset</a>
                    </form>
                </div>
                <div class="box-body table-responsive">
                    <table id="example1" class="table table-bordered table-striped">
                        <thead>
                        <tr>
                            <th>Date</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Account</th>
                            <th>Record</th>
                            <th class="text-right">Money in</th>
                            <th class="text-right">Money out</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($rows as $r)
                            <tr>
                                <td data-order="{{ $r['date'] }}">{{ date('d-M-Y', strtotime($r['date'])) }}</td>
                                <td>{{ $r['category'] }}</td>
                                <td>{{ $r['description'] }}</td>
                                <td>{{ $r['account_id'] ? ($accountNames[$r['account_id']] ?? '#'.$r['account_id']) : '' }}</td>
                                <td>{{ ucfirst($r['source']) }} #{{ $r['id'] }}</td>
                                <td class="text-right" data-order="{{ max($r['amount'], 0) }}">{{ $r['amount'] > 0 ? number_format($r['amount'], 2) : '' }}</td>
                                <td class="text-right" data-order="{{ max(-$r['amount'], 0) }}">{{ $r['amount'] < 0 ? number_format(-$r['amount'], 2) : '' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                        <tr>
                            <th colspan="5" class="text-right">{{ $rows->count() }} transactions - totals</th>
                            <th class="text-right">{{ number_format($rows->where('amount', '>', 0)->sum('amount'), 2) }}</th>
                            <th class="text-right">{{ number_format(-$rows->where('amount', '<', 0)->sum('amount'), 2) }}</th>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </section>
    </div>
@endsection
