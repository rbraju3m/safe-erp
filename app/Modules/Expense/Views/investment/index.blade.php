<?php
use App\Modules\User\Models\User;
?>

@extends('backend.layout.master')

@section('body')

    <div class="content-wrapper">
        <section class="content-header">
            <h1>{{ $ModuleTitle }}</h1>

            <ol class="breadcrumb">
                <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
                <li>
                    <a href="{{ route('admin.investment.index') }}">{{ $ModuleTitle }} ></a>
                    <a href="{{ route('admin.investment.create') }}">{{ $pageTitle }}</a>
                </li>
            </ol>

            <ol class="breadcrumb breadcrumbbutton">
                <a href="javascript:history.back()" class="btn btn-warning waves-effect pull-right" style="margin-left: 3px; font-weight: bold;">Back</a>

                @if (Route::currentRouteName() != 'admin.investment.inactive')
                    <a href="{{ route('admin.investment.inactive') }}" class="btn btn-danger waves-effect pull-right" style="margin-left: 3px; font-weight: bold;">Inactive Investment</a>
                @endif

                @if (Route::currentRouteName() != 'admin.investment.index')
                    <a href="{{ route('admin.investment.index') }}" class="btn btn-success waves-effect pull-right" style="margin-left: 3px; font-weight: bold;">Active Investment</a>
                @endif

                @if (Route::currentRouteName() != 'admin.investment.create' && Auth::user()->type === 'Admin')
                    <a href="{{ route('admin.investment.create') }}" class="btn btn-primary waves-effect pull-right" style="margin-left: 3px; font-weight: bold;">Add Investment</a>
                @endif
            </ol>
        </section>

        <section class="content" style="margin-top: 50px">
            @include('backend.layout.msg')

            @isset($projectTotals)
                <div class="row">
                    <div class="col-md-12">
                        <div class="box box-success">
                            <div class="box-header with-border">
                                <h3 class="box-title">Project-wise Investment (active entries)</h3>
                            </div>
                            <div class="box-body table-responsive no-padding">
                                <table class="table table-bordered table-striped text-center table-cards">
                                    <thead>
                                    <tr>
                                        <th>Project</th>
                                        <th>Entries</th>
                                        <th>First Date</th>
                                        <th>Last Date</th>
                                        <th class="text-right">Total Invested</th>
                                        <th class="text-right">Returns Received</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse ($projectTotals as $pt)
                                        <tr>
                                            <td class="card-head">{{ $pt['project'] }}</td>
                                            <td data-label="Entries">{{ $pt['entries'] }}</td>
                                            <td data-label="First date">{{ optional($pt['first'])->format('d-M-Y') }}</td>
                                            <td data-label="Last date">{{ optional($pt['last'])->format('d-M-Y') }}</td>
                                            <td class="text-right card-strong" data-label="Total invested">{{ number_format($pt['total'], 2) }}</td>
                                            <td class="text-right" data-label="Returns received">{{ number_format($pt['returns'], 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-danger">No investment records found!</td></tr>
                                    @endforelse
                                    </tbody>
                                    <tfoot>
                                    <tr>
                                        <th colspan="4" class="text-right">Grand Total (subtracted from dashboard Net Cash)</th>
                                        <th class="text-right" data-label="Total invested">{{ number_format($grandTotal, 2) }}</th>
                                        <th class="text-right" data-label="Returns received">{{ number_format($projectTotals->sum('returns'), 2) }}</th>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endisset

            <div class="row">
                <div class="col-md-12">
                    <div class="box">
                        <div class="box-header">
                            <h3 class="box-title">{{ $pageTitle }}</h3>
                        </div>
                        <div class="box-body table-responsive no-padding">
                            <table id="example1" class="table table-bordered table-striped text-center table-cards">
                                <thead>
                                <tr>
                                    <th>Sl No</th>
                                    <th>Project</th>
                                    <th>Name</th>
                                    <th>Amount</th>
                                    <th>Note</th>
                                    <th>Date</th>
                                    <th>Added By</th>
                                    <th>Action</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach ($data as $index => $values)
                                    <tr>
                                        <td class="card-hide">{{ $index + 1 }}</td>
                                        <td data-label="Project">{{ optional($values->project)->name ?? '-' }}</td>
                                        <td class="card-head">
                                            @if ($values->image)
                                                <a href="{{ asset('uploads/investment/' . $values->image) }}" target="_blank" class="btn btn-primary btn-sm font-10" style="margin-top: 5px;">
                                                    <img src="{{ asset('uploads/investment/' . $values->image) }}" style="width: 50px; height: 50px;" alt="Investment Image">
                                                </a>
                                                <br>
                                            @endif
                                            {{ $values->name }}
                                        </td>
                                        <td class="text-right card-strong" data-label="Amount" data-order="{{ $values->amount }}">{{ number_format($values->amount, 2) }}</td>
                                        <td data-label="Note">{{ $values->note }}</td>
                                        <td data-label="Date">
                                            {{ optional($values->investment_date)->format('d-M-Y') }}
                                        </td>

                                        @php
                                            $user = User::find($values->created_by);
                                        @endphp
                                        <td data-label="Added by" class="card-text-only">
                                            @if ($user)
                                                <img src="{{ asset('uploads/member/' . $user->image_link) }}" onerror="this.onerror=null;this.src='{{ asset('uploads/member/default.png') }}';" class="img-circle" style="width: 50px; height: 50px;" alt="User Image"><br>
                                                {{ $user->name }} <br>
                                                {{ \Carbon\Carbon::parse($values->created_at)->format('d-M-Y h:i:s A') }}
                                            @else
                                                <span class="text-danger"></span>
                                            @endif
                                        </td>

                                        <td class="card-actions">
                                            @if (isset($Cancel) && $Cancel === 'Cancel')
                                                @if (Auth::user()->type == 'Admin')
                                                    @include('backend.layout.post_button', ['action' => route('admin.investment.rollback', $values->id), 'confirm' => 'Move to active investment?', 'title' => 'Roll back', 'class' => 'btn btn-sm btn-warning', 'icon' => 'fa-repeat'])
                                                @endif

                                                @if (Auth::user()->type === 'Admin')
                                                    @include('backend.layout.post_button', ['action' => route('admin.investment.delete', $values->id), 'confirm' => 'Are you sure to permanently delete?', 'title' => 'Permanent delete', 'class' => 'btn btn-sm btn-danger', 'icon' => 'fa-trash'])
                                                @endif
                                            @else
                                                @if (Auth::user()->type === 'Admin')
                                                    <a title="Edit" href="{{ route('admin.investment.edit', $values->id) }}" class="btn btn-sm btn-info">
                                                        <i class="fa fa-edit"></i>
                                                    </a>

                                                    @include('backend.layout.post_button', ['action' => route('admin.investment.destroy', $values->id), 'confirm' => 'Are you sure to make inactive?', 'title' => 'Inactive', 'class' => 'btn btn-sm btn-danger', 'icon' => 'fa-ban'])
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

@endsection
