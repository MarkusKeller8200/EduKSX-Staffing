<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasskeyLoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Pages\AdminPages;
use App\Http\Controllers\Pages\ExportController;
use App\Http\Controllers\Pages\OwnPages;
use App\Http\Controllers\Pages\PersonnelPages;
use App\Http\Controllers\Pages\PlanningPages;
use App\Http\Controllers\Pages\ProcessPages;
use App\Http\Controllers\Pages\PublicPages;
use App\Http\Controllers\Pages\SettingsPages;
use Illuminate\Support\Facades\Route;

// Anmeldung (KONZEPT-ANMELDUNG §3)
Route::middleware('guest')->group(function (): void {
    Route::get('/anmelden', [LoginController::class, 'create'])->name('login');
    Route::post('/anmelden', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/anmelden/code', [TwoFactorController::class, 'challenge'])->name('login.code');
    Route::post('/anmelden/code', [TwoFactorController::class, 'verify'])->middleware('throttle:login')->name('login.verify');
    Route::controller(PasskeyLoginController::class)->middleware('throttle:login')->group(function (): void {
        Route::post('/anmelden/passkey/optionen', 'options')->block()->name('login.passkey.options');
        Route::post('/anmelden/passkey', 'store')->block()->name('login.passkey');
    });
    Route::get('/anmelden/passwort/{user}', [PasswordController::class, 'show'])->whereUuid('user')->name('password.setup');
    Route::post('/anmelden/passwort/{user}', [PasswordController::class, 'store'])->whereUuid('user')->middleware('throttle:login')->name('password.store');
});
// zweiter Faktor einrichten: im ersten Schritt der Anmeldung oder angemeldet unter «Konto»
Route::get('/anmelden/einrichten', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
Route::post('/anmelden/einrichten', [TwoFactorController::class, 'confirm'])->middleware('throttle:login')->name('two-factor.confirm');

Route::middleware('auth')->group(function (): void {
    Route::post('/abmelden', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/anmelden/wiederherstellung', [TwoFactorController::class, 'codes'])->name('two-factor.codes');
    Route::put('/konto/passwort', [PasswordController::class, 'update'])->middleware('throttle:login')->name('password.update');

    Route::get('/uebersicht', [PlanningPages::class, 'overview'])->name('overview');
    Route::controller(OwnPages::class)->middleware('can:own.read')->group(function (): void {
        Route::get('/meine/umfrage', 'survey')->name('own.survey');
        Route::get('/meine/pensum', 'workload')->name('own.workload');
        Route::get('/konto', 'account')->name('account');
    });

    Route::prefix('planung')->middleware('can:planning.read_school')->group(function (): void {
        Route::controller(PlanningPages::class)->group(function (): void {
            Route::get('/stellenplan', 'staffing')->name('planning.staffing');
            Route::get('/vze-tool', 'vzeTool')->name('planning.vze-tool');
            Route::get('/klassen', 'classes')->name('planning.classes');
            Route::get('/unterricht', 'lessons')->name('planning.lessons');
            Route::get('/matrix', 'matrix')->name('planning.matrix');
            Route::get('/personen', 'members')->name('planning.members');
            Route::get('/personen/{id}', 'member')->whereUuid('id')->name('planning.member');
            Route::get('/berufsauftrag', 'duties')->name('planning.duties');
            Route::get('/ressourcen', 'resources')->name('planning.resources');
            Route::get('/listen', 'lists')->name('planning.lists');
            Route::get('/freigaben', 'releases')->name('planning.releases');
        });
        Route::get('/export', ExportController::class)->name('planning.export');
    });

    Route::prefix('ablaeufe')->controller(ProcessPages::class)->group(function (): void {
        Route::get('/jahresablauf', 'deadlines')->middleware('can:planning.read_school')->name('process.deadlines');
        Route::get('/umfrage', 'survey')->middleware('can:surveys.manage')->name('process.survey');
        Route::get('/stellvertretungen', 'absences')->middleware('can:absences.read')->name('process.absences');
        Route::get('/mutationen', 'changes')->middleware('can:planning.read_school')->name('process.changes');
        Route::get('/tagesstrukturen', 'care')->middleware('can:care.read_school')->name('process.care');
    });

    Route::prefix('personal')->controller(PersonnelPages::class)->group(function (): void {
        Route::get('/gespraeche', 'reviews')->middleware('can:dossier.read')->name('personnel.reviews');
        // Schulleitung: ganzes Dossier; Schulverwaltung: nur Anstellung und Freigegebenes (SchoolAccess)
        Route::get('/dossier', 'dossier')->middleware('can.any:dossier.read,dossier.employment')->name('personnel.dossier');
    });

    Route::prefix('einstellungen')->controller(SettingsPages::class)->group(function (): void {
        Route::middleware('can:planning.read_school')->group(function (): void {
            Route::get('/vorgaben', 'parameters')->name('settings.parameters');
            Route::get('/lektionentafeln', 'lessonTables')->name('settings.lesson-tables');
        });
        Route::get('/schuljahre', 'schools')->middleware('can:parameters.write')->name('settings.schools');
        Route::get('/papierkorb', 'trash')->middleware('can.any:planning.write,absences.write,changes.write,dossier.write,dossier.employment')->name('settings.trash');
    });

    Route::prefix('admin')->controller(AdminPages::class)->group(function (): void {
        Route::get('/benutzer', 'users')->middleware('can:accounts.manage')->name('admin.users');
        Route::get('/system', 'system')->middleware('can:system.read')->name('admin.system');
    });
});

// Pflichtseiten ohne Anmeldung, ohne Personendaten
Route::controller(PublicPages::class)->group(function (): void {
    Route::get('/hilfe', 'help')->name('help');
    Route::get('/hilfe/gesetze', 'laws')->name('help.laws');
    Route::get('/datenschutz', 'privacy')->name('privacy');
    Route::get('/rechtliches', 'legal')->name('legal');
    Route::get('/impressum', 'imprint')->name('imprint');
    Route::get('/ki', 'ai')->name('ai');
    Route::get('/versionen', 'versions')->name('versions');
    Route::get('/entwickler', 'developers')->name('developers');
    Route::get('/api/docs', 'api')->name('api.docs');
    Route::get('/sitemap', 'sitemap')->name('sitemap');
});
