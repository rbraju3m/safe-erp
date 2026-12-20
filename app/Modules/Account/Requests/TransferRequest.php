<?php

namespace App\Modules\Account\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation()
    {
        if ($this->has('amount')) {
            $this->merge(['amount' => str_replace([',', ' '], '', (string) $this->input('amount'))]);
        }
    }

    public function rules()
    {
        $account = $this->route('id') ? 'exists:accounts,id' : 'exists:accounts,id,status,active';
        return [
            'from_account_id' => ['required', 'integer', $account],
            'to_account_id'   => ['required', 'integer', $account, 'different:from_account_id'],
            'amount'          => 'required|numeric|min:0.01|max:9999999999',
            'transfer_date'   => 'required|date|before_or_equal:today',
            'note'            => 'nullable|string',
            'status'          => 'required|in:active,inactive',
        ];
    }

    public function messages()
    {
        return [
            'to_account_id.different' => 'Choose two different accounts.',
            'amount.numeric'          => 'Amount must be a number, e.g. 50000 or 50,000.',
        ];
    }
}
