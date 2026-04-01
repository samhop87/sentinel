<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TestWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'endpoint_id' => ['required', 'exists:webhook_endpoints,id'],
        ];
    }
}
