<?php

declare(strict_types=1);

namespace App\Domain\Users\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Policies\UserPolicy;
use App\Domain\Workflow\Support\Delegations;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $username
 * @property ?string $email
 * @property ?string $avatar_path
 * @property string $password
 * @property UserStatus $status
 * @property bool $must_change_password
 * @property ?\Illuminate\Support\Carbon $password_changed_at
 * @property int $failed_login_attempts
 * @property ?\Illuminate\Support\Carbon $locked_until
 * @property ?\Illuminate\Support\Carbon $last_login_at
 * @property ?string $last_login_ip
 */
// Atribut keamanan (status, password, penguncian) hanya diubah lewat Action, bukan mass assignment.
#[Fillable(['name', 'username', 'email'])]
#[Hidden(['password'])]
#[UseFactory(UserFactory::class)]
#[UsePolicy(UserPolicy::class)]
class User extends Authenticatable
{
    use Auditable;
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use HasRoles;
    use Notifiable;

    public const int PASSWORD_MAX_AGE_DAYS = 90;

    // Tanpa "remember me": sesi wajib berakhir setelah 15 menit idle (NFR-05).
    protected $rememberTokenName = '';

    /** @var list<int>|null */
    private ?array $scopedOrgUnitIds = null;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => UserStatus::class,
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'failed_login_attempts' => 'integer',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsToMany<OrgUnit, $this>
     */
    public function orgUnits(): BelongsToMany
    {
        return $this->belongsToMany(OrgUnit::class);
    }

    /**
     * FR-UM-06: unit kerja pengguna beserta sub-unitnya, misalnya Kepala Bagian melihat data sub-bagiannya.
     * FR-UM-08: ditambah unit pemberi delegasi selama delegasinya berlaku.
     *
     * @return list<int>
     */
    public function scopedOrgUnitIds(): array
    {
        return $this->scopedOrgUnitIds ??= OrgUnit::withDescendantIds([
            ...$this->orgUnits()->pluck('org_units.id')->map(fn ($id): int => (int) $id)->all(),
            ...Delegations::delegatedUnitIds($this),
        ]);
    }

    public function canAccessOrgUnit(int $orgUnitId): bool
    {
        return in_array($orgUnitId, $this->scopedOrgUnitIds(), true);
    }

    /**
     * Hash password tidak boleh masuk log; login, penguncian, dan ganti password sudah tercatat di security_logs.
     *
     * @return list<string>
     */
    public function auditExcludedAttributes(): array
    {
        return ['password', 'failed_login_attempts', 'locked_until', 'last_login_at', 'last_login_ip', 'password_changed_at'];
    }

    public function isTemporarilyLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function passwordExpired(): bool
    {
        return $this->password_changed_at === null
            || $this->password_changed_at->lte(now()->subDays(self::PASSWORD_MAX_AGE_DAYS));
    }

    public function needsPasswordChange(): bool
    {
        return $this->must_change_password || $this->passwordExpired();
    }

    // Parameter v berisi nama file acak sehingga browser memuat ulang saat foto diganti.
    public function avatarUrl(): ?string
    {
        return $this->avatar_path === null ? null : route('avatars.show', ['user' => $this->id, 'v' => pathinfo($this->avatar_path, PATHINFO_FILENAME)]);
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return mb_strtoupper(implode('', array_map(
            fn (string $word): string => mb_substr($word, 0, 1),
            array_slice(array_filter($words), 0, 2),
        )));
    }
}
