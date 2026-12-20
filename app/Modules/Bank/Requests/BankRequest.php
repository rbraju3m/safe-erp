<?php

namespace App\Modules\Bank\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
// use App\Modules\Expense\Models\Expense;


class BankRequest extends FormRequest
{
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
            'image_link' => 'nullable|image|max:5120',
        ];
    }

    public function messages()
    {
        return [
            'amount.numeric'          => 'Amount must be a number, e.g. 1500 or 1,500.50.',
            'ex_date.before_or_equal' => 'Date can\'t be in the future.',
            'image_link.max'          => 'Image must be smaller than 5MB.',
        ];
    }
}