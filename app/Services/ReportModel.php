<?php

namespace App\Services;

use App\Models\FinancialTransaction;
use App\Models\OrgUnit;
use App\Support\Presences;
use Illuminate\Support\Collection;

/**
 * Calculs des rapports du ministere, repris de Mon Eglise (canevas reels) :
 * rapport financier mensuel en 3 pages, journal de caisse, fiches de
 * depense et fiche de rapport mensuel (rapport simplifie). Tout se calcule
 * a partir des mouvements de Finances, des effectifs et des sacrements.
 */
class ReportModel
{
    public const COMPTES_REVERSEMENT = ['65215', '65220', '65230'];

    public const COMPTES_PERSONNEL = ['66111', '66311'];

    /** [code, titre, [[code, nature, pour?]...]] */
    public static function charges(): array
    {
        return [
            ['60', 'ACHATS', [
                ['60411', 'Achats de matières et fournitures Consommables (Services bureautiques + Fournitures de Bureau)'],
                ['60511', 'Eau'], ['60521', 'Electricité'],
                ['60561', 'Achat de petits matériels et outillages (houe, coupe-coupe, balais, etc…)'],
            ]],
            ['61', 'TRANSPORTS', [
                ['61411', 'Transports et déplacements de fidèle (autres que indemnités)'],
                ['61611', 'Transports de plis (Affranchissements)'],
                ['61811', 'Transports et déplacements de matériels'],
            ]],
            ['62/63', 'SERVICES EXTÉRIEURS ET AUTRES', [
                ['62211', 'Loyer et charges locatives (terrain, bâtiment, matériel)'],
                ['62411', 'Entretien, Nettoyage et Maintenance'],
                ['63311', 'Frais de formations'], ['63511', 'Cotisations et Participations'],
                ['63611', 'Frais de recherche de fonds et autres liés aux activités génératrices de revenus'],
                ['63811', 'Missions, Réceptions et autres'], ['63851', 'Fêtes et Cérémonies'],
            ]],
            ['64', 'IMPÔTS ET TAXES', [
                ['64111', 'Impôts et taxes (directs et indirects)'], ['64611', "Droits d'enregistrement"],
            ]],
            ['65', 'AUTRES CHARGES', [
                ['65210', 'Subventions accordées'], ['65411', 'Œuvres Sociales (dons, libéralités etc…)'],
            ]],
            ['66', 'CHARGES DE PERSONNEL', [
                ['66111', 'Salaires du pasteur', 'pasteur'],
                ['66111', 'Salaires au personnel non ministériel (non pasteur)', 'personnel'],
                ['66311', 'Indemnité et prime (Logement, déplacement, communication) au pasteur', 'pasteur'],
                ['66311', 'Indemnité et prime (Logement, déplacement, communication) au personnel non ministériel', 'personnel'],
                ['66411', 'Charges sociales sur rémunérations'],
            ]],
            ['67', 'FRAIS FINANCIER', [['671', 'Frais financier']]],
        ];
    }

    private const REVERSEMENTS = [
        ['65215', '-quote-part reversé au District', true],
        ['65220', '-quote-part reversé à la Région', false],
        ['65230', '-quote-part reversé au siège', false],
    ];

    private const INVESTISSEMENTS = [
        ['23xxxxxxx', 'Dépenses de construction*', ['23']],
        ['24xxxxxxx', 'Dépenses de mobiliers, matériels et équipements*', ['24']],
        ['21/22/26/27', 'Autres investissements*', ['21', '22', '26', '27']],
    ];

    private const ENCAISSEMENTS = [
        ['70111', 'Cotisations'], ['70411', 'Dons'], ['70412', 'Legs'], ['70441', 'Dîmes'],
        ['70442', 'Quêtes et Offrandes'], ['70443', 'Action de grâce'], ['70444', 'Offrandes évangélisation'],
        ['70445', 'offrandes spéciales'], ['70446', 'Quêtes impérées'],
        ['70611', 'Recettes issues des manifestations'], ['70612', 'Collectes spéciales et mobilisations de fonds'],
        ['70700', 'Autre revenus'], ['70701', 'Reliquats et reports de fonds'], ['71111', 'Subventions'],
    ];

    private const MODE_COMPTE = [
        'especes' => 'caisse', 'cheque' => 'banque', 'virement' => 'banque',
        'mobile_money' => 'autres', 'autre' => 'autres',
    ];

    /** Mouvements de l'unite, mis a plat pour les calculs. */
    public static function operations(OrgUnit $orgUnit): Collection
    {
        return FinancialTransaction::where('org_unit_id', $orgUnit->id)
            ->orderBy('transaction_date')->orderBy('created_at')
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'date' => $t->transaction_date->format('Y-m-d'),
                'mois' => $t->transaction_date->format('Y-m'),
                'depense' => $t->nature === 'decaissement',
                'type' => $t->type,
                'montant' => (float) $t->amount,
                'code' => (string) $t->account_code,
                'libelle' => (string) $t->account_label,
                'tiers' => trim((string) $t->counterparty),
                'description' => trim((string) $t->description),
                'mode' => $t->payment_method ?: 'especes',
                'pour' => $t->metadata['pour'] ?? 'pasteur',
            ]);
    }

    private static function somme(Collection|array $rows, string $key = 'montant'): float
    {
        return (float) collect($rows)->sum($key);
    }

    private static function obs(Collection $ops): string
    {
        return mb_substr(
            $ops->map(fn ($t) => $t['description'] ?: $t['tiers'])->filter()->unique()->implode(' ; '),
            0,
            90
        );
    }

    private static function ligne(Collection $ops, string $nature, string $code): array
    {
        return ['code' => $code, 'nature' => $nature, 'montant' => self::somme($ops), 'obs' => self::obs($ops)];
    }

    private static function signe(array $t): float
    {
        return $t['depense'] ? -$t['montant'] : $t['montant'];
    }

    public static function modele(Collection $ops, string $mois, array $engagements = []): array
    {
        $duMois = $ops->where('mois', $mois);
        $avant = $ops->filter(fn ($t) => $t['mois'] < $mois);
        $dep = $duMois->where('depense', true);
        $rec = $duMois->where('depense', false);

        $codesCharges = [];
        $charges = [];
        foreach (self::charges() as [$code, $titre, $lignesDef]) {
            $lignes = [];
            foreach ($lignesDef as $l) {
                $codesCharges[] = $l[0];
                $pour = $l[2] ?? null;
                $lignes[] = self::ligne(
                    $dep->filter(fn ($t) => $t['code'] === $l[0] && (! $pour || $t['pour'] === $pour)),
                    $l[1],
                    $l[0]
                );
            }
            $charges[] = ['code' => $code, 'titre' => $titre, 'total' => self::somme($lignes), 'lignes' => $lignes];
        }

        $estInvest = fn ($code) => collect(self::INVESTISSEMENTS)->contains(
            fn ($i) => collect($i[2])->contains(fn ($p) => str_starts_with($code, $p))
        );
        $horsModele = $dep->filter(fn ($t) => ! in_array($t['code'], $codesCharges, true)
            && ! in_array($t['code'], self::COMPTES_REVERSEMENT, true) && ! $estInvest($t['code']));
        if ($horsModele->isNotEmpty()) {
            $charges[] = ['code' => '', 'titre' => 'AUTRES DÉPENSES (hors modèle)', 'total' => self::somme($horsModele),
                'lignes' => [self::ligne($horsModele, 'Autres dépenses', '')]];
        }
        $totalCharges = self::somme($charges, 'total');

        $reversements = [];
        foreach (self::REVERSEMENTS as [$code, $nature, $facultatif]) {
            $l = self::ligne($dep->filter(fn ($t) => $t['code'] === $code), $nature, $code);
            if (! $facultatif || $l['montant']) {
                $reversements[] = $l;
            }
        }
        $totalReversements = self::somme($reversements);

        $investissements = [];
        foreach (self::INVESTISSEMENTS as [$code, $nature, $prefixes]) {
            $investissements[] = self::ligne(
                $dep->filter(fn ($t) => collect($prefixes)->contains(fn ($p) => str_starts_with($t['code'], $p))),
                $nature,
                $code
            );
        }
        $totalInvestissements = self::somme($investissements);
        $totalDecaissements = $totalCharges + $totalReversements + $totalInvestissements;

        $connus = collect(self::ENCAISSEMENTS)->pluck(0)->all();
        $encaissements = [];
        foreach (self::ENCAISSEMENTS as [$code, $nature]) {
            $encaissements[] = self::ligne($rec->filter(fn ($t) => $t['code'] === $code), $nature, $code);
        }
        $autres = $rec->filter(fn ($t) => ! in_array($t['code'], $connus, true));
        if ($autres->isNotEmpty()) {
            $encaissements[] = self::ligne($autres, 'Autres encaissements (hors modèle)', '');
        }
        $totalEncaissements = self::somme($encaissements);

        $report = (float) $avant->sum(fn ($t) => self::signe($t));
        $difference = $totalEncaissements - $totalDecaissements;

        $tresorerie = [];
        foreach ([['Caisse', 'caisse'], ['Compte en banque', 'banque'], ['Autre comptes', 'autres']] as [$nom, $cle]) {
            $dansCompte = fn ($t) => (self::MODE_COMPTE[$t['mode']] ?? 'caisse') === $cle;
            $debut = (float) $avant->filter($dansCompte)->sum(fn ($t) => self::signe($t));
            $fin = $debut + (float) $duMois->filter($dansCompte)->sum(fn ($t) => self::signe($t));
            $tresorerie[] = ['nom' => $nom, 'debut' => $debut, 'fin' => $fin];
        }

        return [
            'mois' => $mois, 'charges' => $charges, 'totalCharges' => $totalCharges,
            'reversements' => $reversements, 'totalReversements' => $totalReversements,
            'investissements' => $investissements, 'totalInvestissements' => $totalInvestissements,
            'totalDecaissements' => $totalDecaissements,
            'encaissements' => $encaissements, 'totalEncaissements' => $totalEncaissements,
            'difference' => $difference, 'report' => $report, 'solde' => $report + $difference,
            'tresorerie' => $tresorerie,
            'tresorerieTotal' => [
                'debut' => self::somme($tresorerie, 'debut'),
                'fin' => self::somme($tresorerie, 'fin'),
            ],
            'engagements' => $engagements,
        ];
    }

    private static function estCaisse(array $t): bool
    {
        return (self::MODE_COMPTE[$t['mode']] ?? 'caisse') === 'caisse';
    }

    /** Fiches de depense de l'annee, numerotees dans l'ordre des dates. */
    public static function fichesDepense(Collection $ops, string $annee): array
    {
        $dep = $ops->filter(fn ($t) => $t['depense'] && str_starts_with($t['date'], $annee))->values();
        $fiches = [];
        $index = [];
        foreach ($dep as $t) {
            $cle = $t['tiers'] !== '' ? $t['date'].'|'.mb_strtolower($t['tiers']) : 'op|'.$t['id'];
            if (! isset($index[$cle])) {
                $index[$cle] = count($fiches);
                $fiches[] = ['cle' => $cle, 'date' => $t['date'], 'mois' => $t['mois'], 'tiers' => $t['tiers'],
                    'lignes' => [], 'total' => 0.0, 'caisse' => false];
            }
            $f = &$fiches[$index[$cle]];
            $f['lignes'][] = ['libelle' => $t['description'] ?: ($t['libelle'] ?: 'Dépense'), 'montant' => $t['montant'], 'code' => $t['code']];
            $f['total'] += $t['montant'];
            $f['caisse'] = $f['caisse'] || self::estCaisse($t);
            unset($f);
        }
        foreach ($fiches as $i => &$f) {
            $f['numero'] = $i + 1;
            $f['objet'] = collect($f['lignes'])->pluck('libelle')->unique()->implode(', ');
            $f['lettres'] = self::montantEnLettres($f['total']);
        }

        return $fiches;
    }

    public static function journalCaisse(Collection $ops, string $mois): array
    {
        $annee = substr($mois, 0, 4);
        $ouverture = (float) $ops->filter(fn ($t) => $t['mois'] < $mois)->sum(fn ($t) => self::signe($t));

        $datesRecettes = $ops->filter(fn ($t) => ! $t['depense'] && str_starts_with($t['date'], $annee))
            ->pluck('date')->unique()->sort()->values();
        $numRE = $datesRecettes->flip()->map(fn ($i) => $i + 1);

        $lignes = [];
        $datesMois = $ops->filter(fn ($t) => ! $t['depense'] && $t['mois'] === $mois)
            ->pluck('date')->unique()->sort()->values();
        foreach ($datesMois as $d) {
            $o = $ops->filter(fn ($t) => ! $t['depense'] && $t['date'] === $d);
            $noms = $o->pluck('libelle')->map(fn ($x) => trim($x))->filter()->unique()->values();
            $libelle = $noms->map(fn ($x, $i) => $i ? mb_strtolower(mb_substr($x, 0, 1)).mb_substr($x, 1) : $x)->implode(' et ');
            $lignes[] = ['date' => $d, 'piece' => 'RE N° '.$numRE[$d], 'libelle' => $libelle ?: 'Recettes',
                'recette' => self::somme($o), 'depense' => 0.0,
                'code' => $o->pluck('code')->filter()->unique()->implode(', '), 'tri' => 0];
        }
        foreach (collect(self::fichesDepense($ops, $annee))->filter(fn ($f) => $f['mois'] === $mois) as $f) {
            $lignes[] = ['date' => $f['date'], 'piece' => 'FD N° '.$f['numero'], 'libelle' => $f['objet'],
                'recette' => 0.0, 'depense' => $f['total'],
                'code' => collect($f['lignes'])->pluck('code')->filter()->unique()->implode(', '), 'tri' => 1];
        }
        usort($lignes, fn ($a, $b) => [$a['date'], $a['tri']] <=> [$b['date'], $b['tri']]);

        $solde = $ouverture;
        foreach ($lignes as $i => &$l) {
            $solde += $l['recette'] - $l['depense'];
            $l['ordre'] = $i + 1;
            $l['solde'] = $solde;
        }
        unset($l);

        return [
            'mois' => $mois, 'ouverture' => $ouverture, 'lignes' => $lignes,
            'totalRecettes' => collect($lignes)->sum('recette'),
            'totalDepenses' => collect($lignes)->sum('depense'),
            'solde' => $solde,
        ];
    }

    /**
     * Fiche de rapport mensuel (rapport simplifie) : une ligne par date
     * (presences, baptises, dimes, offrandes, actions de grace, depenses,
     * solde), regroupee par semaine.
     */
    public static function ficheMensuelle(OrgUnit $orgUnit, Collection $ops, string $mois, ?int $semaineReveil): array
    {
        $debut = $mois.'-01';
        $fin = date('Y-m-t', strtotime($debut));
        $ouverture = (float) $ops->filter(fn ($t) => $t['mois'] < $mois)->sum(fn ($t) => self::signe($t));

        $parDate = [];
        $ligne = function (string $d) use (&$parDate) {
            return $parDate[$d] ??= ['date' => $d, 'enfants' => null, 'adultes' => null, 'baptises' => 0,
                'dimes' => 0.0, 'offrandes' => 0.0, 'ag' => 0.0, 'depenses' => 0.0];
        };
        foreach (Presences::between($orgUnit, $debut, $fin) as $e) {
            $l = $ligne($e['date']);
            $l['enfants'] = ($l['enfants'] ?? 0) + $e['children'];
            $l['adultes'] = ($l['adultes'] ?? 0) + $e['adults'];
            $l['baptises'] += $e['baptized'];
            $parDate[$e['date']] = $l;
        }
        foreach ($orgUnit->sacraments()->where('type', 'bapteme')->whereBetween('event_date', [$debut, $fin])->get() as $s) {
            $d = $s->event_date->format('Y-m-d');
            $l = $ligne($d);
            $l['baptises']++;
            $parDate[$d] = $l;
        }
        foreach ($ops->where('mois', $mois) as $t) {
            $l = $ligne($t['date']);
            if ($t['depense']) {
                $l['depenses'] += $t['montant'];
            } elseif ($t['type'] === 'dime') {
                $l['dimes'] += $t['montant'];
            } elseif (in_array($t['type'], ['action_de_grace', 'autre_recette'], true)) {
                $l['ag'] += $t['montant'];
            } else {
                $l['offrandes'] += $t['montant'];
            }
            $parDate[$t['date']] = $l;
        }
        ksort($parDate);

        $solde = $ouverture;
        $semaines = [];
        foreach ($parDate as $l) {
            $solde += $l['dimes'] + $l['offrandes'] + $l['ag'] - $l['depenses'];
            $l['solde'] = $solde;
            $n = (int) ceil(((int) substr($l['date'], 8, 2)) / 7);
            $semaines[$n]['n'] = $n;
            $semaines[$n]['lignes'][] = $l;
        }
        if ($semaineReveil && ! isset($semaines[$semaineReveil])) {
            $semaines[$semaineReveil] = ['n' => $semaineReveil, 'lignes' => []];
        }
        ksort($semaines);
        $semaines = array_values($semaines);

        $tot = fn ($k) => (float) collect($semaines)->sum(fn ($w) => collect($w['lignes'] ?? [])->sum($k));
        $depensesMois = $ops->where('mois', $mois)->where('depense', true)->values()->all();
        $veille = strtotime($debut.' -1 day');

        return [
            'ouverture' => $ouverture,
            'dateOuverture' => date('d/m/Y', $veille),
            'semaines' => array_map(fn ($w) => $w + ['lignes' => []], $semaines),
            'solde' => $solde,
            'totaux' => ['dimes' => $tot('dimes'), 'offrandes' => $tot('offrandes'), 'ag' => $tot('ag'),
                'depenses' => $tot('depenses'), 'baptises' => (int) $tot('baptises')],
            'depensesMois' => $depensesMois,
            'reversements' => (float) collect($depensesMois)->filter(fn ($t) => in_array($t['code'], self::COMPTES_REVERSEMENT, true))->sum('montant'),
            'frais' => (float) collect($depensesMois)->filter(fn ($t) => $t['code'] === '671')->sum('montant'),
            'nbSemaines' => (int) ceil(((int) date('t', strtotime($debut))) / 7),
        ];
    }

    // ---------- Nombre en toutes lettres (regles du francais) ----------
    private const UNITES = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix',
        'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf'];

    private const DIZAINES = ['', '', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante', 'quatre-vingt', 'quatre-vingt'];

    private static function moinsDeCent(int $n, bool $finale): string
    {
        if ($n < 20) {
            return self::UNITES[$n];
        }
        $d = intdiv($n, 10);
        $u = $n % 10;
        if ($d === 7 || $d === 9) {
            return self::DIZAINES[$d].(($d === 7 && $u === 1) ? '-et-' : '-').self::UNITES[10 + $u];
        }
        if ($u === 0) {
            return self::DIZAINES[$d].(($d === 8 && $finale) ? 's' : '');
        }

        return self::DIZAINES[$d].(($u === 1 && $d !== 8) ? '-et-un' : '-'.self::UNITES[$u]);
    }

    private static function moinsDeMille(int $n, bool $finale): string
    {
        $c = intdiv($n, 100);
        $r = $n % 100;
        $t = '';
        if ($c > 0) {
            $t = ($c > 1 ? self::UNITES[$c].' ' : '').'cent'.(($c > 1 && $r === 0 && $finale) ? 's' : '');
        }
        if ($r > 0) {
            $t .= ($t ? ' ' : '').self::moinsDeCent($r, $finale);
        }

        return $t;
    }

    public static function enLettres(float|int $nombre): string
    {
        $n = (int) round(abs($nombre));
        if ($n === 0) {
            return 'zéro';
        }
        $parts = [];
        $milliards = intdiv($n, 1000000000);
        $n %= 1000000000;
        $millions = intdiv($n, 1000000);
        $n %= 1000000;
        $milliers = intdiv($n, 1000);
        $reste = $n % 1000;
        if ($milliards) {
            $parts[] = self::moinsDeMille($milliards, true).($milliards > 1 ? ' milliards' : ' milliard');
        }
        if ($millions) {
            $parts[] = self::moinsDeMille($millions, true).($millions > 1 ? ' millions' : ' million');
        }
        if ($milliers) {
            $parts[] = $milliers === 1 ? 'mille' : self::moinsDeMille($milliers, false).' mille';
        }
        if ($reste) {
            $parts[] = self::moinsDeMille($reste, true);
        }

        return implode(' ', $parts);
    }

    public static function montantEnLettres(float $n): string
    {
        $n = (int) round($n);

        return mb_strtoupper(mb_substr(self::enLettres($n), 0, 1)).mb_substr(self::enLettres($n), 1)
            .(($n >= 1000000 && $n % 1000000 === 0) ? ' de francs CFA' : ' francs CFA');
    }
}
