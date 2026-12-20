@extends('backend.layout.master')

@section('body')
    <div class="content-wrapper">
        @include('Account::transfer._header')

        <section class="content">
            @include('backend.layout.msg')
            <div class="box">
                <div class="box-header"><h3 class="box-title">{{ $pageTitle }}</h3></div>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-bordered table-striped text-center table-cards">
                        <thead>
                        <tr>
                            <th>Date</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Amount</th>
                            <th>Note</th>
                            <th>Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($data as $t)
                            <tr>
                                <td class="card-head">{{ $t->transfer_date->format('d-M-Y') }}</td>
                                <td data-label="From">{{ optional($t->fromAccount)->name }}</td>
                                <td data-label="To">{{ optional($t->toAccount)->name }}</td>
                                <td class="text-right card-strong" data-label="Amount">{{ number_format($t->amount, 2) }}</td>
                                <td data-label="Note">{{ $t->note }}</td>
                                <td class="card-actions">
                                    @if (Auth::user()->type == 'Admin')
                                        @if (isset($Cancel))
                                            @include('backend.layout.post_button', ['action' => route('admin.transfer.rollback', $t->id), 'confirm' => 'Make this transfer active again?', 'title' => 'Roll back', 'class' => 'btn btn-sm btn-warning', 'icon' => 'fa-repeat'])
                                            @include('backend.layout.post_button', ['action' => route('admin.transfer.delete', $t->id), 'confirm' => 'Delete this transfer permanently?', 'title' => 'Permanent delete', 'class' => 'btn btn-sm btn-danger', 'icon' => 'fa-trash'])
                                        @else
                                            <a title="Edit" href="{{ route('admin.transfer.edit', $t->id) }}" class="btn btn-sm btn-info"><i class="fa fa-edit"></i></a>
                                            @include('backend.layout.post_button', ['action' => route('admin.transfer.destroy', $t->id), 'confirm' => 'Make this transfer inactive?', 'title' => 'Inactive', 'class' => 'btn btn-sm btn-danger', 'icon' => 'fa-ban'])
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No transfers.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
@endsection
