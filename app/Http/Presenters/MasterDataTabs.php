<?php

declare(strict_types=1);

namespace App\Http\Presenters;

use Illuminate\Http\Request;

// Tab sub-halaman data master; urutannya mengikuti alur penyiapan data.
final class MasterDataTabs
{
    private const array TABS = [
        'master-data.org-units' => 'master-data.org_units.title',
        'master-data.categories' => 'master-data.categories.title',
        'master-data.process-areas' => 'master-data.process_areas.title',
        'master-data.matrix' => 'master-data.matrix.title',
        'master-data.periods' => 'master-data.periods.title',
        'master-data.kri' => 'kri.library.title',
        'master-data.incident-types' => 'incidents.types.title',
        'master-data.incident-escalation' => 'incidents.escalation.title',
        'master-data.risk-team' => 'master-data.risk_team.title',
        'master-data.branding' => 'master-data.branding.title',
        'master-data.library' => 'master-data.library.title',
        'master-data.notifications' => 'master-data.notifications.title',
    ];

    /**
     * @return list<array{label: string, href: string, active: bool}>
     */
    public static function for(Request $request): array
    {
        $tabs = [];

        foreach (self::TABS as $route => $label) {
            $tabs[] = ['label' => __($label), 'href' => route($route), 'active' => $request->routeIs($route)];
        }

        return $tabs;
    }
}
