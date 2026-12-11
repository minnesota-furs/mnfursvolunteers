<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreditEventHoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'signups' => ['required', 'array', 'min:1'],
            'signups.*' => ['string', 'regex:/^\d+:\d+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'signups.required' => 'Select at least one volunteer to credit.',
            'signups.min' => 'Select at least one volunteer to credit.',
            'signups.*.regex' => 'One of the selected signups is invalid.',
        ];
    }

    /**
     * The selected signups as shift/user id pairs.
     *
     * @return array<int, array{shift_id: int, user_id: int}>
     */
    public function selectedSignups(): array
    {
        return collect($this->validated('signups'))
            ->unique()
            ->map(function (string $pair): array {
                [$shiftId, $userId] = explode(':', $pair);

                return ['shift_id' => (int) $shiftId, 'user_id' => (int) $userId];
            })
            ->values()
            ->all();
    }
}
