@extends('backend.layout.master')

@section('body')
    <div class="content-wrapper">
        <section class="content-header">
            <h1>{{ $ModuleTitle }}</h1>
            <ol class="breadcrumb">
                <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
                <li>
                    <a href="{{ route('admin.member.index') }}">{{ $ModuleTitle }} ></a>
                    <a href="{{ route('admin.member.create') }}">{{ $pageTitle }}</a>
                </li>
            </ol>

            <ol class="breadcrumb breadcrumbbutton">
                <a href="javascript:history.back()" class="btn btn-warning pull-right" style="margin-left: 5px;font-weight: bold;">Back</a>

                @if (Route::currentRouteName() != 'admin.member.inactive')
                    <a href="{{ route('admin.member.inactive') }}" class="btn btn-danger pull-right" style="margin-left: 5px;font-weight: bold;">Inactive Member</a>
                @endif

                @if (Route::currentRouteName() != 'admin.member.index')
                    <a href="{{ route('admin.member.index') }}" class="btn btn-success pull-right" style="margin-left: 5px;font-weight: bold;">Active Member</a>
                @endif

                @if (Route::currentRouteName() != 'admin.member.create' && Auth::user()->type == 'Admin')
                    <a href="{{ route('admin.member.create') }}" class="btn btn-primary pull-right" style="margin-left: 5px;font-weight: bold;">Add Member</a>
                @endif
            </ol>
        </section>

        <section class="content">
            @include('backend.layout.msg')

            <div class="row">
                <div class="col-md-12">
                    <div class="box">
                        <div class="box-header">
                            <h3 class="box-title">{{ $pageTitle }}</h3>
                        </div>

                        <div class="box-body table-responsive no-padding">
                            <table id="example1" class="table table-bordered table-striped text-center member-table">
                                <thead>
                                <tr>
                                    <th>Sl No</th>
                                    <th style="background: rgb(126, 172, 206);">Name</th>
                                    <th>ID</th>
                                    <th>Nominee</th>
                                    <th>Extra</th>
                                    <th>Details</th>
                                    <th>Type</th>
                                    <th>Action</th>
                                </tr>
                                </thead>

                                <tbody>
                                @forelse($data as $values)
                                    <tr>
                                        <td class="member-sl">{{ $loop->iteration }}</td>
                                        <td class="member-name">
                                            <a id="view_member_deposite" title="Member Total Deposite"
                                               data-href="{{ route('admin.member.show_deposit') }}"
                                               member_id="{{ $values->id }}">
                                                <img src="{{ asset('uploads/member/'.$values->image_link) }}" class="img-circle" style="width:50px;height:50px;cursor: pointer" alt="User Image"><br>
                                                {{ $values->name }}<br>{{ $values->mobile }}
                                            </a>
                                        </td>

                                        <td data-label="ID">{{ 'M-ID : '.$values->member_id }}<br>{{ 'N-ID : '.$values->national_id }}</td>
                                        <td data-label="Nominee">{{ $values->nominee }}<br>{{ 'N-ID : '.$values->nominee_n_id }}<br>{{ $values->nominee_mobile }}</td>
                                        <td data-label="Extra">{{ $values->religion }}<br>{{ $values->gender }}</td>
                                        <td data-label="Joined">{{ $values->join_time }}<br>{{ $values->join_day }}<br>{{ $values->join_date }}</td>

                                        <td data-label="Type">
                                            @php
                                                if ($values->type == 'Admin') {
                                                    $btnClass = 'btn-success';
                                                } elseif ($values->type == 'Chairman') {
                                                    $btnClass = 'btn-warning';
                                                } elseif ($values->type == 'General secretary') {
                                                    $btnClass = 'btn-primary';
                                                } else {
                                                    $btnClass = 'btn-danger';
                                                }
                                            @endphp

                                            <span class="btn {{ $btnClass }}">{{ $values->type }}</span>
                                        </td>

                                        <td class="member-actions" style="vertical-align: middle; text-align: center;">

                                            <!-- View Member -->
                                            <a title="View Member"
                                               id="view_member"
                                               data-href="{{ route('admin.member.show', $values->id) }}"
                                               member-id="{{ $values->id }}"
                                               class="btn btn-info btn-sm"
                                               style="margin-bottom: 2px;">
                                                <i class="fa fa-eye"></i>
                                            </a>

                                            @if (isset($Cancel) && $Cancel == 'Cancel')
                                                <!-- Rollback -->
                                                @if (Auth::user()->type == 'Admin')
                                                    @include('backend.layout.post_button', ['action' => route('admin.member.rollback', $values->id), 'confirm' => 'Move to active member?', 'title' => 'ROLL BACK', 'class' => 'btn btn-warning btn-sm', 'style' => 'margin-bottom: 2px;', 'icon' => 'fa-repeat'])
                                                @endif

                                                @if (Auth::user()->type == 'Admin')
                                                    <!-- Permanent Delete -->
                                                    <a href="{{ route('admin.member.delete', $values->id) }}"
                                                       title="Permanent delete"
                                                       class="btn btn-danger btn-sm"
                                                       style="margin-bottom: 2px;"
                                                       onclick="return confirm('Are you sure to permanently delete?')">
                                                        <i class="fa fa-trash"></i>
                                                    </a>
                                                @endif
                                            @else
                                                @if ((Auth::user()->type == 'Admin') || (Auth::user()->user_id == $values->id))
                                                    <!-- Edit -->
                                                    <a href="{{ route('admin.member.edit', $values->id) }}"
                                                       title="Edit"
                                                       class="btn btn-primary btn-sm"
                                                       style="margin-bottom: 2px;">
                                                        <i class="fa fa-edit"></i>
                                                    </a>
                                                @endif

                                                <a href="{{ route('admin.member.deposit_details', $values->id) }}"
                                                   title="Deposit details"
                                                   class="btn btn-success btn-sm"
                                                   style="margin-bottom: 2px;">
                                                    <i class="fa fa-asterisk"></i>
                                                </a>

                                                <!-- Inactive -->
                                                @if (Auth::user()->type == 'Admin')
                                                    @include('backend.layout.post_button', ['action' => route('admin.member.destroy', $values->id), 'confirm' => 'Are you sure to Inactive?', 'title' => 'Inactive', 'class' => 'btn btn-secondary btn-sm', 'style' => 'margin-bottom: 2px;', 'icon' => 'fa-ban'])
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="member-empty">No member found</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>
        </section>

        <!-- Modal -->
        <div class="modal fade" id="modal-lg">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" style="font-weight: bold;">Large Modal</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top:-29px;color:#000;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p>One fine body&hellip;</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('per_page_js')
    <style>
        /* Phones: one card per member instead of an 8-column table (search and paging still work). */
        @media (max-width: 767px) {
            .member-table, .member-table tbody { display: block; width: 100% !important; }
            .member-table tr, .member-table td { display: block; width: auto !important; }
            .member-table thead { display: none; }
            .member-table { border: 0; }
            .member-table > tbody > tr { border-bottom: 3px solid #ddd; padding: 8px 0 10px; background: #fff !important; }
            .table-responsive > .member-table > tbody > tr > td { white-space: normal; }
            .member-table > tbody > tr > td { border: 0 !important; padding: 3px 12px; text-align: right; overflow: hidden; }
            .member-table td[data-label]::before { content: attr(data-label); float: left; font-weight: 600; color: #555; margin-right: 12px; }
            .member-table td.member-sl { display: none; }
            .member-table td.member-name { text-align: center; font-size: 15px; font-weight: 600; padding-bottom: 6px; }
            .member-table td.member-actions { text-align: center !important; padding-top: 8px; }
            .member-table td.member-actions .btn { margin: 2px 1px !important; }
            /* The buttons are icons on desktop (with hover tips); spell out their names here. */
            .member-table td.member-actions .btn[title]::after { content: " " attr(title); font-size: 12px; }
            .member-table td.member-empty { text-align: center; }
        }
    </style>
@endpush
