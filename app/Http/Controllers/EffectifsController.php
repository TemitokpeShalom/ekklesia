<?php

namespace App\Http\Controllers;

use App\Models\Effectif;
use App\Models\OrgUnit;
use App\Support\Presences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Effectifs (presences aux cultes), separes des Cultes comme dans Mon
 * Eglise : le culte garde le message, l'effectif garde les chiffres
 * (adultes, enfants, baptises). Ces chiffres alimentent la fiche
 * mensuelle, le rapport d'activites et le tableau de bord.
 */
class EffectifsController extends Controller
{
    public function index(Request $request, OrgUnit $orgUnit): Response
    {
        $this->authorize('view', $orgUnit);

        $month = $this->month($request);
        $start = $month.'-01';
        $end = date('Y-m-t', strtotime($start));

        $rows = Presences::between($orgUnit, $start, $end)->map(function ($p) use ($orgUnit) {
            $effectif = $orgUnit->effectifs()->whereDate('service_date', $p['date'])->first();

            return $p + ['id' => $effectif?->id, 'editable' => (bool) $effectif];
        })->values();

        $count = $rows->count();
        $adults = $rows->sum('adults');
        $children = $rows->sum('children');

        return Inertia::render('Effectifs/Index', [
            'orgUnit' => $orgUnit,
            'month' => $month,
            'rows' => $rows,
            'totals' => [
                'count' => $count,
                'adults' => $adults,
                'children' => $children,
                'baptized' => $rows->sum('baptized'),
                'average' => $count ? (int) round(($adults + $children) / $count) : 0,
            ],
            'canManage' => $request->user()->can('manageCultes', $orgUnit),
        ]);
    }

    public function store(Request $request, OrgUnit $orgUnit): RedirectResponse
    {
        $this->authorize('manageCultes', $orgUnit);

        $data = $this->validated($request);

        // Libelle deduit : intitule du culte du meme jour, sinon "Culte".
        $culte = $orgUnit->cultes()->whereDate('service_date', $data['service_date'])->where('status', '!=', 'annule')->first();
        $data['label'] = $culte?->title ?: 'Culte';

        $orgUnit->effectifs()->create($data + ['ministry_id' => $orgUnit->ministry_id]);

        return redirect()->route('effectifs.index', ['orgUnit' => $orgUnit->id, 'mois' => substr($data['service_date'], 0, 7)])
            ->with('success', 'Effectif enregistré.');
    }

    public function update(Request $request, OrgUnit $orgUnit, Effectif $effectif): RedirectResponse
    {
        $this->authorize('manageCultes', $orgUnit);
        abort_unless($effectif->org_unit_id === $orgUnit->id, 404);

        $data = $this->validated($request);
        $effectif->update($data);

        return redirect()->route('effectifs.index', ['orgUnit' => $orgUnit->id, 'mois' => substr($data['service_date'], 0, 7)])
            ->with('success', 'Effectif mis à jour.');
    }

    public function destroy(Request $request, OrgUnit $orgUnit, Effectif $effectif): RedirectResponse
    {
        $this->authorize('manageCultes', $orgUnit);
        abort_unless($effectif->org_unit_id === $orgUnit->id, 404);

        $month = $effectif->service_date->format('Y-m');
        $effectif->delete();

        return redirect()->route('effectifs.index', ['orgUnit' => $orgUnit->id, 'mois' => $month])
            ->with('success', 'Effectif supprimé.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'service_date' => ['required', 'date'],
            'adults' => ['nullable', 'integer', 'min:0'],
            'children' => ['nullable', 'integer', 'min:0'],
            'baptized' => ['nullable', 'integer', 'min:0'],
        ]);
        $data = array_map(fn ($v) => $v ?? 0, $data);
        abort_if(($data['adults'] + $data['children']) === 0, 422, "Indiquez au moins l'effectif des adultes ou des enfants.");

        return $data;
    }

    private function month(Request $request): string
    {
        $month = $request->query('mois', now()->format('Y-m'));

        return preg_match('/^\d{4}-\d{2}$/', $month) ? $month : now()->format('Y-m');
    }
}
