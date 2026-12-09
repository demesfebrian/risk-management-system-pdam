<?php

declare(strict_types=1);

namespace App\Domain\Audit\Concerns;

use App\Domain\Audit\Actions\RecordAuditAction;
use App\Domain\Audit\Enums\AuditEvent;
use Illuminate\Support\Str;

/**
 * FR-AT-01: mencatat create/update/delete model ke audit_logs dalam transaksi yang sama.
 * Perubahan lewat query builder (mis. Model::query()->update()) tidak melewati event model,
 * sehingga Action harus menyimpan lewat instance model.
 */
trait Auditable
{
    private const array AUDIT_ALWAYS_EXCLUDED = ['id', 'created_at', 'updated_at'];

    public static function bootAuditable(): void
    {
        static::created(function (self $model): void {
            $model->recordAudit(AuditEvent::Created, null, $model->auditValues($model->getAttributes()));
        });

        static::updated(function (self $model): void {
            $old = [];
            $new = [];

            // Atribut yang tidak dimuat saat create (mis. kolom nullable tanpa nilai) bisa tercatat "berubah" dari null ke null.
            foreach ($model->auditValues($model->getChanges()) as $key => $value) {
                $original = $model->normalizeAuditValue($key, $model->getRawOriginal($key));

                if (! self::auditValuesEqual($original, $value)) {
                    $old[$key] = $original;
                    $new[$key] = $value;
                }
            }

            if ($new === []) {
                return;
            }

            $model->recordAudit(AuditEvent::Updated, $old, $new);
        });

        static::deleted(function (self $model): void {
            $model->recordAudit(AuditEvent::Deleted, $model->auditValues($model->getAttributes()), null);
        });
    }

    public static function auditAlias(): string
    {
        return Str::snake(class_basename(static::class));
    }

    public function auditLabel(): ?string
    {
        $label = $this->getAttribute('name') ?? $this->getAttribute('label') ?? $this->getAttribute('code');

        return is_scalar($label) ? (string) $label : null;
    }

    /**
     * Atribut yang tidak dicatat, mis. hash password atau penanda keamanan yang sudah tercatat di security_logs.
     *
     * @return list<string>
     */
    public function auditExcludedAttributes(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function recordAudit(AuditEvent $event, ?array $old, ?array $new): void
    {
        app(RecordAuditAction::class)->execute(
            $event,
            static::auditAlias(),
            (int) $this->getKey(),
            $this->auditLabel(),
            $old,
            $new,
        );
    }

    private static function auditValuesEqual(mixed $old, mixed $new): bool
    {
        if ($old === null || $new === null) {
            return $old === $new;
        }

        // Nilai dari database dan dari input bisa berbeda tipe (1 dan "1", true dan 1).
        if (is_scalar($old) && is_scalar($new)) {
            return (string) $old === (string) $new || (is_bool($old) || is_bool($new)) && (bool) $old === (bool) $new;
        }

        return $old == $new;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function auditValues(array $attributes): array
    {
        $excluded = [...self::AUDIT_ALWAYS_EXCLUDED, ...$this->auditExcludedAttributes()];
        $values = [];

        foreach (array_diff_key($attributes, array_flip($excluded)) as $key => $value) {
            $values[$key] = $this->normalizeAuditValue($key, $value);
        }

        return $values;
    }

    // Kolom boolean tersimpan sebagai 0/1 di database tetapi bisa true/false di atribut model.
    private function normalizeAuditValue(string $key, mixed $value): mixed
    {
        if ($value !== null && $this->hasCast($key, ['bool', 'boolean'])) {
            return (bool) $value;
        }

        return $value;
    }
}
