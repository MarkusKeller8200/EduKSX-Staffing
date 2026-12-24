<?php

namespace App\Enums;

/** Art eines Gesprächs. */
enum ReviewType: string implements Selectable
{
    use HasOptions;

    case Appraisal = 'appraisal';
    case AnnualTalk = 'annual_talk';
    case ProbationInterim = 'probation_interim';
    case ProbationFinal = 'probation_final';
    case ClassroomVisit = 'classroom_visit';
    case TherapyVisit = 'therapy_visit';
    case Talk = 'talk';

    public function label(): string
    {
        return match ($this) {
            self::Appraisal => 'Mitarbeitendenbeurteilung',
            self::AnnualTalk => 'Mitarbeitendengespräch',
            self::ProbationInterim => 'Probezeit: Zwischengespräch',
            self::ProbationFinal => 'Probezeit: Schlussgespräch',
            self::ClassroomVisit => 'Unterrichtsbesuch',
            self::TherapyVisit => 'Therapie- oder Förderbesuch',
            self::Talk => 'Gespräch',
        };
    }
}
