<?php

use App\Api\Definitions;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\PasskeyController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\ResourceController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9a-fA-F]{8}(-[0-9a-fA-F]{4}){3}-[0-9a-fA-F]{12}');

Route::middleware(['auth', 'throttle:api'])->group(function (): void {
    Route::prefix('me')->controller(MeController::class)->group(function (): void {
        Route::middleware('can:own.read')->group(function (): void {
            Route::get('workload-survey', 'survey');
            Route::get('workloads', 'workloads');
            Route::get('staff-reviews', 'reviews');
            Route::get('export', 'export');
        });
        Route::middleware('can:own.write')->group(function (): void {
            Route::patch('workload-survey', 'saveSurvey');
            Route::post('workload-survey/submission', 'submitSurvey');
        });
        Route::post('step-up', 'stepUp');
    });
    Route::prefix('me')->controller(PasskeyController::class)->group(function (): void {
        Route::post('step-up/passkey/options', 'stepUpOptions')->block();
        Route::post('step-up/passkey', 'stepUp')->block();
        Route::middleware(['can:own.write', 'eduksx.step-up'])->group(function (): void {
            Route::post('passkeys/options', 'options')->block();
            Route::post('passkeys', 'store')->block();
            Route::delete('passkeys/{id}', 'destroy');
        });
    });

    Route::prefix('org')->group(function (): void {
        Route::controller(PlanController::class)->group(function (): void {
            Route::middleware('can:planning.read_school')->group(function (): void {
                Route::get('staffing-plans/{id}/calculation', 'calculation');
                Route::get('staffing-plans/{id}/matrix', 'matrix');
                Route::get('staffing-plans/{id}/workloads', 'workloads');
                Route::get('staffing-plans/{id}/checks', 'checks');
                Route::get('staffing-plans/{id}/vze-tool', 'vzeTool');
                Route::get('staffing-plans/{id}/target-hours', 'targetHours');
                Route::get('staff-members/{id}/workload', 'workload');
                Route::get('releases/{id}/comparison', 'comparison');
            });
            Route::post('staffing-plans/{id}/budget-lock', 'lockBudget')->middleware('can:releases.employ');
            Route::post('staffing-plans/{id}/care-release', 'releaseCare')->middleware('can:care.write');
            Route::post('staffing-plans/{id}/rollover', 'rollover')->middleware('can:parameters.write');
            Route::post('classes/{id}/lessons', 'createLessons')->middleware('can:planning.write');
            Route::middleware('can:releases.write')->group(function (): void {
                Route::post('staff-members/{id}/release', 'release');
                Route::post('releases/bulk', 'releaseMany');
                Route::post('releases/{id}/withdrawal', 'withdraw');
            });
            Route::middleware('can:releases.employ')->group(function (): void {
                Route::post('releases/{id}/employment', 'employ');
                Route::post('releases/{id}/acknowledgement', 'acknowledge');
            });
            Route::middleware('can:surveys.manage')->group(function (): void {
                Route::post('workload-surveys/invitations', 'invite');
                Route::post('workload-surveys/{id}/application', 'applySurvey');
            });
            Route::get('absences/{id}/substitutes', 'substitutes')->middleware('can:absences.write');
            Route::post('absences/{id}/reports', 'report')->middleware('can:absences.write');
        });
        Route::controller(SettingsController::class)->group(function (): void {
            Route::get('imprint', 'show')->middleware('can:system.read');
            Route::put('imprint', 'update')->middleware(['can:system.write', 'eduksx.step-up']);
        });
        Route::controller(UserController::class)->middleware('can:accounts.manage')->group(function (): void {
            Route::get('users', 'index');
            Route::middleware('eduksx.step-up')->group(function (): void {
                Route::post('users', 'store');
                Route::put('users/{id}', 'update');
                Route::put('users/{id}/active', 'setActive');
                Route::post('users/{id}/setup-link', 'setupLink');
                Route::delete('users/{id}/two-factor', 'resetTwoFactor');
            });
        });

        // Einheitliche Wege aller Ressourcen; das Recht prüft der Controller anhand der Beschreibung (App\Api\Definitions)
        foreach (Definitions::all() as $resource => $definition) {
            Route::controller(ResourceController::class)->prefix($resource)->group(function () use ($resource, $definition): void {
                Route::get('/', 'index')->defaults('resource', $resource);
                Route::get('{id}', 'show')->defaults('resource', $resource);
                if ($definition->isWritable()) {
                    Route::post('/', 'store')->defaults('resource', $resource);
                    Route::patch('{id}', 'update')->defaults('resource', $resource);
                    Route::delete('{id}', 'destroy')->defaults('resource', $resource);
                }
                if ($definition->usesTrash()) {
                    Route::post('{id}/restoration', 'restore')->defaults('resource', $resource);
                }
            });
        }
    });
});
