<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Support;

// FR-NT-02: templat yang boleh diubah Risk Admin beserta placeholder yang tersedia di tiap bagian.
// Pengingat mitigasi tidak ikut karena teksnya bergantung pada bentuk jamak sisa hari.
final class NotificationTemplateCatalog
{
    public const int TITLE_MAX = 200;

    public const int BODY_MAX = 1000;

    private const array WORKFLOW = [
        'title' => ['type'],
        'body' => ['actor', 'type', 'title'],
    ];

    /**
     * @return array<string, array{title: list<string>, body: list<string>}>
     */
    public static function templates(): array
    {
        return [
            'workflow.awaiting' => self::WORKFLOW,
            'workflow.approved' => self::WORKFLOW,
            'workflow.returned' => self::WORKFLOW,
            'workflow.rejected' => self::WORKFLOW,
            'workflow.escalated' => ['title' => ['type', 'days'], 'body' => ['type', 'title', 'days', 'approvers', 'unit']],
            'kri_breach' => ['title' => ['kri', 'risk', 'status'], 'body' => ['kri', 'risk', 'period', 'value', 'status', 'yellow', 'red']],
            'kri_missing' => ['title' => ['kri', 'risk'], 'body' => ['kri', 'risk', 'period']],
            'incident_escalated' => ['title' => ['code', 'loss'], 'body' => ['code', 'title', 'unit', 'loss', 'threshold', 'status']],
            'report_ready' => ['title' => ['type'], 'body' => ['type', 'format', 'days']],
            'report_scheduled' => ['title' => ['type'], 'body' => ['type', 'format', 'days']],
        ];
    }

    /**
     * @return list<string>
     */
    public static function placeholders(string $field): array
    {
        [$template, $part] = [substr($field, 0, (int) strrpos($field, '.')), substr($field, (int) strrpos($field, '.') + 1)];

        return self::templates()[$template][$part] ?? [];
    }

    /**
     * @return list<string> nama field lengkap, mis. workflow.awaiting.title
     */
    public static function fields(): array
    {
        $fields = [];

        foreach (array_keys(self::templates()) as $template) {
            $fields[] = $template.'.title';
            $fields[] = $template.'.body';
        }

        return $fields;
    }

    public static function maxLength(string $field): int
    {
        return str_ends_with($field, '.title') ? self::TITLE_MAX : self::BODY_MAX;
    }
}
