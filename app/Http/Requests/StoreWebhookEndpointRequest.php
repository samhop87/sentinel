<?php

namespace App\Http\Requests;

use App\Models\WebhookEndpoint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWebhookEndpointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'exists:projects,id'],
            'name' => ['required', 'string', 'max:80'],
            'provider' => ['required', Rule::in([
                WebhookEndpoint::PROVIDER_SLACK,
                WebhookEndpoint::PROVIDER_DISCORD,
            ])],
            'webhook_url' => ['required', 'url', 'max:2000'],
        ];
    }
}
