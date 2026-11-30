<?php

namespace App\Http\Requests;

use App\CallType;
use App\Service;
use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IncidentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $report = $this->input('fireReport');
        if (!is_array($report)) return;
        // Earlier datetime-local controls stored JSON dates with T and optional seconds.
        $normalize = function ($value) {
            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?$/', $value)) {
                return str_replace('T', ' ', $value).(strlen($value) === 16 ? ':00' : '');
            }
            return $value;
        };
        foreach (['localized_at', 'fire_eliminated_at', 'elimination_at'] as $field) {
            if (array_key_exists($field, $report)) $report[$field] = $normalize($report[$field]);
        }
        foreach (['barrels' => 'time', 'fire_extinguishing_agents' => 'time', 'rtp' => 'datetime', 'gdzs' => 'datetime'] as $table => $field) {
            if (!isset($report[$table]) || !is_array($report[$table])) continue;
            foreach ($report[$table] as &$row) {
                if (is_array($row) && array_key_exists($field, $row)) $row[$field] = $normalize($row[$field]);
            }
            unset($row);
        }
        $this->merge(['fireReport' => $report]);
    }

    public function authorize(): bool
    {
        return $this->route('id')
            ? $this->user()->can('update', Incident::findOrFail($this->route('id')))
            : $this->user()->can('create', Incident::class);
    }

    public function isQuickCallAction(): bool
    {
        if ($this->route('id') || $this->integer('source_id') !== \App\SourceType::CALL->value) return false;
        $action = $this->input('actionType');
        $types = ['help' => CallType::HELP, 'false' => CallType::FALSE, 'child' => CallType::CHILD];
        return is_string($action) && isset($types[$action]) && $this->integer('call_type_id') === $types[$action]->value;
    }

    public function rules(): array
    {
        $requiredCardField = $this->isQuickCallAction()
            ? ['nullable']
            : [$this->route('id') ? 'sometimes' : 'required', 'required'];
        $rules = [
            'applicant_info' => ['sometimes', 'nullable', 'array'],
            'applicant_info.phone' => ['sometimes', 'nullable', 'string'],
            'training_session_id' => ['nullable', 'integer'],
            'actionType' => ['nullable', Rule::in(['help', 'false', 'child', 'complete', 'transfer'])],
            'complete_service' => ['nullable', Rule::in(['01', 'edds', 'gas'])],
            'source_id' => ['sometimes', 'integer', Rule::enum(\App\SourceType::class)],
            'call_type_id' => ['required', Rule::enum(CallType::class)],
            'incident_type_id' => [...$requiredCardField, 'integer', 'exists:incident_types,id'],
            'apartment_number' => ['nullable', 'regex:/^[0-9]+$/', 'integer', 'min:0', 'max:2147483647'],
            'eddsReport.elimination_datetime' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'district_id' => [...$requiredCardField, 'integer', 'exists:districts,id'],
            'incoming_number' => [$this->route('id') ? 'sometimes' : 'required'],
            'services' => ['sometimes', 'array'],
            'services.*' => ['integer', 'distinct', Rule::enum(Service::class)],
            'fireReport' => ['sometimes', 'nullable', 'array'],
            'gasReport' => ['sometimes', 'nullable', 'array'],
            'gasReport.id' => ['nullable', 'integer'],
            'gasReport.utility_id' => ['nullable', 'integer', 'exists:gas_utilities,id'],
            'gasReport.event_id' => ['nullable', 'integer', 'exists:gas_events,id'],
            'gasReport.message' => ['nullable', 'string'],
            'gasReport.instruction' => ['nullable', 'string'],
            'gasReport.measures' => ['nullable', 'string'],
            'gasReport.departed_at' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'gasReport.arrived_at' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'eddsReport' => ['sometimes', 'nullable', 'array'],
            'fireReport.id' => ['nullable', 'integer'],
            'eddsReport.id' => ['nullable', 'integer'],
            'eddsReport.results' => ['sometimes', 'array'],
            'eddsReport.responses' => ['sometimes', 'array', 'list'],
            'eddsReport.responses.*.department_name' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
            'eddsReport.responses.*.condition_id' => ['required', 'integer', 'between:1,4'],
            'eddsReport.responses.*.operator_name' => ['required', 'string', 'max:512'],
            'fireReport.departments' => ['sometimes', 'array'],
            'fireReport.departments.*.department_id' => ['required', 'integer', 'distinct', 'exists:firefighters_departments,id'],
            'fireReport.departments.*.condition_id' => ['required', 'integer', 'between:1,4'],
            'fireReport.departments.*.transitions' => ['sometimes', 'array'],
            'fireReport.departments.*.transitions.*' => ['integer', 'between:2,4'],
        ];
        foreach (['forces', 'dispatcher', 'measures'] as $field) {
            $rules['eddsReport.results.'.$field] = ['nullable', 'string'];
        }
        foreach (['results.departed_at', 'results.arrived_at', 'results.resolved_at', 'results.notified_at',
            'responses.*.requested_at', 'responses.*.accepted_at', 'responses.*.arrived_at', 'responses.*.completed_at'] as $field) {
            $rules['eddsReport.'.$field] = ['nullable', 'date_format:Y-m-d H:i:s'];
        }
        // Wall-clock values use config(app.timezone), not the browser timezone.
        foreach (['localized_at', 'fire_eliminated_at', 'elimination_at', 'departments.*.requested_at', 'departments.*.accepted_at', 'departments.*.arrived_at', 'departments.*.completed_at', 'barrels.*.time', 'fire_extinguishing_agents.*.time', 'rtp.*.datetime', 'gdzs.*.datetime'] as $field) {
            $rules['fireReport.'.$field] = ['nullable', 'date_format:Y-m-d H:i:s'];
        }
        foreach (['barrels', 'fire_extinguishing_agents', 'rtp', 'personnel', 'gdzs', 'info'] as $field) {
            $rules['fireReport.'.$field] = ['sometimes', 'nullable', 'array'];
        }
        return $rules;
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->isNotEmpty()) return;
            $action = $this->input('actionType');
            $type = CallType::from((int) $this->input('call_type_id'));
            $quick = ['help' => CallType::HELP, 'false' => CallType::FALSE, 'child' => CallType::CHILD];
            $defaultType = $this->user()->defaultCallType();
            $existingType = $this->route('id') ? Incident::findOrFail($this->route('id'))->call_type_id : null;
            $quickCall = isset($quick[$action ?? '']) && $type === $quick[$action] && $this->integer('source_id', 1) === 2;
            if ($defaultType && $type !== $defaultType && $type !== $existingType && !$quickCall) {
                $validator->errors()->add('call_type_id', 'Тип вызова недоступен для роли пользователя.');
            }

            if ($action && $this->route('id')) $validator->errors()->add('actionType', 'Действие создания недоступно для существующей карточки.');
            if (isset($quick[$action ?? '']) && ($type !== $quick[$action] || $this->integer('source_id', 1) !== 2)) $validator->errors()->add('actionType', 'Быстрое действие доступно только при принятом звонке с соответствующим типом вызова.');
            if ($action === 'transfer' && !$type->hasRelatedService()) $validator->errors()->add('actionType', 'Выберите профильный тип вызова.');
            if ($action === 'complete' && $type->hasRelatedService()) $validator->errors()->add('actionType', 'Завершение относится к собственной службе.');
        }];
    }

    public function messages(): array
    {
        return ['date_format' => 'Укажите корректную дату и время.', 'distinct' => 'Отделение уже добавлено.', 'required' => 'Не заполнены обязательные поля.'];
    }
}
