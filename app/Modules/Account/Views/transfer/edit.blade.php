@extends('backend.layout.master')

@section('body')
    <div class="content-wrapper">
        @include('Account::transfer._header')
        <section class="content">
            @include('backend.layout.msg')
            <div class="box box-default">
                <div class="box-header with-border"><h3 class="box-title">{{ $pageTitle }}</h3></div>
                {!! Form::model($data, ['method' => 'PATCH', 'route' => ['admin.transfer.update', $data->id]]) !!}
                @include('Account::transfer._form')
                {!! Form::close() !!}
            </div>
        </section>
    </div>
@endsection
