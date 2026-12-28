<?php

namespace App\Http\Controllers\Pages;

use App\Api\Definitions;
use App\Http\Present;
use App\Services\AccountNotices;
use App\Services\OwnData;
use App\Services\Surveys;
use EduKSX\Core\Auth\Passkeys;
use Inertia\Inertia;
use Inertia\Response;

/** Eigene Seiten jeder Person: Umfrage, Pensum mit freigegebenen Gesprächen, Konto. */
class OwnPages extends PageController
{
    public function survey(): Response
    {
        $survey = OwnData::surveys($this->me())->with(['staffMember.staffingPlan.school', 'staffMember.staffingPlan.schoolYear'])->orderByDesc('created_at')->orderByDesc('id')->first();
        $definition = Definitions::get('workload-surveys');

        return Inertia::render('meine/umfrage', [
            'survey' => $survey !== null ? $definition->present($survey) : null,
            'for' => $survey !== null ? ['school' => $survey->staffMember->staffingPlan->school->name, 'school_year' => $survey->staffMember->staffingPlan->schoolYear->name] : null,
            'questions' => $survey !== null ? Surveys::questions($survey) : [],
            'fields' => array_intersect_key($definition->form(), array_flip(Surveys::OWN_FIELDS)),
        ]);
    }

    public function workload(): Response
    {
        return Inertia::render('meine/pensum', ['workloads' => OwnData::workloads($this->me()), 'reviews' => OwnData::reviews($this->me()), 'dossier' => OwnData::dossier($this->me())]);
    }

    public function account(): Response
    {
        $user = $this->me();

        return Inertia::render('konto', [
            'account' => Present::user($user),
            'needsTwoFactor' => $user->needsTwoFactor(),
            // erst mit zweitem Faktor, siehe Api\PasskeyController
            'passkeys' => $user->hasTwoFactor() ? Passkeys::forOwner($user->id) : null,
            'notices' => AccountNotices::recent($user),
        ]);
    }
}
