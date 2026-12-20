<?php

namespace App\Modules\Bank\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
// use App\Modules\Expense\Models\Expense;


class BankRequest extends FormRequest
{
    /** Categories allowed for each type. Profit sharing uses Bank Interest, Investment Return and
     *  Other Income; Fee Income (fees kept by the society) is not shared. */
    public const CATEGORIES = [
        'Profit'  => ['Bank Interest', 'Investment Return', 'Other Income', 'Fee Income'],
        'Expense' => ['Bank Charge', 'Tax / Excise Duty'],
    ];

    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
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
            'name'       => 'required|string|max:255',
            'type'       => 'required|in:Profit,Expense',
            'amount'     => 'required|numeric|min:0.01|max:9999999999',
            'ex_date'    => 'required|date|before_or_equal:today',
            'status'     => 'required|in:active,inactive',
            'note'       => 'nullable|string',
            // Required for new entries; an older record may stay unlinked (it's inside an opening balance).
            'account_id'   => [$this->route('id') ? 'nullable' : 'required', 'integer', 'exists:accounts,id'],
            'category'     => 'required|in:' . implode(',', array_merge(self::CATEGORIES['Profit'], self::CATEGORIES['Expense'])),
            'project_id'   => 'nullable|required_if:category,Investment Return|integer|exists:projects,id',
            'image_link' => 'nullable|image|max:5120',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $type = $this->input('type');
            if (!$validator->errors()->hasAny(['type', 'category']) && isset(self::CATEGORIES[$type])
                && !in_array($this->input('category'), self::CATEGORIES[$type], true)) {
                $validator->errors()->add('category', "Category for {$type} must be one of: " . implode(', ', self::CATEGORIES[$type]) . '.');
            }
        });
    }

    protected function passedValidation()
    {
        if ($this->input('category') !== 'Investment Return') {
            $this->merge(['project_id' => null]);
        }
    }

    public function messages()
    {
        return [
            'account_id.required' => 'Choose the account the money went into or came out of.',
            'amount.numeric'          => 'Amount must be a number, e.g. 1500 or 1,500.50.',
            'ex_date.before_or_equal' => 'Date can\'t be in the future.',
            'image_link.max'          => 'Image must be smaller than 5MB.',
            'project_id.required_if'  => 'Choose the project this return came from.',
        ];
    }
}