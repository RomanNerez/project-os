<?php

namespace App\Containers\AppSection\TimeEntry\UI\WEB\Requests;

use App\Ship\Parents\Requests\Request as ParentRequest;

final class CreateTimeEntryRequest extends ParentRequest
{
    /** @var array<string> */
    protected array $decode = [];

    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('project'));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'description' => ['required_without:task_id', 'nullable', 'string', 'max:255'],
            'task_id' => ['required_without:description', 'nullable', 'integer', 'exists:tasks,id'],
            'started_at' => ['required', 'date'],
            'stopped_at' => ['required', 'date', 'after_or_equal:started_at'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'description' => 'назва',
            'task_id' => 'задача',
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
            'description.required_without' => 'Вкажіть назву або оберіть задачу.',
            'description.max' => 'Назва має бути не довшою за 255 символів.',
            'task_id.required_without' => 'Оберіть задачу або вкажіть назву.',
            'task_id.exists' => 'Задачу не знайдено.',
            'started_at.required' => 'Вкажіть час початку.',
            'started_at.date' => 'Некоректний час початку.',
            'stopped_at.required' => 'Вкажіть час кінця.',
            'stopped_at.date' => 'Некоректний час кінця.',
            'stopped_at.after_or_equal' => 'Кінець не може бути раніше за початок.',
        ];
    }
}
