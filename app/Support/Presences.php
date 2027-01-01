<?php

namespace App\Support;

use App\Models\OrgUnit;
use Illuminate\Support\Collection;

/**
 * Presences d'un intervalle : les effectifs saisis a part, plus les anciens
 * cultes qui portaient encore leurs chiffres, sauf si un effectif existe a
 * la meme date (meme regle que Mon Eglise).
 */
class Presences
{
    /** @return Collection<int, array{date:string,label:string,speaker:string,adults:int,children:int,baptized:int}> */
    public static function between(OrgUnit $orgUnit, string $start, string $end): Collection
    {
        $rows = $orgUnit->effectifs()
            ->whereBetween('service_date', [$start, $end])
            ->get()
            ->map(fn ($e) => [
                'date' => $e->service_date->format('Y-m-d'),
                'label' => $e->label ?: 'Culte',
                'speaker' => '',
                'adults' => (int) $e->adults,
                'children' => (int) $e->children,
                'baptized' => (int) $e->baptized,
            ]);

        $dates = $rows->pluck('date')->all();

        $legacy = $orgUnit->cultes()
            ->whereBetween('service_date', [$start, $end])
            ->where('status', '!=', 'annule')
            ->where(fn ($q) => $q->whereNotNull('attendance_adults')->orWhereNotNull('attendance_children'))
            ->get()
            ->reject(fn ($c) => in_array($c->service_date->format('Y-m-d'), $dates, true))
            ->map(fn ($c) => [
                'date' => $c->service_date->format('Y-m-d'),
                'label' => $c->title ?: 'Culte',
                'speaker' => (string) $c->speaker,
                'adults' => (int) $c->attendance_adults,
                'children' => (int) $c->attendance_children,
                'baptized' => 0,
            ]);

        return $rows->concat($legacy)->sortBy('date')->values();
    }
}
