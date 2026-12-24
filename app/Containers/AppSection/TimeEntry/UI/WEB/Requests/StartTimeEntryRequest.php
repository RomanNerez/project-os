<?php

namespace App\Containers\AppSection\TimeEntry\UI\WEB\Requests;

use App\Ship\Parents\Requests\Request as ParentRequest;

final class StartTimeEntryRequest extends ParentRequest
{
    protected array $decode = [];

    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('project'));
    }

    public function rules(): array
    {
        return [
            'description' => ['required_without:task_id', 'nullable', 'string', 'max:255'],
            'task_id' => ['required_without:description', 'nullable', 'integer', 'exists:tasks,id'],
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
        ];
    }
}
