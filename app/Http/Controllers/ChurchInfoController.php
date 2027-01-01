<?php

namespace App\Http\Controllers;

use App\Models\OrgUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Informations de l'eglise" : renseignees une seule fois par chaque
 * responsable d'eglise, elles alimentent l'en-tete de tous les rapports
 * (departement, ville, coordonnees). Region, district et pasteur local
 * viennent de la hierarchie. Stockees dans org_units.metadata['church'].
 */
class ChurchInfoController extends Controller
{
    public const DEFAULT_REVIVAL = 'SEMAINE DE RÉVEIL / LA DESTRUCTION DES AUTELS';

    public function edit(OrgUnit $orgUnit): Response
    {
        $this->authorize('manageMembers', $orgUnit);

        $info = $orgUnit->metadata['church'] ?? [];

        return Inertia::render('Settings/ChurchInfo', [
            'orgUnit' => $orgUnit->only(['id', 'name', 'level_label']),
            'info' => [
                'city' => $info['city'] ?? '',
                'department' => $info['department'] ?? '',
                'address' => $info['address'] ?? '',
                'phone' => $info['phone'] ?? '',
                'email' => $info['email'] ?? '',
                'revival_label' => $info['revival_label'] ?? self::DEFAULT_REVIVAL,
            ],
            'header' => $orgUnit->documentHeader(),
        ]);
    }

    public function update(Request $request, OrgUnit $orgUnit): RedirectResponse
    {
        $this->authorize('manageMembers', $orgUnit);

        $data = $request->validate([
            'city' => ['nullable', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'revival_label' => ['nullable', 'string', 'max:160'],
        ]);

        $metadata = $orgUnit->metadata ?? [];
        $metadata['church'] = array_map(fn ($v) => $v === null ? null : trim($v), $data);
        $orgUnit->update(['metadata' => $metadata]);

        return redirect()->route('church-info.edit', ['orgUnit' => $orgUnit->id])
            ->with('success', "Informations de l'église enregistrées : elles alimentent maintenant tous vos rapports.");
    }
}
