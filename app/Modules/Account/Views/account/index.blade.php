@extends('backend.layout.master')

@section('body')
    <div class="content-wrapper">
        @include('Account::account._header')

        <section class="content">
            @include('backend.layout.msg')

            @if (!$allOpeningSet)
                <div class="alert alert-warning" style="font-size: 15px;">
                    <strong>Opening balances needed.</strong> An account's balance is shown once it has an opening balance:
                    the balance on a bank statement (or cash counted) at the end of a date. Edit each account and type it in.
                    Entries dated after that date must then be linked to the account they went through.
                </div>
            @endif

            @if (!empty($unassigned))
                <div class="alert alert-danger" style="font-size: 15px;">
                    <strong>Entries without an account</strong> (dated after the earliest opening date), so they are in no account balance:
                    {{-- Not $label: post_button below would pick it up as its button text. --}}
                    @foreach ($unassigned as $kind => $n) {{ $kind }}: {{ $n }}@if (!$loop->last), @endif @endforeach.
                    Edit them and choose the account.
                </div>
            @endif

            <div class="box">
                <div class="box-header"><h3 class="box-title">{{ $pageTitle }}</h3></div>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-bordered table-striped text-center table-cards">
                        <thead>
                        <tr>
                            <th>Account</th>
                            <th>Type</th>
                            <th>Bank / A/C no.</th>
                            <th>Opening balance</th>
                            <th>Opening date</th>
                            <th>Money in since</th>
                            <th>Money out since</th>
                            <th style="background: rgb(126, 172, 206);">Balance now</th>
                            <th>Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($balances as $b)
                            @php $a = $b['account']; @endphp
                            <tr @if ($a->status !== 'active') style="opacity: .55;" @endif>
                                <td style="vertical-align: middle;" class="card-head">
                                    <strong>{{ $a->name }}</strong>
                                    @if ($a->status !== 'active')<br><span class="label label-default">inactive</span>@endif
                                    @if ($check = $lastChecks[$a->id] ?? null)
                                        <br><small class="{{ abs($check['difference'] ?? 1) < 0.005 ? 'text-green' : 'text-red' }}">
                                            Statement {{ $check['row']->statement_date->format('d M Y') }}:
                                            {{ $check['difference'] === null ? 'before opening date' : (abs($check['difference']) < 0.005 ? 'matches' : 'off by '.number_format($check['difference'], 2)) }}
                                        </small>
                                    @endif
                                </td>
                                <td style="vertical-align: middle;" data-label="Type">{{ $a->type }}</td>
                                <td style="vertical-align: middle;" data-label="Bank / A/C no.">{{ $a->bank_name }}@if ($a->account_no)<br>{{ $a->account_no }}@endif</td>
                                @if ($b['balance'] === null)
                                    <td colspan="5" style="vertical-align: middle;" class="text-muted">Opening balance not set yet</td>
                                @else
                                    <td class="text-right" style="vertical-align: middle;" data-label="Opening balance">{{ number_format($b['opening'], 2) }}</td>
                                    <td style="vertical-align: middle;" data-label="Opening date">{{ $a->opening_date->format('d-M-Y') }}</td>
                                    <td class="text-right" style="vertical-align: middle;" data-label="Money in since">{{ number_format($b['in'], 2) }}</td>
                                    <td class="text-right" style="vertical-align: middle;" data-label="Money out since">{{ number_format($b['out'], 2) }}</td>
                                    <td class="text-right card-strong" style="vertical-align: middle;" data-label="Balance now"><strong>{{ number_format($b['balance'], 2) }}</strong></td>
                                @endif
                                <td style="vertical-align: middle;" class="card-actions">
                                    <a title="Statement" href="{{ route('admin.account.statement', $a->id) }}" class="btn btn-sm btn-info"><i class="fa fa-list"></i></a>
                                    <a title="Reconcile with a statement" href="{{ route('admin.account.reconcile', $a->id) }}" class="btn btn-sm btn-success"><i class="fa fa-check-square-o"></i></a>
                                    @if (Auth::user()->type == 'Admin')
                                        <a title="Edit" href="{{ route('admin.account.edit', $a->id) }}" class="btn btn-sm btn-primary"><i class="fa fa-edit"></i></a>
                                        @if ($a->status === 'active')
                                            @include('backend.layout.post_button', ['action' => route('admin.account.destroy', $a->id), 'confirm' => 'Make this account inactive? Its past transactions are kept.', 'title' => 'Inactive', 'class' => 'btn btn-sm btn-warning', 'icon' => 'fa-ban'])
                                        @else
                                            @include('backend.layout.post_button', ['action' => route('admin.account.rollback', $a->id), 'confirm' => 'Make this account active again?', 'title' => 'Roll back', 'class' => 'btn btn-sm btn-default', 'icon' => 'fa-repeat'])
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                        <tr class="card-total">
                            <th colspan="7" class="text-right">Total of account balances</th>
                            <th class="text-right">{{ $allOpeningSet ? number_format($totalBalance, 2) : '—' }}</th>
                            <th></th>
                        </tr>
                        <tr class="card-total">
                            <th colspan="7" class="text-right">Overall balance from all records (dashboard Net Cash)</th>
                            <th class="text-right">{{ number_format($netCash, 2) }}</th>
                            <th></th>
                        </tr>
                        @if ($allOpeningSet)
                            <tr class="card-total {{ abs($totalBalance - $netCash) < 0.005 ? 'success' : 'danger' }}">
                                <th colspan="7" class="text-right">Difference (should be 0 once every record is entered and linked)</th>
                                <th class="text-right">{{ number_format($totalBalance - $netCash, 2) }}</th>
                                <th></th>
                            </tr>
                        @endif
                        </tfoot>
                    </table>
                </div>
            </div>
        </section>
    </div>
@endsection
