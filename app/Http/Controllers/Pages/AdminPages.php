<?php

namespace App\Http\Controllers\Pages;

use App\Console\Commands\PruneExpired;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Present;
use App\Models\School;
use App\Models\User;
use App\Support\AppVersion;
use App\Support\InstanceSettings;
use EduKSX\Core\Module;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Administration: Konten und Betrieb. */
class AdminPages extends Controller
{
    public function users(): Response
    {
        return Inertia::render('admin/benutzer', [
            'users' => User::query()->inOrganization()->with('schoolAssignments')->orderBy('name')->get()->map(Present::user(...))->all(),
            'schools' => School::query()->orderBy('name')->get()->map(fn (School $school): array => ['value' => $school->id, 'label' => $school->name])->all(),
            'roles' => array_map(fn (Role $role): array => ['value' => $role->value, 'label' => $role->label(), 'needs_school' => $role->needsSchool()], Role::cases()),
            'linkHours' => (int) config('staffing.accounts.setup_link_hours'),
        ]);
    }

    public function system(): Response
    {
        return Inertia::render('admin/system', [
            'version' => AppVersion::current(),
            'core' => Module::coreVersion(),
            'php' => PHP_VERSION,
            'database' => DB::connection()->getDriverName(),
            'timezone' => (string) config('staffing.timezone'),
            'retention' => array_map(intval(...), (array) config('staffing.retention')),
            'lastRetentionRun' => Cache::get(PruneExpired::LAST_RUN),
            'openEvents' => DB::table('outbox_events')->whereNull('delivered_at')->count(),
            'settings' => InstanceSettings::forForm(),
        ]);
    }
}
