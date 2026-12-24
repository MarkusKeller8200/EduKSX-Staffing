<?php

namespace App\Console\Commands;

use App\Models\DossierCategory;
use App\Models\Organization;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Planning\Defaults;
use App\Support\AppVersion;
use App\Support\Organization as CurrentOrganization;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/** Grunddaten anlegen; läuft bei jedem Start des Containers und ändert Bestehendes nie. */
class SetUp extends Command
{
    protected $signature = 'staffing:einrichten';

    protected $description = 'Schulgemeinde, Schuljahr, Vorgaben, Fächer, Lektionentafeln und Dossierkategorien anlegen (wiederholbar)';

    public function handle(): int
    {
        DB::transaction(function (): void {
            $organization = Organization::query()->find(CurrentOrganization::instanceId());
            $organization ??= Organization::query()->create(['id' => CurrentOrganization::instanceId(), 'name' => (string) config('staffing.organization_name')]);
            $this->components->twoColumnDetail('Schulgemeinde', $organization->name);

            if (! Subject::query()->exists()) {
                Defaults::subjects();
            }
            if (! DossierCategory::query()->exists()) {
                Defaults::dossier();
            }
            if (! SchoolYear::query()->exists()) {
                // geplant wird das nächste Schuljahr; es beginnt anstellungsrechtlich am 1. August (LPVO § 1a)
                $local = now()->setTimezone((string) config('staffing.timezone'));
                $start = $local->month >= 8 ? $local->year + 1 : $local->year;
                $year = SchoolYear::query()->create(['name' => $start.'/'.substr((string) ($start + 1), 2), 'starts_on' => "{$start}-08-01", 'ends_on' => ($start + 1).'-07-31']);
                Defaults::schoolYear($year);
                $this->components->twoColumnDetail('Schuljahr', $year->name);
            }
        });
        // Ausgerollte Version für den Hinweis «Neue Version verfügbar» (resources/js/new-version.tsx)
        File::put(public_path('version.json'), json_encode(AppVersion::current(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n");
        $this->components->info('Eingerichtet.');

        return self::SUCCESS;
    }
}
