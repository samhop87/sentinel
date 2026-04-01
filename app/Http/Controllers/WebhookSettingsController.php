<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWebhookEndpointRequest;
use App\Http\Requests\TestWebhookRequest;
use App\Models\WebhookEndpoint;
use App\Services\AlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WebhookSettingsController extends Controller
{
    public function index(): View
    {
        return view('issues.webhooks');
    }

    public function store(StoreWebhookEndpointRequest $request): RedirectResponse|JsonResponse
    {
        $endpoint = WebhookEndpoint::create($request->validated() + ['is_active' => true]);

        if ($request->wantsJson()) {
            return response()->json($endpoint, 201);
        }

        return back()->with('status', 'Webhook endpoint saved.');
    }

    public function test(TestWebhookRequest $request, AlertService $alerts): RedirectResponse|JsonResponse
    {
        $endpoint = WebhookEndpoint::query()->with('project')->findOrFail($request->integer('endpoint_id'));
        $alerts->sendTest($endpoint);

        if ($request->wantsJson()) {
            return response()->json(['status' => 'sent']);
        }

        return back()->with('status', 'Test notification sent.');
    }
}
