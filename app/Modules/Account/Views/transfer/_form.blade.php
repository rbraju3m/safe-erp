<div class="box-body">
    <div class="row">
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('from_account_id', 'From account', ['class' => 'col-form-label']) !!} <span style="color: red">*</span>
                {!! Form::select('from_account_id', $accounts, old('from_account_id'), ['class' => 'form-control', 'placeholder' => 'Choose account']) !!}
                <span style="color: red">{!! $errors->first('from_account_id') !!}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('to_account_id', 'To account', ['class' => 'col-form-label']) !!} <span style="color: red">*</span>
                {!! Form::select('to_account_id', $accounts, old('to_account_id'), ['class' => 'form-control', 'placeholder' => 'Choose account']) !!}
                <span style="color: red">{!! $errors->first('to_account_id') !!}</span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="form-group">
                {!! Form::label('amount', 'Amount', ['class' => 'col-form-label']) !!} <span style="color: red">*</span>
                {!! Form::text('amount', old('amount', isset($data) ? $data->amount : null), ['class' => 'form-control', 'placeholder' => 'e.g. 50,000']) !!}
                <span style="color: red">{!! $errors->first('amount') !!}</span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="form-group">
                {!! Form::label('transfer_date', 'Date', ['class' => 'col-form-label']) !!} <span style="color: red">*</span>
                {!! Form::date('transfer_date', old('transfer_date', isset($data) ? $data->transfer_date->format('Y-m-d') : date('Y-m-d')), ['class' => 'form-control', 'max' => date('Y-m-d')]) !!}
                <span style="color: red">{!! $errors->first('transfer_date') !!}</span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="form-group">
                {!! Form::label('status', 'Status', ['class' => 'col-form-label']) !!} <span style="color: red">*</span>
                {!! Form::select('status', ['active' => 'Active', 'inactive' => 'Inactive'], old('status'), ['class' => 'form-control']) !!}
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-10">
            <div class="form-group">
                {!! Form::label('note', 'Note', ['class' => 'col-form-label']) !!}
                {!! Form::text('note', old('note'), ['class' => 'form-control', 'placeholder' => 'e.g. Cash withdrawn for AGM, FDR opened, FDR matured']) !!}
            </div>
        </div>
        <div class="col-md-2">
            {!! Form::submit('Save', ['class' => 'btn btn-primary pull-right', 'style' => 'margin-top: 25px;']) !!}
        </div>
    </div>
    <p class="text-muted" style="font-size: 12px;">A transfer moves money between your own accounts; it is not income or expense.
        For a fixed deposit, add an FDR account and transfer the principal into it; transfer it back when it matures and enter the interest as Bank Profit on the FDR account.</p>
</div>
