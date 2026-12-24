<?php

declare(strict_types=1);

// Menu sidebar; penyaringan route dan permission ada di App\Http\Presenters\Navigation.
return [
    [
        'title' => null,
        'items' => [
            ['label' => 'app.nav.dashboard', 'icon' => 'layout-dashboard', 'route' => 'dashboard', 'permission' => null],
            ['label' => 'app.nav.inbox', 'icon' => 'inbox', 'route' => 'inbox', 'permission' => null],
            ['label' => 'app.nav.delegations', 'icon' => 'user-check', 'route' => 'delegations.index', 'permission' => 'risks.approve|master-data.manage'],
        ],
    ],
    [
        'title' => 'app.nav.section_risk',
        'items' => [
            ['label' => 'app.nav.contexts', 'icon' => 'compass', 'route' => 'contexts.index', 'permission' => 'risks.view'],
            ['label' => 'app.nav.risks', 'icon' => 'shield-alert', 'route' => 'risks.index', 'permission' => 'risks.view'],
            ['label' => 'app.nav.assessments', 'icon' => 'clipboard-check', 'route' => 'assessments.index', 'permission' => 'assessments.view'],
            ['label' => 'app.nav.treatments', 'icon' => 'list-checks', 'route' => 'treatments.index', 'permission' => 'risks.view'],
            ['label' => 'app.nav.kri', 'icon' => 'gauge', 'route' => 'kri.index', 'permission' => 'risks.view'],
            ['label' => 'app.nav.incidents', 'icon' => 'siren', 'route' => 'incidents.index', 'permission' => 'incidents.view'],
            ['label' => 'app.nav.reports', 'icon' => 'file-chart-column', 'route' => 'reports.index', 'permission' => 'risks.view'],
            ['label' => 'app.nav.team_reports', 'icon' => 'book-open-check', 'route' => 'team-reports.index', 'permission' => 'risks.view-all'],
        ],
    ],
    [
        'title' => 'app.nav.section_admin',
        'items' => [
            ['label' => 'app.nav.master_data', 'icon' => 'database', 'route' => 'master-data.index', 'permission' => 'master-data.view'],
            ['label' => 'app.nav.users', 'icon' => 'users', 'route' => 'users.index', 'permission' => 'users.manage'],
            ['label' => 'app.nav.audit', 'icon' => 'history', 'route' => 'audit.index', 'permission' => 'audit.view'],
            ['label' => 'app.nav.settings', 'icon' => 'settings', 'route' => 'settings.index', 'permission' => 'settings.manage'],
        ],
    ],
];
