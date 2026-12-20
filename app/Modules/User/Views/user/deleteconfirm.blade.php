
@extends('backend.layout.master')
@section('body')

<div class="content-wrapper">
    <section class="content-header">

      <h1>{{$ModuleTitle}}</h1>

      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
      </ol>

    </section>
    <section class="content">
       @include('backend.layout.msg')

      <div class="row">
        <div class="col-md-12">
                  <div class="box">
            <div class="box-header">
              <h3 class="box-title">{{$pageTitle}}</h3>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-bordered table-striped text-center settle-table">
                    <h1 class="text-center">{{ $hasHistory ? 'Settlement (member leaving)' : 'Delete confirmation' }}</h1>
                    <tr>
                        <th>Name</th>
                        <td>{{$member->name}}</td>
                    </tr>
                    <tr>
                        <th>Mobile</th>
                        <td>{{$member->mobile}}</td>
                    </tr>
                    <tr>
                        <th>Nominee</th>
                        <td>{{$member->nominee}}</td>
                    </tr>
                    <tr>
                        <th>Nominee Mobile</th>
                        <td>{{$member->nominee_mobile}}</td>
                    </tr>
                    <tr>
                        <th>Total Deposit</th>
                        <td>{{number_format($totalDeposit,2)}}</td>
                    </tr>
                    <tr>
                        <th>Total Profit</th>
                        <td>{{number_format($totalProfit,2)}}</td>
                    </tr>
                    <tr>
                        <th>Sub Total</th>
                        <td>{{number_format(($totalProfit+$totalDeposit),2)}}</td>
                    </tr>
                    <tr>
                        <th>Deduction Amount <span style="font-size: 10px;">( 50% of profit )</span></th>
                        <td>{{number_format($deduction,2)}}</td>
                    </tr>
                    <tr>
                        <th>Grand Total{{-- <span style="font-size: 10px;">( 50% of profit )</span>--}}</th>
                        <td>{{number_format($grandTotal,2)}}</td>
                    </tr>
                    <tr>
                        <td colspan="2" class="text-muted" style="font-size: 12px;">
                            @if($hasHistory)
                                Grand Total is what the member is paid. The deduction is shared automatically with the remaining
                                members in this year's profit sharing &mdash; do <strong>not</strong> add it as a Bank Profit entry.
                                The registration fee ({{ number_format($registrationFee, 2) }}) is kept by the society.
                                Their deposits are marked <em>refunded</em> and their profit history is kept; the member moves to Left Members.
                            @else
                                This member has no deposits or profit history, so the record is deleted completely.
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <form method="POST" action="{{ route('admin.member.permanentDelete', $member->id) }}" class="form-inline"
                                  onsubmit="return confirm({{ json_encode($hasHistory ? 'Settle this member and mark as left? Pay out '.number_format($grandTotal, 2).'.' : 'Delete this member completely?') }});">
                                @csrf
                                @if ($hasHistory)
                                    <label for="account_id">Pay out from</label>
                                    {!! Form::select('account_id', \App\Modules\Account\Models\Account::options(), null, ['id' => 'account_id', 'class' => 'form-control input-sm', 'placeholder' => 'Choose account', 'required' => true]) !!}
                                @endif
                                <button type="submit" class="btn btn-sm btn-danger">
                                    <i class="fa fa-sign-out"></i> {{ $hasHistory ? 'Settle & mark as left' : 'Delete' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                </table>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
@endsection

@push('per_page_js')
    <style>
        /* A two-column summary: let every cell wrap so it fits a phone (Bootstrap's
           table-responsive keeps cells on one line below 768px). */
        .table-responsive > .settle-table > tbody > tr > th,
        .table-responsive > .settle-table > tbody > tr > td { white-space: normal; vertical-align: middle; }
        .settle-table th { width: 45%; }
        .settle-table .form-inline .btn { margin-left: 5px; }
        @media (max-width: 767px) {
            .settle-table + h1, .box h1.text-center { font-size: 22px; }
            .settle-table .form-inline label { display: block; }
            .settle-table .form-inline .form-control { width: 100% !important; margin-bottom: 8px; }
            .settle-table .form-inline .btn { margin-left: 0; width: 100%; }
        }
    </style>
@endpush

