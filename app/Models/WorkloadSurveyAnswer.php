<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Antwort auf eine eigene Frage der Schule (ST-H5).
 *
 * @property string $workload_survey_id
 * @property string $survey_question_id
 * @property string $answer
 * @property-read SurveyQuestion $question
 */
class WorkloadSurveyAnswer extends PlanningModel
{
    /** @return BelongsTo<SurveyQuestion, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(SurveyQuestion::class, 'survey_question_id');
    }
}
