<?php

namespace App\Containers\AppSection\TimeEntry\UI\WEB\Requests;

use App\Ship\Parents\Requests\Request as ParentRequest;

final class UpdateTimeEntryRequest extends ParentRequest
{
    protected array $decode = [];

    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('project'));
    }

    public function rules(): array
    {
        return [
            'description' => ['sometimes', 'required', 'string', 'max:255'],
            'started_at' => ['required', 'date'],
            'stopped_at' => ['required', 'date', 'after:started_at'],
        ];
    }

    public function attributes(): array
    {
        return [
            'description' => 'назва',
            'started_at' => 'початок',
            'stopped_at' => 'кінець',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.required' => 'Вкажіть назву.',
            'description.max' => 'Назва має бути не довшою за 255 символів.',
            'started_at.required' => 'Вкажіть час початку.',
            'started_at.date' => 'Некоректний час початку.',
            'stopped_at.required' => 'Вкажіть час кінця.',
            'stopped_at.date' => 'Некоректний час кінця.',
            'stopped_at.after' => 'Кінець має бути пізніше за початок.',
        ];
    }
}
