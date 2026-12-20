@extends('backend.layout.master')

@section('body')
    <div class="content-wrapper">
        <section class="content-header">
            <h1>{{ $ModuleTitle }}</h1>
            <ol class="breadcrumb">
                <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
                <li><a href="{{ route('admin.member.exits') }}">{{ $pageTitle }}</a></li>
            </ol>
        </section>

        <section class="content">
            @include('backend.layout.msg')

            <div class="row">
                <div class="col-md-12">
                    <div class="box">
                        <div class="box-header">
                            <h3 class="box-title">{{ $pageTitle }}</h3>
                            <p class="text-muted" style="margin: 5px 0 0;font-size: 12px;">
                                Settlement saved when a member is permanently deleted.
                                "Profit Paid" is subtracted from the dashboard balance; the "Deduction (50%)" is shared
                                with the remaining members in the profit sharing of the exit year.
                            </p>
                        </div>

                        <div class="box-body table-responsive no-padding">
                            <table id="example1" class="table table-bordered table-striped text-center">
                                <thead>
                                <tr>
                                    <th>Sl No</th>
                                    <th>Name</th>
                                    <th>Exit Date</th>
                                    <th>Total Deposit</th>
                                    <th>Total Profit</th>
                                    <th>Deduction (50%)</th>
                                    <th>Profit Paid</th>
                                    <th>Registration Fee</th>
                                    <th>Paid Amount</th>
                                    <th>Paid From</th>
                                    <th>Note</th>
                                    <th>Status</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($data as $row)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $row->member_name }}<br>{{ $row->mobile }}</td>
                                        <td>{{ \Carbon\Carbon::parse($row->exit_date)->format('d-m-Y') }}</td>
                                        <td class="text-right">{{ is_null($row->total_deposit) ? '-' : number_format($row->total_deposit, 2) }}</td>
                                        <td class="text-right">{{ number_format($row->total_profit, 2) }}</td>
                                        <td class="text-right">{{ number_format($row->deduction_amount, 2) }}</td>
                                        <td class="text-right">{{ number_format($row->profit_paid, 2) }}</td>
                                        <td class="text-right">{{ number_format($row->registration_fee, 2) }}</td>
                                        <td class="text-right">{{ is_null($row->paid_amount) ? '-' : number_format($row->paid_amount, 2) }}</td>
                                        <td>{{ optional($row->account)->name ?? '-' }}</td>
                                        <td>{{ $row->note }}</td>
                                        <td>{{ ucfirst($row->status) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="12">No member has left yet.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
