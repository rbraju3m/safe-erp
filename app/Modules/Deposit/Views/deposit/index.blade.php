<?php
use App\Modules\User\Models\User;
?>

@extends('backend.layout.master')

@section('body')
    @php $accountNames = \App\Modules\Account\Models\Account::pluck('name', 'id'); @endphp

    <div class="content-wrapper">
        <section class="content-header">

            <h1>
                {{$ModuleTitle}}
            </h1>

            <ol class="breadcrumb">
                <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
                <li>
                    <a href="{{ route('admin.deposit.index') }}">
                        {{$ModuleTitle.' > '}}
                    </a>
                    <a href="{{ route('admin.deposit.create') }}">
                        {{$pageTitle}}
                    </a>
                </li>
            </ol>

            <ol class="breadcrumb breadcrumbbutton">
                <a style="margin-left: 3px;font-weight: bold;" href="javascript:history.back()" class="btn btn-warning waves-effect pull-right">Back</a>

                @if (Route::currentRouteName() != 'admin.deposit.inactive')
                    <a style="margin-left: 3px;font-weight: bold;" href="{{ route('admin.deposit.inactive') }}" class="btn btn-danger waves-effect pull-right">Inactive Deposit</a>
                @endif

                @if (Route::currentRouteName() != 'admin.deposit.index')
                    <a style="margin-left: 3px;font-weight: bold;" href="{{ route('admin.deposit.index') }}" class="btn btn-success waves-effect pull-right">Active Deposit</a>
                @endif

                @if (Route::currentRouteName() != 'admin.deposit.create')
                    @if(Auth::user()->type == 'Admin')
                        <a style="margin-left: 3px;font-weight: bold;" href="{{ route('admin.deposit.create') }}" class="btn btn-primary waves-effect pull-right">Add Deposit</a>
                    @endif
                @endif
            </ol>

        </section>

        <!-- Main content -->
        <section class="content">
            @include('backend.layout.msg')

            <div class="row">
                <div class="col-md-12">
                    <div class="box">
                        <div class="box-header">
                            <h3 class="box-title">{{$pageTitle}}</h3>
                        </div>
                        <!-- /.box-header -->
                        <div class="box-body table-responsive no-padding">
                            <table id="example1" class="table table-bordered table-striped text-center table-cards">
                                <thead>
                                <tr>
                                    <th>Sl No</th>
                                    <th style="background: rgb(126, 172, 206);">Name</th>
                                    <th>Amount</th>
                                    <th>Type</th>
                                    <th>Month & Year</th>
                                    <th>Note</th>
                                    <th>Payment Details</th>
                                    <th>Added By</th>
                                    <th>Action</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($data) > 0)
                                    @php $total_rows = 1; @endphp
                                    @foreach($data as $values)
                                        <tr>
                                            <td style="vertical-align: middle;" class="card-hide">{{ $total_rows }}</td>
                                            <td style="vertical-align: middle;" class="card-head">
                                                <img src="{{ URL::to('uploads/member/'.$values->image_link) }}" class="img-circle" style="width:50px;height:50px;" alt="User Image"><br>
                                                {{ $values->name }}<br>{{ $values->mobile }}
                                            </td>
                                            <td style="vertical-align: middle;" class="text-right card-strong" data-label="Amount" data-order="{{ $values->amount }}">{{ number_format($values->amount, 2) }}</td>
                                            <td style="vertical-align: middle;" data-label="Type">
                                                {{ $values->amount == 2100 ? 'Monthly With Due' : $values->type }}
                                                <br><small class="text-muted">{{ $accountNames[$values->account_id] ?? 'No account' }}</small>
                                            </td>
                                            <td style="vertical-align: middle;" data-label="For">{{ $values->month }}-{{ $values->year }}</td>
                                            <td style="vertical-align: middle;" data-label="Note">{{ $values->note }}</td>
                                            <td style="vertical-align: middle;" data-label="Payment">
                                                {{ $values->payment_time }}<br>
                                                {{ $values->payment_day }}<br>
                                                Paid: {{ $values->payment_date ? date('d-m-Y', strtotime($values->payment_date)) : '' }}
                                            </td>
                                            <td style="vertical-align: middle;" data-label="Added by" class="deposit-added-by">
                                                <img src="{{ URL::to('uploads/member/'.$values->created_image_link) }}" class="img-circle" style="width:50px;height:50px;" alt="User Image"><br>
                                                {{ $values->created_name }}
                                            </td>
                                            <td style="vertical-align: middle;" class="card-actions">
                                                @if (isset($Cancel) && $Cancel == 'Cancel')
                                                    @if (Auth::user()->type == 'Admin')
                                                        @include('backend.layout.post_button', ['action' => route('admin.deposit.rollback', $values->id), 'confirm' => 'Move to active deposit?', 'title' => 'Roll back', 'class' => '', 'style' => 'border:1px solid;padding:2px 5px;background:none;color:#3c8dbc;', 'icon' => 'fa-repeat'])
                                                    @endif

                                                    @if (Auth::user()->type == 'Admin')
                                                        @include('backend.layout.post_button', ['action' => route('admin.deposit.delete', $values->id), 'confirm' => 'Are you sure to permanently delete?', 'title' => 'Permanent delete', 'class' => '', 'style' => 'border:1px solid;padding:2px 5px;background:none;color:#3c8dbc;', 'icon' => 'fa-trash'])
                                                    @endif
                                                @else
                                                    @if (Auth::user()->type == 'Admin')
                                                        <a title="Edit" href="{{ route('admin.deposit.edit', $values->id) }}" style="border:1px solid;padding:2px 5px;"><i class="fa fa-edit"></i></a>
                                                        @include('backend.layout.post_button', ['action' => route('admin.deposit.destroy', $values->id), 'confirm' => 'Are you sure to Inactive?', 'title' => 'Inactive', 'class' => '', 'style' => 'border:1px solid;padding:2px 5px;background:none;color:#3c8dbc;', 'icon' => 'fa-ban'])
                                                    @endif
                                                @endif
                                            </td>
                                        </tr>
                                        @php $total_rows++; @endphp
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="9" style="background-color:#f2dede;color:#a94442;">No deposit data found!</td>
                                    </tr>
                                @endif
                                </tbody>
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
        /* Phones: the "Added by" photo is not needed in the card, the name is enough. */
        @media (max-width: 767px) {
            .table-cards td.deposit-added-by img, .table-cards td.deposit-added-by br { display: none; }
        }
    </style>
@endpush
