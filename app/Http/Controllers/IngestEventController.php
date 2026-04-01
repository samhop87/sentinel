<?php

namespace App\Http\Controllers;

use App\Http\Requests\IngestEventRequest;
use App\Models\ProjectKey;
use App\Services\IngestEventService;
use Illuminate\Http\JsonResponse;

class IngestEventController extends Controller
{
    public function __invoke(IngestEventRequest $request, IngestEventService $ingest): JsonResponse
    {
        $projectKey = ProjectKey::query()
            ->where('key', (string) $request->header('X-Project-Key'))
            ->where('is_active', true)
            ->first();

        if ($projectKey === null) {
            return response()->json([
                'message' => 'Invalid project key.',
            ], 401);
        }

        return response()->json($ingest->ingest($projectKey, $request->validated()), 202);
    }
}
