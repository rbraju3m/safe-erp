<?php

namespace App\Modules\Account\Requests;

use App\Modules\Account\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation()
    {
        if ($this->has('opening_balance')) {
            $v = str_replace([',', ' '], '', (string) $this->input('opening_balance'));
            $this->merge(['opening_balance' => $v === '' ? 0 : $v]);
        }
    }

    public function rules()
    {
        return [
            'name'            => ['required', 'string', 'max:100', Rule::unique('accounts', 'name')->ignore($this->route('id'))],
            'type'            => 'required|in:' . implode(',', Account::TYPES),
            'bank_name'       => 'nullable|string|max:150',
            'account_no'      => 'nullable|string|max:100',
            'opening_balance' => 'required|numeric|min:-9999999999|max:9999999999',
            'opening_date'    => 'nullable|date|before_or_equal:today',
            'note'            => 'nullable|string',
            'status'          => 'required|in:active,inactive',
        ];
    }

    /** A non-zero opening balance needs the date it was read from the statement. */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (!$validator->errors()->has('opening_balance') && (float) $this->input('opening_balance') != 0
                && !$this->filled('opening_date')) {
                $validator->errors()->add('opening_date', 'Give the date of the opening balance (the statement date).');
            }
        });
    }

    public function messages()
    {
        return [
            'opening_balance.numeric'      => 'Opening balance must be a number, e.g. 1250000 or 12,50,000.50.',
        ];
    }
}
