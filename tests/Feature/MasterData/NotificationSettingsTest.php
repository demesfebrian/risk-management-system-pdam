<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\MasterData\Models\AppSetting;
use App\Domain\Notifications\Actions\UpdateNotificationTemplatesAction;
use App\Domain\Notifications\Notifications\WorkflowNotification;
use App\Domain\Notifications\Support\NotificationTemplateCatalog;
use App\Domain\Notifications\Support\NotificationText;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use App\Domain\Workflow\Support\EscalationSettings;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, string>  $texts  kunci field memakai titik, mis. workflow.awaiting.title
 * @return array{texts: array<string, string>}
 */
function templatePayload(array $texts): array
{
    $encoded = [];

    foreach ($texts as $field => $text) {
        $encoded[str_replace('.', '-', $field)] = $text;
    }

    return ['texts' => $encoded];
}

it('restricts the notification settings page by role', function (Role $role, int $status) {
    $response = $this->actingAs(userWithRole($role))->get(route('master-data.notifications'))->assertStatus($status);

    if ($status === 200) {
        $response->assertInertia(fn (Assert $page) => $page
            ->component('master-data/notifications')
            ->where('escalation.days', 3)
            ->has('templates', count(NotificationTemplateCatalog::templates())));
    }
})->with([
    'Risk Admin' => [Role::RiskAdmin, 200],
    'SPI (read-only)' => [Role::Spi, 200],
    'Super Admin' => [Role::SuperAdmin, 403],
    'Risk Owner' => [Role::RiskOwner, 403],
    'Risk Officer' => [Role::RiskOfficer, 403],
]);

it('lets only Risk Admin change the settings', function () {
    $spi = userWithRole(Role::Spi);

    $this->actingAs($spi)->put(route('master-data.notifications.escalation'), ['days' => 2])->assertForbidden();
    $this->actingAs($spi)->put(route('master-data.notifications.templates'), templatePayload([]))->assertForbidden();

    expect(AppSetting::count())->toBe(0);
});

it('saves the escalation limit and audits it (FR-WF-05)', function () {
    $admin = userWithRole(Role::RiskAdmin);

    $this->actingAs($admin)
        ->put(route('master-data.notifications.escalation'), ['days' => 5])
        ->assertRedirect()
        ->assertSessionHas('status');

    expect(EscalationSettings::days())->toBe(5)
        ->and(AuditLog::where('auditable_type', 'app_setting')->where('user_id', $admin->id)->count())->toBe(1);
});

it('validates the escalation limit', function (mixed $days) {
    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->put(route('master-data.notifications.escalation'), ['days' => $days])
        ->assertSessionHasErrors('days');

    expect(AppSetting::count())->toBe(0);
})->with(['negative' => [-1], 'too large' => [31], 'not a number' => ['abc'], 'empty' => ['']]);

it('keeps the default text until a template is changed (FR-NT-02)', function () {
    expect(NotificationText::make('workflow.awaiting.title', ['type' => 'Risiko']))->toBe('Risiko menunggu persetujuan Anda');
});

it('saves a custom template and uses it with placeholders replaced', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->put(route('master-data.notifications.templates'), templatePayload(['workflow.awaiting.title' => 'Mohon tinjau :type']))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(NotificationText::make('workflow.awaiting.title', ['type' => 'Risiko']))->toBe('Mohon tinjau Risiko')
        ->and(NotificationText::make('workflow.approved.title', ['type' => 'Risiko']))->toBe('Risiko disetujui');
});

it('does not store blank texts or texts equal to the default', function () {
    app(UpdateNotificationTemplatesAction::class)->execute([
        'workflow.awaiting.title' => '  ',
        'workflow.approved.title' => ':type disetujui',
        'workflow.returned.title' => 'Dikembalikan: :type',
    ]);

    expect(NotificationText::overrides())->toBe(['workflow.returned.title' => 'Dikembalikan: :type']);
});

it('returns to the default when a template is cleared', function () {
    app(UpdateNotificationTemplatesAction::class)->execute(['workflow.awaiting.title' => 'Mohon tinjau :type']);
    app(UpdateNotificationTemplatesAction::class)->execute(['workflow.awaiting.title' => '']);

    expect(NotificationText::make('workflow.awaiting.title', ['type' => 'Risiko']))->toBe('Risiko menunggu persetujuan Anda');
});

it('ignores stored overrides for unknown fields', function () {
    AppSetting::create(['key' => NotificationText::KEY, 'value' => json_encode(['bogus.title' => 'x', 'workflow.awaiting.title' => 'Ok :type'])]);

    expect(NotificationText::overrides())->toBe(['workflow.awaiting.title' => 'Ok :type']);
});

it('rejects placeholders that the template does not offer', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->put(route('master-data.notifications.templates'), templatePayload(['workflow.awaiting.title' => 'Halo :actor']))
        ->assertSessionHasErrors('texts.workflow-awaiting-title');

    expect(NotificationText::overrides())->toBe([]);
});

it('accepts colons that are not placeholders', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->put(route('master-data.notifications.templates'), templatePayload(['workflow.awaiting.title' => 'Perhatian: :type pukul 10:30 (rapat:pagi)']))
        ->assertSessionHasNoErrors();
});

it('limits the template length', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->put(route('master-data.notifications.templates'), templatePayload(['workflow.awaiting.title' => str_repeat('a', NotificationTemplateCatalog::TITLE_MAX + 1)]))
        ->assertSessionHasErrors('texts.workflow-awaiting-title');
});

it('sends notifications with the custom template text', function () {
    app(UpdateNotificationTemplatesAction::class)->execute([
        'workflow.awaiting.title' => 'Mohon tinjau :type',
        'workflow.awaiting.body' => ':actor meminta Anda memeriksa :type ":title".',
    ]);

    $notification = new WorkflowNotification(Risk::factory()->create(), WorkflowNotification::AWAITING, 'Rina', null);

    expect($notification->title())->toBe('Mohon tinjau Risiko')
        ->and($notification->body())->toStartWith('Rina meminta Anda memeriksa risiko "');
});
