<?php

namespace App\Modules\Deposit\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Modules\Deposit\Models\Deposit;

class DepositRequest extends FormRequest
{
    public const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July',
        'August', 'September', 'October', 'November', 'December'];
    public const TYPES = ['Monthly', 'Monthly With Due', 'Yearly', 'Registration', 'Other'];

    public function authorize()
    {
        return true;
    }

    /** Accept "1,000" or " 1000 " as 1000. */
    protected function prepareForValidation()
    {
        if ($this->has('amount')) {
            $this->merge(['amount' => str_replace([',', ' '], '', (string) $this->input('amount'))]);
        }
    }

    public function rules()
    {
        return [
            // Only active members can receive a new deposit; an existing deposit keeps its member.
            'member_id'    => ['required', 'integer', $this->route('id')
                ? 'exists:member,id'
                : 'exists:member,id,status,active'],
            'month'        => 'required|in:' . implode(',', self::MONTHS),
            'year'         => 'required|integer|between:2019,' . (date('Y') + 1),
            'type'         => 'required|in:' . implode(',', self::TYPES),
            'amount'       => 'required|numeric|min:1|max:9999999',
            'payment_date' => 'required|date|before_or_equal:today',
            'status'       => 'required|in:active,inactive',
            'note'         => 'nullable|string',
            // Required for new entries; an older record may stay unlinked (it's inside an opening balance).
            'account_id'   => [$this->route('id') ? 'nullable' : 'required', 'integer', 'exists:accounts,id'],
        ];
    }

    public function messages()
    {
        return [
            'account_id.required' => 'Choose the account the money went into or came out of.',
            'member_id.exists'             => 'Choose an active member.',
            'amount.numeric'               => 'Amount must be a number, e.g. 2000 or 2,000.',
            'payment_date.before_or_equal' => 'Payment date can\'t be in the future.',
        ];
    }

    /**
     * Block a second active deposit for the same thing:
     * one Monthly per member per month, one Yearly per member per year, one Registration per member.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->any() || $this->input('status') !== 'active') {
                return;
            }
            $type = $this->input('type');
            $q = Deposit::where('status', 'active')
                ->where('member_id', $this->input('member_id'))
                ->when($this->route('id'), fn ($q, $id) => $q->where('id', '!=', $id));

            if (in_array($type, ['Monthly', 'Monthly With Due'])) {
                $q->whereIn('type', ['Monthly', 'Monthly With Due'])
                  ->where('year', $this->input('year'))->where('month', $this->input('month'));
                $what = "a monthly deposit for {$this->input('month')} {$this->input('year')}";
            } elseif ($type === 'Yearly') {
                $q->where('type', 'Yearly')->where('year', $this->input('year'));
                $what = "a yearly deposit for {$this->input('year')}";
            } elseif ($type === 'Registration') {
                $q->where('type', 'Registration');
                $what = 'a registration fee';
            } else {
                return;
            }

            if ($existing = $q->first()) {
                $validator->errors()->add('type', "This member already has {$what} (deposit #{$existing->id}, "
                    . number_format($existing->amount, 2) . '). Edit that one instead.');
            }
        });
    }
}
