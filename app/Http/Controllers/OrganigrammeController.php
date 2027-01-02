<?php

namespace App\Http\Controllers;

use App\Models\OrgUnit;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Organigramme : la structure du ministere, de la tete (ministere) jusqu'aux
 * cellules, telle qu'elle est reellement enregistree sous le noeud courant.
 * Une seconde vue, "schema de principe", explique la logique avec des
 * exemples (affichee cote Vue, sans donnees).
 */
class OrganigrammeController extends Controller
{
    public function index(OrgUnit $orgUnit): Response
    {
        $this->authorize('view', $orgUnit);

        $nodes = OrgUnit::descendantsOf($orgUnit)
            ->where('status', '!=', 'archivee')
            ->orderBy('level_rank')->orderBy('name')
            ->limit(3000)
            ->get(['id', 'parent_id', 'name', 'level_rank', 'level_label'])
            ->map(fn ($n) => [
                'id' => $n->id,
                'parent_id' => $n->parent_id,
                'name' => $n->name,
                'rank' => (int) $n->level_rank,
                'label' => $n->level_label,
            ])->values();

        return Inertia::render('Organigramme/Index', [
            'orgUnit' => $orgUnit,
            'rootId' => $orgUnit->id,
            'nodes' => $nodes,
            'header' => ['ministry' => $orgUnit->ministry->letterhead(), 'church' => []],
        ]);
    }
}
