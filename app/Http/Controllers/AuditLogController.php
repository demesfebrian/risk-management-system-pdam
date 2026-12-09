<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Audit\Enums\SecurityEvent;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Models\SecurityLog;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

// FR-AT-01, FR-AT-02: hanya baca; tidak ada aksi ubah atau hapus (FR-AT-03).
class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AuditLog::class);

        $tab = $request->string('tab')->toString() === 'security' ? 'security' : 'data';
        $filters = [
            'tab' => $tab,
            'search' => $request->string('search')->trim()->toString(),
            'entity' => $tab === 'data' ? $request->string('entity')->toString() : '',
            'event' => $request->string('event')->toString(),
            'from' => $request->string('from')->toString(),
            'to' => $request->string('to')->toString(),
        ];

        $logs = $tab === 'data' ? $this->auditLogs($filters) : $this->securityLogs($filters);

        return Inertia::render('audit/index', [
            'pageTranslations' => Translations::groups(['audit']),
            'filters' => $filters,
            'options' => [
                'entities' => $tab === 'data' ? $this->entityOptions() : [],
                'events' => $tab === 'data' ? Present::options(AuditEvent::cases()) : Present::options(SecurityEvent::cases()),
            ],
            'logs' => [
                'data' => $logs->getCollection()->map(fn (AuditLog|SecurityLog $log): array => $log instanceof AuditLog ? [
                    'id' => $log->id,
                    'at' => $this->time($log->created_at),
                    'user' => $log->username ?? __('audit.system'),
                    'event' => Present::status($log->event),
                    'label' => $log->auditable_label ?? '#'.$log->auditable_id,
                    'entity' => self::entityLabel($log->auditable_type).' #'.$log->auditable_id,
                    'fields' => Str::limit(implode(', ', $log->changedFields()), 60),
                    'ip' => $log->ip_address,
                ] : [
                    'id' => $log->id,
                    'at' => $this->time($log->created_at),
                    'user' => $log->username ?? __('audit.system'),
                    'event' => ['value' => $log->event->value, 'label' => $log->event->label(), 'tone' => 'neutral'],
                    'ip' => $log->ip_address,
                ])->all(),
                'meta' => Present::pagination($logs),
            ],
            // Detail hanya dimuat saat diminta lewat partial reload.
            'detail' => Inertia::optional(fn (): ?array => $tab === 'data' ? $this->detail($request->integer('detail')) : null),
            'urls' => ['index' => route('audit.index')],
        ]);
    }

    /**
     * @return ?array<string, mixed>
     */
    private function detail(int $id): ?array
    {
        $log = AuditLog::find($id);

        if ($log === null) {
            return null;
        }

        return [
            'id' => $log->id,
            'title' => $log->event->label().': '.self::entityLabel($log->auditable_type).' '.($log->auditable_label ?? '#'.$log->auditable_id),
            'at' => $this->time($log->created_at),
            'user' => $log->username ?? __('audit.system'),
            'ip' => $log->ip_address,
            'userAgent' => $log->user_agent,
            'changes' => array_map(fn (string $field): array => [
                'field' => $field,
                'old' => self::formatValue($log->old_values[$field] ?? null),
                'new' => self::formatValue($log->new_values[$field] ?? null),
            ], $log->changedFields()),
        ];
    }

    private static function entityLabel(string $alias): string
    {
        $key = 'audit.entities.'.$alias;

        return Lang::has($key) ? __($key) : $alias;
    }

    private static function formatValue(mixed $value): string
    {
        return match (true) {
            $value === null => '–',
            is_bool($value) => $value ? 'true' : 'false',
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '',
            is_scalar($value) => (string) $value,
            default => '',
        };
    }

    private function time(\DateTimeInterface $at): string
    {
        return CarbonImmutable::instance($at)->timezone((string) config('app.display_timezone'))->format('d/m/Y H:i:s');
    }

    /**
     * @param  array<string, string>  $filters
     * @return LengthAwarePaginator<int, AuditLog>
     */
    private function auditLogs(array $filters): LengthAwarePaginator
    {
        $query = AuditLog::query()
            ->when($filters['entity'] !== '', fn (Builder $query) => $query->where('auditable_type', $filters['entity']))
            ->when(AuditEvent::tryFrom($filters['event']), fn (Builder $query, AuditEvent $event) => $query->where('event', $event))
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $query->where(fn (Builder $inner) => $inner->where('username', 'like', $term)->orWhere('auditable_label', 'like', $term));
            });

        return $this->applyDateRange($query, $filters)->orderByDesc('id')->paginate(25)->withQueryString();
    }

    /**
     * @param  array<string, string>  $filters
     * @return LengthAwarePaginator<int, SecurityLog>
     */
    private function securityLogs(array $filters): LengthAwarePaginator
    {
        $query = SecurityLog::query()
            ->when(SecurityEvent::tryFrom($filters['event']), fn (Builder $query, SecurityEvent $event) => $query->where('event', $event))
            ->when($filters['search'] !== '', fn (Builder $query) => $query->where('username', 'like', '%'.$filters['search'].'%'));

        return $this->applyDateRange($query, $filters)->orderByDesc('id')->paginate(25)->withQueryString();
    }

    /**
     * Tanggal filter dibaca dalam zona waktu tampilan, sedangkan log disimpan dalam UTC.
     *
     * @template TModel of AuditLog|SecurityLog
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, string>  $filters
     * @return Builder<TModel>
     */
    private function applyDateRange(Builder $query, array $filters): Builder
    {
        $from = $this->parseDate($filters['from'])?->startOfDay();
        $to = $this->parseDate($filters['to'])?->endOfDay();

        return $query
            ->when($from !== null, fn (Builder $query) => $query->where('created_at', '>=', $from?->utc()))
            ->when($to !== null, fn (Builder $query) => $query->where('created_at', '<=', $to?->utc()));
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        if ($value === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('Y-m-d', $value, (string) config('app.display_timezone')) ?: null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function entityOptions(): array
    {
        return AuditLog::query()->distinct()->orderBy('auditable_type')->pluck('auditable_type')
            ->map(fn (string $alias): array => ['value' => $alias, 'label' => self::entityLabel($alias)])
            ->values()
            ->all();
    }
}
