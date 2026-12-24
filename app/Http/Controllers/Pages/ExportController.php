<?php

namespace App\Http\Controllers\Pages;

use App\Services\DossierLog;
use App\Workbook\PlanWorkbook;
use EduKSX\Core\Http\ETag;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Planung als Excel-Datei; jeder Export steht im Sicherheitsprotokoll. */
class ExportController extends PageController
{
    public function __invoke(): Response
    {
        $view = $this->context()->view() ?? abort(404);
        $name = Str::slug("{$view->plan->school->name} {$view->plan->schoolYear->name}");
        DossierLog::exported('planning', count($view->calculator->data->people));

        return new Response(PlanWorkbook::build($view), 200, [
            ...ETag::privateHeaders(),
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"einsatzplanung-{$name}.xlsx\"",
        ]);
    }
}
