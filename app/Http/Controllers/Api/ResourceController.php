<?php

namespace App\Http\Controllers\Api;

use App\Api\Definition;
use App\Api\Definitions;
use App\Api\Scope;
use App\Http\Controllers\Controller;
use App\Models\PlanningModel;
use App\Services\DossierLog;
use App\Services\RecordWriter;
use App\Support\SchoolAccess;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Einheitliche Wege für alle Ressourcen aus App\Api\Definitions: Liste, Anlegen, Lesen, Ändern, Löschen und
 * Wiederherstellen aus dem Papierkorb. Rechte, Felder und Sichtbarkeit kommen aus der Beschreibung der Ressource.
 */
class ResourceController extends Controller
{
    public function index(Request $request, string $resource): JsonResponse
    {
        $definition = $this->definition($resource, false);
        $query = SchoolAccess::query($definition, $this->me());
        foreach ($definition->fields as $name => $field) {
            $value = $request->query($name);
            if ($field->reference() !== null && is_string($value) && $value !== '') {
                $query->where($name, $value);
            }
        }
        if ($request->boolean('is_deleted')) {
            abort_unless($definition->usesTrash(), 404);
            $query->withoutGlobalScope(SoftDeletingScope::class)->whereNotNull('deleted_at');
        }
        $page = CursorPagination::paginate($query, $request, ['updated_at', 'created_at'], 'created_at', $definition->present(...));
        if ($definition->scope === Scope::Person) {
            DossierLog::viewed($resource, array_column($page['data'], 'user_id'));
        }

        return $this->json($page);
    }

    public function show(string $id, string $resource): JsonResponse
    {
        $definition = $this->definition($resource, false);
        $row = $this->row($definition, $id);

        return $this->shown($definition, $resource, $row);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $definition = $this->definition($resource, true);
        $row = (new RecordWriter($definition, $this->me()))->create($this->input($request));

        return $this->json($definition->present($row), 201, $row);
    }

    public function update(Request $request, string $id, string $resource): JsonResponse
    {
        $definition = $this->definition($resource, true);
        $row = $this->row($definition, $id);
        ETag::requireMatch($request, $row);
        $row = (new RecordWriter($definition, $this->me()))->update($row, $this->input($request));

        return $this->shown($definition, $resource, $row);
    }

    public function destroy(Request $request, string $id, string $resource): JsonResponse
    {
        $definition = $this->definition($resource, true);
        $row = $this->row($definition, $id);
        ETag::requireMatch($request, $row);
        (new RecordWriter($definition, $this->me()))->delete($row);

        return $this->noContent();
    }

    public function restore(string $id, string $resource): JsonResponse
    {
        $definition = $this->definition($resource, true);
        abort_unless($definition->usesTrash(), 404);
        $row = SchoolAccess::query($definition, $this->me())->withoutGlobalScope(SoftDeletingScope::class)->whereNotNull('deleted_at')->findOrFail($id);
        $row = (new RecordWriter($definition, $this->me()))->restore($row);

        return $this->shown($definition, $resource, $row);
    }

    /** Auch die Antwort auf eine Änderung zeigt die ganze Akte, darum gehört sie ins Einsichtsprotokoll. */
    private function shown(Definition $definition, string $resource, PlanningModel $row): JsonResponse
    {
        if ($definition->scope === Scope::Person) {
            DossierLog::viewed($resource, [$row->getAttribute('user_id')]);
        }

        return $this->json($definition->present($row), 200, $row);
    }

    private function definition(string $resource, bool $isWrite): Definition
    {
        $definition = Definitions::get($resource);
        Gate::any($isWrite ? $definition->write : $definition->read) || throw ProblemException::common(403, 'forbidden', 'Dafür fehlt Ihnen das Recht.');

        return $definition;
    }

    private function row(Definition $definition, string $id): PlanningModel
    {
        return SchoolAccess::query($definition, $this->me())->findOrFail($id);
    }

    /** @return array<string, mixed> */
    private function input(Request $request): array
    {
        /** @var array<string, mixed> $input */
        $input = $request->isJson() ? $request->json()->all() : $request->except(['cursor', 'limit']);

        return $input;
    }
}
