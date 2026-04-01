<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IngestEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'timestamp' => ['nullable', 'date'],
            'environment' => ['nullable', 'string', 'max:120'],
            'level' => ['nullable', 'string', 'max:30'],
            'message' => ['nullable', 'string'],
            'exception' => ['nullable', 'array'],
            'exception.class' => ['nullable', 'string', 'max:255'],
            'exception.message' => ['nullable', 'string'],
            'exception.stack' => ['nullable', 'array'],
            'exception.stack.*.file' => ['nullable', 'string'],
            'exception.stack.*.line' => ['nullable', 'integer'],
            'exception.stack.*.function' => ['nullable', 'string'],
            'exception.stack.*.class' => ['nullable', 'string'],
            'stack' => ['nullable', 'array'],
            'stack.*.file' => ['nullable', 'string'],
            'stack.*.line' => ['nullable', 'integer'],
            'stack.*.function' => ['nullable', 'string'],
            'stack.*.class' => ['nullable', 'string'],
            'request' => ['nullable', 'array'],
            'request.method' => ['nullable', 'string', 'max:20'],
            'request.url' => ['nullable', 'string', 'max:2000'],
            'request.route' => ['nullable', 'string', 'max:255'],
            'request.ip' => ['nullable', 'string', 'max:64'],
            'request.user_id' => ['nullable'],
            'tags' => ['nullable', 'array'],
            'context' => ['nullable', 'array'],
        ];
    }
}
