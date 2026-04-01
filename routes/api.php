<?php

use App\Http\Controllers\IngestEventController;
use Illuminate\Support\Facades\Route;

Route::post('/ingest/events', IngestEventController::class)->name('api.ingest.events');
