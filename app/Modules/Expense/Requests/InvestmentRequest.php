<?php

namespace App\Modules\Expense\Requests;

use Illuminate\Foundation\Http\FormRequest;


class InvestmentRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    /**
     * Accept amounts typed as 1,00,000 / 100,000 / "500000 " — strip separators before validating.
     */
    protected function prepareForValidation()
    {
        if ($this->has('amount')) {
            $this->merge([
                'amount' => str_replace([',', ' '], '', (string) $this->input('amount')),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'project_id'      => 'required|exists:projects,id',
            'name'            => 'required|string|max:255',
            'amount'          => 'required|numeric|min:0.01|max:9999999999',
            'investment_date' => 'required|date',
            'status'          => 'required|in:active,inactive',
            'note'            => 'nullable|string',
            // Required for new entries; an older record may stay unlinked (it's inside an opening balance).
            'account_id'      => [$this->route('id') ? 'nullable' : 'required', 'integer', 'exists:accounts,id'],
            'image'           => 'nullable|image|max:5120',
        ];
    }

    public function messages()
    {
        return [
            'account_id.required' => 'Choose the account the money went into or came out of.',
            'amount.numeric' => 'Amount must be a number (e.g. 100000 or 1,00,000).',
            'image.max'      => 'Image size must be less than 5MB.',
        ];
    }
}
