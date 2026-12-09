<?php

declare(strict_types=1);

namespace App\Http\Controllers\MasterData;

use App\Domain\MasterData\Models\AppSetting;
use App\Domain\Notifications\Actions\UpdateNotificationTemplatesAction;
use App\Domain\Notifications\Support\NotificationTemplateCatalog;
use App\Domain\Notifications\Support\NotificationText;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Actions\UpdateEscalationDaysAction;
use App\Domain\Workflow\Support\EscalationSettings;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Translations;
use App\Http\Presenters\MasterDataTabs;
use App\Http\Requests\MasterData\EscalationSettingsRequest;
use App\Http\Requests\MasterData\NotificationTemplatesRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

// FR-WF-05 dan FR-NT-02: batas eskalasi approval dan templat notifikasi diatur Risk Admin.
class NotificationSettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        Gate::authorize('viewAny', AppSetting::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $overrides = NotificationText::overrides();
        $templates = [];

        foreach (NotificationTemplateCatalog::templates() as $id => $placeholders) {
            $templates[] = [
                'id' => $id,
                'name' => __('master-data.notifications.templates.names.'.str_replace('.', '_', $id)),
                'fields' => collect(['title', 'body'])->map(fn (string $part): array => [
                    'key' => NotificationTemplatesRequest::key($id.'.'.$part),
                    'part' => $part,
                    'value' => $overrides[$id.'.'.$part] ?? '',
                    'default' => __('notifications.'.$id.'.'.$part),
                    'placeholders' => $placeholders[$part],
                    'max' => NotificationTemplateCatalog::maxLength($id.'.'.$part),
                ])->all(),
            ];
        }

        return Inertia::render('master-data/notifications', [
            'pageTranslations' => Translations::groups(['master-data']),
            'masterDataTabs' => MasterDataTabs::for($request),
            'escalation' => [
                'days' => EscalationSettings::days(),
                'max' => EscalationSettings::MAX_DAYS,
                'default' => (int) config('rms.workflow.escalation_days'),
            ],
            'templates' => $templates,
            'can' => ['update' => $user->can('update', AppSetting::class)],
            'urls' => [
                'escalation' => route('master-data.notifications.escalation'),
                'templates' => route('master-data.notifications.templates'),
            ],
        ]);
    }

    public function updateEscalation(EscalationSettingsRequest $request, UpdateEscalationDaysAction $updateDays): RedirectResponse
    {
        $updateDays->execute($request->integer('days'));

        return back()->with('status', __('master-data.notifications.flash.escalation_saved'));
    }

    public function updateTemplates(NotificationTemplatesRequest $request, UpdateNotificationTemplatesAction $updateTemplates): RedirectResponse
    {
        $updateTemplates->execute($request->texts());

        return back()->with('status', __('master-data.notifications.flash.templates_saved'));
    }
}
