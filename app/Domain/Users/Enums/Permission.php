<?php

declare(strict_types=1);

namespace App\Domain\Users\Enums;

// Permission ditambahkan per modul seiring pembangunannya.
enum Permission: string
{
    case UsersManage = 'users.manage';
    case MasterDataView = 'master-data.view';
    case MasterDataManage = 'master-data.manage';
    case AuditView = 'audit.view';
    case RisksView = 'risks.view';
    // Melihat risiko seluruh unit tanpa pembatasan unit kerja (FR-UM-06).
    case RisksViewAll = 'risks.view-all';
    case RisksManage = 'risks.manage';
    // Approver risiko dan penilaian unitnya (FR-WF-01).
    case RisksApprove = 'risks.approve';
    // Tahap kedua persetujuan risk acceptance di atas appetite (FR-RT-07).
    case RisksApproveAcceptance = 'risks.approve-acceptance';
    // Pendapat atas penerimaan risiko sebelum keputusan Direksi; bukan persetujuan (FR-RT-08).
    case RisksGiveOpinion = 'risks.give-opinion';
    // Menyusun dan menerbitkan laporan bulanan, triwulanan, dan tahunan Tim MR (FR-RP-08).
    case ReportsPublish = 'reports.publish';
    case IncidentsView = 'incidents.view';
    // Pelaporan insiden oleh pengguna yang punya unit kerja (FR-LE-01).
    case IncidentsReport = 'incidents.report';
}
