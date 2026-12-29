<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $businessNames = collect($this->input('business_names', []))
            ->filter(fn ($name): bool => is_string($name))
            ->map(fn (string $name): string => trim($name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $financials = collect($this->input('business_financials', []))
            ->map(fn ($row): array => [
                'name' => is_string($row['name'] ?? null) ? trim($row['name']) : '',
                'expected_sales' => max(0, (int) ($row['expected_sales'] ?? 0)),
                'total_expenses' => max(0, (int) ($row['total_expenses'] ?? 0)),
            ])
            ->filter(fn (array $row): bool => $row['name'] !== '')
            ->values()
            ->all();

        $this->merge(['business_names' => $businessNames, 'business_financials' => $financials]);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isEmployee() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:corporation,government,individual,organization,other'],
            'department' => ['nullable', 'string', 'max:255'],
            'business_names' => ['nullable', 'array', 'max:100'],
            'business_names.*' => ['required', 'string', 'max:255', 'distinct'],
            'business_financials' => ['nullable', 'array', 'max:100'],
            'business_financials.*.name' => ['required', 'string', 'max:255'],
            'business_financials.*.expected_sales' => ['nullable', 'integer', 'min:0'],
            'business_financials.*.total_expenses' => ['nullable', 'integer', 'min:0'],
            'phone' => ['nullable', 'string', 'max:30'],
            'postal_code' => ['nullable', 'string', 'max:12'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'proposal_status' => ['sometimes', 'required', 'in:uncontacted,approaching,proposing,won,lost,on_hold'],
            'next_action_date' => ['nullable', 'date'],
            'proposal_notes' => ['nullable', 'string', 'max:5000'],
            'sales_owner_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', 'employee')
                    ->where('account_status', 'active')),
            ],
            'contacts' => ['nullable', 'array'],
            'contacts.*.id' => ['nullable', 'integer', 'exists:client_contacts,id'],
            'contacts.*.position' => ['nullable', 'string', 'max:255'],
            'contacts.*.name' => ['required', 'string', 'max:255'],
            'contacts.*.mobile' => ['nullable', 'string', 'max:30'],
            'contacts.*.email' => ['nullable', 'email', 'max:255'],
            'contacts.*.is_retired' => ['nullable', 'boolean'],
        ];
    }
}
