<?php

namespace App\Http\Controllers;

use App\Models\FinancialReportValidation;
use App\Models\OrgUnit;
use App\Services\AccountingStandardResolver;
use App\Services\ReportModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Module "Rapports" (comme dans Mon Eglise) : un seul endroit pour tous les
 * rapports du mois, avec les canevas reels du ministere :
 * - rapport simplifie (fiche de rapport mensuel) ;
 * - rapport financier complet (3 pages) et ses pieces : journal de caisse,
 *   fiches de depense ;
 * - rapport d'activites (deplace ici, voir ActivityReportController) ;
 * - rapport d'inventaire.
 */
class RapportsController extends Controller
{
    public function index(Request $request, OrgUnit $orgUnit): Response
    {
        $this->authorize('view', $orgUnit);

        return Inertia::render('Rapports/Index', [
            'orgUnit' => $orgUnit,
            'month' => $this->month($request),
            'year' => (int) date('Y'),
            'header' => $orgUnit->documentHeader(),
            'infoMissing' => empty($orgUnit->metadata['church']['city'] ?? null),
        ]);
    }

    public function fiche(Request $request, OrgUnit $orgUnit): Response
    {
        $this->authorize('view', $orgUnit);

        $month = $this->month($request);
        $note = $orgUnit->monthlyNotes()->where('period', $month.'-01')->first();
        $fiche = ReportModel::ficheMensuelle($orgUnit, ReportModel::operations($orgUnit), $month, $note?->revival_week);

        $week = $note?->revival_week ?? $fiche['nbSemaines'];

        $sentAuto = $fiche['reversements'];
        $sent = $note?->sent_amount ?? $sentAuto;

        return Inertia::render('Rapports/Fiche', [
            'orgUnit' => $orgUnit,
            'month' => $month,
            'header' => $orgUnit->documentHeader(),
            'fiche' => $fiche,
            'revivalWeek' => $week,
            'revivalLabel' => $orgUnit->metadata['church']['revival_label'] ?? ChurchInfoController::DEFAULT_REVIVAL,
            'note' => [
                'sent_amount' => $note?->sent_amount,
                'remarks' => $note?->remarks ?? '',
                'pastor_problems' => $note?->pastor_problems ?? '',
            ],
            'sentAuto' => $sentAuto,
            'sentWords' => ReportModel::montantEnLettres((float) $sent),
            'currency' => AccountingStandardResolver::currencyFor($orgUnit),
            'canManage' => $request->user()->can('manageFinances', $orgUnit),
        ]);
    }

    public function saveFiche(Request $request, OrgUnit $orgUnit): RedirectResponse
    {
        $this->authorize('manageFinances', $orgUnit);

        $month = $this->month($request, 'month');
        $data = $request->validate([
            'sent_amount' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'pastor_problems' => ['nullable', 'string'],
            'revival_week' => ['nullable', 'integer', 'min:0', 'max:6'],
        ]);

        $this->note($orgUnit, $month, $data);

        return redirect()->route('rapports.fiche', ['orgUnit' => $orgUnit->id, 'mois' => $month])
            ->with('success', 'Rapport enregistré.');
    }

    public function financier(Request $request, OrgUnit $orgUnit): Response
    {
        $this->authorize('view', $orgUnit);

        $month = $this->month($request);
        $note = $orgUnit->monthlyNotes()->where('period', $month.'-01')->first();
        $commitments = $note?->commitments ?? [];

        $validation = FinancialReportValidation::where('org_unit_id', $orgUnit->id)
            ->where('period', $month.'-01')->with('validator:id,name')->first();

        $ops = ReportModel::operations($orgUnit);

        return Inertia::render('Rapports/Financier', [
            'orgUnit' => $orgUnit,
            'month' => $month,
            'header' => $orgUnit->documentHeader(),
            'modele' => ReportModel::modele($ops, $month, $commitments),
            'journal' => $ops->where('mois', $month)->values()->map(fn ($t) => [
                'date' => $t['date'], 'depense' => $t['depense'], 'type' => $t['type'],
                'detail' => collect([$t['tiers'], $t['description']])->filter()->implode(' · '),
                'montant' => $t['montant'],
            ]),
            'commitments' => $commitments,
            'validation' => $validation ? [
                'validated_at' => $validation->validated_at,
                'validator_name' => $validation->validator?->name,
            ] : null,
            'currency' => AccountingStandardResolver::currencyFor($orgUnit),
            'canManage' => $request->user()->can('manageFinances', $orgUnit),
        ]);
    }

    public function saveCommitments(Request $request, OrgUnit $orgUnit): RedirectResponse
    {
        $this->authorize('manageFinances', $orgUnit);

        $month = $this->month($request, 'month');
        $data = $request->validate([
            'commitments' => ['nullable', 'array', 'max:30'],
            'commitments.*.label' => ['nullable', 'string', 'max:255'],
            'commitments.*.amount' => ['nullable', 'numeric', 'min:0'],
            'commitments.*.remark' => ['nullable', 'string', 'max:255'],
        ]);

        $list = collect($data['commitments'] ?? [])
            ->filter(fn ($l) => ! empty($l['label']) || ! empty($l['amount']) || ! empty($l['remark']))
            ->values()->all();

        $this->note($orgUnit, $month, ['commitments' => $list]);

        return redirect()->route('rapports.financier', ['orgUnit' => $orgUnit->id, 'mois' => $month])
            ->with('success', 'Engagements enregistrés.');
    }

    public function journal(Request $request, OrgUnit $orgUnit): Response
    {
        $this->authorize('view', $orgUnit);

        $month = $this->month($request);

        return Inertia::render('Rapports/Journal', [
            'orgUnit' => $orgUnit,
            'month' => $month,
            'header' => $orgUnit->documentHeader(),
            'journal' => ReportModel::journalCaisse(ReportModel::operations($orgUnit), $month),
            'currency' => AccountingStandardResolver::currencyFor($orgUnit),
        ]);
    }

    public function fichesDepense(Request $request, OrgUnit $orgUnit): Response
    {
        $this->authorize('view', $orgUnit);

        $month = $this->month($request);
        $fiches = collect(ReportModel::fichesDepense(ReportModel::operations($orgUnit), substr($month, 0, 4)))
            ->filter(fn ($f) => $f['mois'] === $month)->values();

        return Inertia::render('Rapports/FichesDepense', [
            'orgUnit' => $orgUnit,
            'month' => $month,
            'year' => substr($month, 0, 4),
            'header' => $orgUnit->documentHeader(),
            'fiches' => $fiches,
        ]);
    }

    private function note(OrgUnit $orgUnit, string $month, array $values): void
    {
        $orgUnit->monthlyNotes()->updateOrCreate(
            ['period' => $month.'-01'],
            $values + ['ministry_id' => $orgUnit->ministry_id]
        );
    }

    private function month(Request $request, string $field = 'mois'): string
    {
        $month = $field === 'mois'
            ? $request->query('mois', now()->format('Y-m'))
            : $request->input($field, now()->format('Y-m'));

        return preg_match('/^\d{4}-\d{2}$/', (string) $month) ? $month : now()->format('Y-m');
    }
}
