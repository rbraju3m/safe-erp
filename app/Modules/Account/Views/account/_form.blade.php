<div class="box-body">
    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                {!! Form::label('name', 'Account name', ['class' => 'col-form-label']) !!} <span style="color: red">*</span>
                {!! Form::text('name', old('name'), ['class' => 'form-control', 'placeholder' => 'e.g. Trust Bank']) !!}
                <span style="color: red">{!! $errors->first('name') !!}</span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="form-group">
                {!! Form::label('type', 'Type', ['class' => 'col-form-label']) !!} <span style="color: red">*</span>
                {!! Form::select('type', array_combine(\App\Modules\Account\Models\Account::TYPES, \App\Modules\Account\Models\Account::TYPES), old('type'), ['class' => 'form-control']) !!}
                <span style="color: red">{!! $errors->first('type') !!}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('bank_name', 'Bank / branch', ['class' => 'col-form-label']) !!}
                {!! Form::text('bank_name', old('bank_name'), ['class' => 'form-control']) !!}
                <span style="color: red">{!! $errors->first('bank_name') !!}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('account_no', 'Account no.', ['class' => 'col-form-label']) !!}
                {!! Form::text('account_no', old('account_no'), ['class' => 'form-control']) !!}
                <span style="color: red">{!! $errors->first('account_no') !!}</span>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('opening_balance', 'Opening balance', ['class' => 'col-form-label']) !!} <span style="color: red">*</span>
                {!! Form::text('opening_balance', old('opening_balance', isset($data) ? $data->opening_balance : 0), ['class' => 'form-control', 'placeholder' => 'Balance on the statement']) !!}
                <span style="color: red">{!! $errors->first('opening_balance') !!}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('opening_date', 'Opening balance date', ['class' => 'col-form-label']) !!}
                {!! Form::date('opening_date', old('opening_date', isset($data) && $data->opening_date ? $data->opening_date->format('Y-m-d') : null), ['class' => 'form-control', 'max' => date('Y-m-d')]) !!}
                <span style="color: red">{!! $errors->first('opening_date') !!}</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                {!! Form::label('note', 'Note', ['class' => 'col-form-label']) !!}
                {!! Form::textarea('note', old('note'), ['class' => 'form-control', 'rows' => 2]) !!}
            </div>
        </div>
        <div class="col-md-2">
            <div class="form-group">
                {!! Form::label('status', 'Status', ['class' => 'col-form-label']) !!} <span style="color: red">*</span>
                {!! Form::select('status', ['active' => 'Active', 'inactive' => 'Inactive'], old('status'), ['class' => 'form-control']) !!}
            </div>
        </div>
    </div>
    <p class="text-muted" style="font-size: 12px;">
        Opening balance = the balance shown on the bank statement (or the cash counted) at the <strong>end</strong> of the opening date.
        Everything dated on or before that date is already inside it; entries dated after it are added from the records linked to this account.
    </p>
    <div class="row">
        <div class="col-md-12">
            {!! Form::submit('Save', ['class' => 'btn btn-primary pull-right']) !!}
        </div>
    </div>
</div>
