<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\IssueController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\WebhookSettingsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/issues');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('session.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');

    Route::get('/issues', [IssueController::class, 'index'])->name('issues.index');
    Route::get('/issues/{issue}', [IssueController::class, 'show'])->name('issues.show');
    Route::post('/issues/{issue}/resolve', [IssueController::class, 'resolve'])->name('issues.resolve');
    Route::post('/issues/{issue}/reopen', [IssueController::class, 'reopen'])->name('issues.reopen');

    Route::get('/settings/webhooks', [WebhookSettingsController::class, 'index'])->name('settings.webhooks.index');
    Route::post('/settings/webhooks', [WebhookSettingsController::class, 'store'])->name('settings.webhooks.store');
    Route::post('/settings/webhooks/test', [WebhookSettingsController::class, 'test'])->name('settings.webhooks.test');
});
