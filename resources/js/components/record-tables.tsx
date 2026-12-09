import { Link } from '@inertiajs/react';
import { Status, StatusBadge } from '@/components/status-badge';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import type { IncidentRow, KriRow, TreatmentRow } from '@/types';

export function TreatmentsTable({ rows, showRisk = false }: { rows: TreatmentRow[]; showRisk?: boolean }) {
    const { t } = useTranslation();

    return (
        <Table>
            <TableHeader>
                <TableRow>
                    {showRisk && <TableHead>{t('treatments.fields.risk')}</TableHead>}
                    <TableHead>{t('treatments.fields.action_plan')}</TableHead>
                    <TableHead>{t('treatments.fields.response')}</TableHead>
                    <TableHead>{t('treatments.fields.pic')}</TableHead>
                    <TableHead>{t('treatments.fields.due_date')}</TableHead>
                    <TableHead>{t('treatments.fields.progress')}</TableHead>
                    <TableHead>{t('treatments.fields.status')}</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {rows.map((row) => (
                    <TableRow key={row.id}>
                        {showRisk && <TableCell className="tabular-nums">{row.riskCode}</TableCell>}
                        <TableCell className="min-w-64 whitespace-normal">
                            <Link href={row.href} className="font-medium hover:underline">
                                {row.actionPlan}
                            </Link>
                        </TableCell>
                        <TableCell>{row.response}</TableCell>
                        <TableCell>{row.pic ?? '–'}</TableCell>
                        <TableCell className="tabular-nums">{row.dueDate ?? '–'}</TableCell>
                        <TableCell className="tabular-nums">{row.progress ?? '–'}</TableCell>
                        <TableCell>
                            <div className="flex flex-wrap gap-1">
                                <Status status={row.status} />
                                {row.monitoring && <Status status={row.monitoring} />}
                            </div>
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}

export function KrisTable({ rows, showRisk = false }: { rows: KriRow[]; showRisk?: boolean }) {
    const { t } = useTranslation();

    return (
        <Table>
            <TableHeader>
                <TableRow>
                    {showRisk && <TableHead>{t('kri.fields.risk')}</TableHead>}
                    <TableHead>{t('kri.fields.kri')}</TableHead>
                    <TableHead>{t('kri.fields.frequency')}</TableHead>
                    <TableHead className="text-right">{t('kri.fields.latest_value')}</TableHead>
                    <TableHead>{t('kri.fields.signal')}</TableHead>
                    <TableHead>{t('kri.fields.approval_status')}</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {rows.map((row) => (
                    <TableRow key={row.id}>
                        {showRisk && (
                            <TableCell className="tabular-nums">
                                <Link href={row.riskHref} className="hover:underline">
                                    {row.riskCode}
                                </Link>
                            </TableCell>
                        )}
                        <TableCell className="whitespace-normal">
                            <Link href={row.href} className="font-medium hover:underline">
                                {row.name}
                            </Link>
                            <div className="text-xs text-muted-foreground">
                                {row.code} · {row.unit}
                            </div>
                        </TableCell>
                        <TableCell>{row.frequency}</TableCell>
                        <TableCell className="text-right tabular-nums">
                            {row.latestValue ?? '–'}
                            {row.latestPeriod && <div className="text-xs text-muted-foreground">{row.latestPeriod}</div>}
                        </TableCell>
                        <TableCell>{row.signal ? <Status status={row.signal} /> : <span className="text-sm text-muted-foreground">{t('kri.no_value')}</span>}</TableCell>
                        <TableCell>
                            <Status status={row.status} />
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}

export function IncidentsTable({ rows, detailed = false }: { rows: IncidentRow[]; detailed?: boolean }) {
    const { t } = useTranslation();

    return (
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>{t('incidents.fields.code')}</TableHead>
                    <TableHead>{t('incidents.fields.occurred_at')}</TableHead>
                    <TableHead>{t('incidents.fields.title')}</TableHead>
                    {detailed && <TableHead>{t('incidents.fields.unit')}</TableHead>}
                    {detailed && <TableHead>{t('incidents.fields.type')}</TableHead>}
                    <TableHead className="text-right">{t('incidents.fields.net_loss')}</TableHead>
                    <TableHead>{t('incidents.fields.status')}</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {rows.map((row) => (
                    <TableRow key={row.id}>
                        <TableCell className="tabular-nums">
                            <Link href={row.href} className="font-medium hover:underline">
                                {row.code}
                            </Link>
                        </TableCell>
                        <TableCell className="tabular-nums">{row.occurredAt}</TableCell>
                        <TableCell className="min-w-56 whitespace-normal">{row.title}</TableCell>
                        {detailed && <TableCell className="whitespace-normal">{row.unit}</TableCell>}
                        {detailed && <TableCell>{row.type}</TableCell>}
                        <TableCell className="text-right tabular-nums">{row.netLoss}</TableCell>
                        <TableCell>
                            <div className="flex flex-wrap gap-1">
                                <Status status={row.status} />
                                {row.escalated && <StatusBadge tone="danger">{t('incidents.escalation.short')}</StatusBadge>}
                            </div>
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}
