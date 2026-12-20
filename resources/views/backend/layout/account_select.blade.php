{{--
    "Account" select for money records (deposit, expense, bank entry, investment, member payout).
    Lists active accounts plus the record's own account. Optional: 'label', 'col' (bootstrap width).
--}}
@php
    $accountOptions = \App\Modules\Account\Models\Account::optionsIncluding(isset($data) ? $data->account_id : null);
@endphp
<div class="col-md-{{ $col ?? 3 }}">
    <div class="form-group">
        {!! Form::label('account_id', $label ?? 'Account (paid into / out of)', ['class' => 'col-form-label']) !!}
        @unless (isset($data)) <span style="color: red">*</span> @endunless
        {!! Form::select('account_id', $accountOptions, old('account_id', isset($data) ? $data->account_id : null), ['class' => 'form-control', 'placeholder' => isset($data) ? 'Not linked' : 'Choose account']) !!}
        <span style="color: red">{!! $errors->first('account_id') !!}</span>
    </div>
</div>
