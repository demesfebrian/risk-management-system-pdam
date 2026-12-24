<?php

declare(strict_types=1);

namespace App\Domain\Users\Enums;

enum Role: string
{
    case SuperAdmin = 'super-admin';
    case RiskAdmin = 'risk-admin';
    case RiskOwner = 'risk-owner';
    case RiskOfficer = 'risk-officer';
    // BRD menggabungkan Direksi dan Dewan Pengawas dalam satu kelompok, tetapi hanya Direksi
    // yang menyetujui risk acceptance (FR-RT-07), sehingga dipisah menjadi dua peran.
    case Direksi = 'direksi';
    case DewanPengawas = 'dewan-pengawas';
    case Spi = 'spi';
    case KetuaTimMr = 'ketua-tim-mr';

    public function label(): string
    {
        return __('users.roles.'.$this->value);
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            // Super Admin tidak mengubah maupun melihat data risiko.
            self::SuperAdmin => [Permission::UsersManage],
            self::RiskAdmin => [Permission::MasterDataView, Permission::MasterDataManage, Permission::RisksView, Permission::RisksViewAll, Permission::IncidentsView, Permission::IncidentsReport],
            // Risk Owner menyetujui, bukan menginput.
            self::RiskOwner => [Permission::RisksView, Permission::RisksApprove, Permission::IncidentsView, Permission::IncidentsReport],
            self::RiskOfficer => [Permission::RisksView, Permission::RisksManage, Permission::IncidentsView, Permission::IncidentsReport],
            self::Direksi => [Permission::RisksView, Permission::RisksViewAll, Permission::RisksApproveAcceptance, Permission::IncidentsView],
            self::DewanPengawas => [Permission::RisksView, Permission::RisksViewAll, Permission::IncidentsView],
            // SPI: read-only seluruh data dan audit trail (lini 3).
            self::Spi => [Permission::MasterDataView, Permission::AuditView, Permission::RisksView, Permission::RisksViewAll, Permission::IncidentsView],
            // Ketua Tim MR memberi pendapat, bukan persetujuan, dan tidak mewarisi hak Risk Admin (FR-RT-08).
            self::KetuaTimMr => [Permission::RisksView, Permission::RisksViewAll, Permission::RisksGiveOpinion, Permission::ReportsPublish, Permission::IncidentsView],
        };
    }
}
