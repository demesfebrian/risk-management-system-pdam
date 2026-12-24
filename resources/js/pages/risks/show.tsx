import { Link, router } from '@inertiajs/react';
import { Person } from '@/components/user-avatar';
import { Pencil } from 'lucide-react';
import { AttachmentsCard } from '@/components/attachments-card';
import { ConfirmButton } from '@/components/confirm-button';
import { PageHeader } from '@/components/page-header';
import { IncidentsTable, KrisTable, TreatmentsTable } from '@/components/record-tables';
import { ScoreBadge } from '@/components/score-badge';
import { DetailList, SectionCard } from '@/components/section-card';
import { Status, StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { WorkflowPanel } from '@/components/workflow-panel';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { AttachmentsData, IncidentRow, KriRow, Score, StatusValue, TreatmentRow, WorkflowData } from '@/types';

type Props = {
    risk: {
        id: number;
        code: string;
        title: string;
        description: string | null;
        unit: string;
        categoryParent: string | null;
        category: string;
        processArea: string | null;
        publicHealth: boolean;
        acceptanceAllowed: boolean;
        contextObjective: { summary: string; period: string; href: string } | null;
        objective: string | null;
        sopCode: string | null;
        sopReference: string | null;
        owner: string;
        identifiedAt: string;
        creator: string;
        createdAt: string;
        status: StatusValue;
        needsReassessment: boolean;
        acceptanceExpired: boolean;
        causes: string[];
        causeTypes: Array<string | null>;
        impacts: string[];
    };
    scoreTypes: Array<{ value: string; label: string }>;
    assessments: Array<{ id: number; href: string; period: string; matrix: string; exceedsAppetite: boolean; scores: Record<string, Score | null>; status: StatusValue }>;
    treatments: TreatmentRow[];
    kris: KriRow[];
    incidents: IncidentRow[] | null;
    attachments: AttachmentsData;
    workflow: WorkflowData;
    can: { update: boolean; delete: boolean; assess: boolean; createTreatment: boolean; assignKri: boolean };
    urls: { index: string; edit: string; destroy: string; assess: string; createTreatment: string; assignKri: string };
};

export default function RiskShow({ risk, scoreTypes, assessments, treatments, kris, incidents, attachments, workflow, can, urls }: Props) {
    const { t } = useTranslation();

    return (
        <AppLayout title={risk.code}>
            <PageHeader
                title={risk.title}
                crumbs={[{ label: t('risks.title'), href: urls.index }, { label: risk.code }]}
                actions={
                    <>
                        {can.delete && (
                            <ConfirmButton
                                destructive
                                className="text-destructive"
                                description={t('risks.confirm_delete', { code: risk.code })}
                                confirmLabel={t('app.actions.delete')}
                                onConfirm={() => router.delete(urls.destroy)}
                            >
                                {t('app.actions.delete')}
                            </ConfirmButton>
                        )}
                        {can.update && (
                            <Button variant="outline" asChild>
                                <Link href={urls.edit}>
                                    <Pencil aria-hidden="true" />
                                    {t('app.actions.edit')}
                                </Link>
                            </Button>
                        )}
                        {can.assess && (
                            <Button asChild>
                                <Link href={urls.assess}>{t('assessments.actions.create')}</Link>
                            </Button>
                        )}
                    </>
                }
            >
                <div className="flex flex-wrap items-center gap-2 pt-1">
                    <Status status={risk.status} />
                    {risk.needsReassessment && <StatusBadge tone="warning">{t('risks.reassessment.badge')}</StatusBadge>}
                    {risk.acceptanceExpired && <StatusBadge tone="warning">{t('risks.acceptance_expired.badge')}</StatusBadge>}
                </div>
                {risk.needsReassessment && <p className="text-sm text-muted-foreground">{t('risks.reassessment.help')}</p>}
                {risk.acceptanceExpired && <p className="text-sm text-muted-foreground">{t('risks.acceptance_expired.help')}</p>}
            </PageHeader>

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-7">
                    <SectionCard title={t('risks.sections.identity')}>
                        <CardContent className="py-4">
                            <DetailList
                                items={[
                                    { label: t('risks.fields.code'), value: <span className="tabular-nums">{risk.code}</span> },
                                    { label: t('risks.fields.description'), value: risk.description ?? '–' },
                                    { label: t('risks.fields.unit'), value: risk.unit },
                                    {
                                        label: t('risks.fields.category'),
                                        value: (
                                            <>
                                                {risk.categoryParent && (
                                                    <>
                                                        {risk.categoryParent} <span className="text-muted-foreground" aria-hidden="true">›</span>{' '}
                                                    </>
                                                )}
                                                {risk.category}
                                            </>
                                        ),
                                    },
                                    { label: t('risks.fields.process_area'), value: risk.processArea ?? '–' },
                                    {
                                        label: t('risks.fields.acceptance'),
                                        value: risk.acceptanceAllowed ? t('risks.acceptance.allowed') : `${t('risks.acceptance.not_allowed')}${risk.publicHealth ? ` (${t('risks.fields.public_health')})` : ''}`,
                                    },
                                    {
                                        label: t('risks.fields.context_objective'),
                                        value: risk.contextObjective ? (
                                            <>
                                                <Link href={risk.contextObjective.href} className="underline underline-offset-4">
                                                    {risk.contextObjective.summary}
                                                </Link>{' '}
                                                · {risk.contextObjective.period}
                                            </>
                                        ) : (
                                            t('risks.help.context_objective_none')
                                        ),
                                    },
                                    { label: t('risks.fields.objective'), value: risk.objective ?? '–' },
                                    { label: t('risks.fields.sop_code'), value: [risk.sopCode, risk.sopReference].filter(Boolean).join(' / ') || '–' },
                                    { label: t('risks.fields.owner'), value: risk.owner },
                                    { label: t('risks.fields.identified_at'), value: <span className="tabular-nums">{risk.identifiedAt}</span> },
                                    {
                                        label: t('risks.fields.created_by'),
                                        value: (
                                            <>
                                                <Person name={risk.creator} /> · <span className="tabular-nums">{risk.createdAt}</span>
                                            </>
                                        ),
                                    },
                                ]}
                            />
                        </CardContent>
                    </SectionCard>

                    <SectionCard title={t('assessments.history.title')} empty={assessments.length === 0 && t('assessments.history.empty')}>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('assessments.fields.period')}</TableHead>
                                    {scoreTypes.map((type) => (
                                        <TableHead key={type.value}>{type.label}</TableHead>
                                    ))}
                                    <TableHead>{t('risks.fields.status')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {assessments.map((assessment) => (
                                    <TableRow key={assessment.id}>
                                        <TableCell className="whitespace-normal">
                                            <Link href={assessment.href} className="font-medium hover:underline">
                                                {assessment.period}
                                                <span className="block text-xs font-normal text-muted-foreground">{t('assessments.fields.matrix')}: {assessment.matrix}</span>
                                            </Link>
                                            {assessment.exceedsAppetite && (
                                                <div className="mt-1">
                                                    <StatusBadge tone="warning">{t('assessments.history.exceeds')}</StatusBadge>
                                                </div>
                                            )}
                                        </TableCell>
                                        {scoreTypes.map((type) => {
                                            const score = assessment.scores[type.value];
                                            return <TableCell key={type.value}>{score ? <ScoreBadge score={score} /> : <span className="text-muted-foreground">–</span>}</TableCell>;
                                        })}
                                        <TableCell>
                                            <Status status={assessment.status} />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </SectionCard>

                    <SectionCard
                        title={t('treatments.title')}
                        empty={treatments.length === 0 && t('treatments.empty_for_risk')}
                        action={
                            can.createTreatment && (
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={urls.createTreatment}>{t('treatments.actions.create')}</Link>
                                </Button>
                            )
                        }
                    >
                        <TreatmentsTable rows={treatments} />
                    </SectionCard>

                    <SectionCard
                        title={t('kri.title')}
                        empty={kris.length === 0 && t('kri.empty_for_risk')}
                        action={
                            can.assignKri && (
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={urls.assignKri}>{t('kri.actions.assign')}</Link>
                                </Button>
                            )
                        }
                    >
                        <KrisTable rows={kris} />
                    </SectionCard>

                    {incidents !== null && (
                        <SectionCard title={t('incidents.for_risk.title')} empty={incidents.length === 0 && t('incidents.for_risk.empty')}>
                            <IncidentsTable rows={incidents} />
                        </SectionCard>
                    )}

                    <AttachmentsCard attachments={attachments} />
                </div>

                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-5">
                    <WorkflowPanel workflow={workflow} />

                    {(['causes', 'impacts'] as const).map((section) => (
                        <SectionCard key={section} title={t(`risks.fields.${section}`)} empty={risk[section].length === 0 && '–'}>
                            <CardContent className="py-4">
                                <ol className="grid list-decimal gap-2 pl-5 text-sm">
                                    {risk[section].map((item, index) => (
                                        <li key={index} className="whitespace-pre-line">
                                            {section === 'causes' && risk.causeTypes[index] && <span className="mr-2 rounded border px-1.5 py-0.5 text-xs font-medium">{risk.causeTypes[index]}</span>}
                                            {item}
                                        </li>
                                    ))}
                                </ol>
                            </CardContent>
                        </SectionCard>
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}
