import { Link, router } from '@inertiajs/react';
import { Person } from '@/components/user-avatar';
import { Pencil, TriangleAlert } from 'lucide-react';
import { ConfirmButton } from '@/components/confirm-button';
import { PageHeader } from '@/components/page-header';
import { RiskHeatMap } from '@/components/risk-heat-map';
import { ScoreBadge } from '@/components/score-badge';
import { DetailList, SectionCard } from '@/components/section-card';
import { Status } from '@/components/status-badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { WorkflowPanel } from '@/components/workflow-panel';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { MatrixData, Score, StatusValue, WorkflowData } from '@/types';

type Props = {
    assessment: {
        id: number;
        period: string;
        matrix: string;
        appetite: number | null;
        exceedsAppetite: boolean;
        residualIncreaseReason: string | null;
        creator: string;
        updatedAt: string;
        status: StatusValue;
        scores: Array<{ type: string; label: string; score: Score | null; likelihood: number | null; impact: number | null; justification: string | null }>;
        controls: Array<{ id: number; name: string; description: string | null; type: string; design: string | null; effectiveness: StatusValue }>;
    };
    risk: { code: string; title: string; href: string };
    heatMap: { matrix: MatrixData; markers: Array<{ likelihood: number; impact: number; label: string }> };
    workflow: WorkflowData;
    can: { update: boolean; delete: boolean };
    urls: { risks: string; edit: string; destroy: string };
};

export default function AssessmentShow({ assessment, risk, heatMap, workflow, can, urls }: Props) {
    const { t } = useTranslation();

    return (
        <AppLayout title={`${risk.code} · ${assessment.period}`}>
            <PageHeader
                title={t('assessments.title_for', { period: assessment.period })}
                description={risk.title}
                crumbs={[{ label: t('risks.title'), href: urls.risks }, { label: risk.code, href: risk.href }]}
                actions={
                    <>
                        {can.delete && (
                            <ConfirmButton
                                destructive
                                className="text-destructive"
                                description={t('assessments.confirm_delete', { period: assessment.period })}
                                confirmLabel={t('app.actions.delete')}
                                onConfirm={() => router.delete(urls.destroy)}
                            >
                                {t('app.actions.delete')}
                            </ConfirmButton>
                        )}
                        {can.update && (
                            <Button asChild>
                                <Link href={urls.edit}>
                                    <Pencil aria-hidden="true" />
                                    {t('app.actions.edit')}
                                </Link>
                            </Button>
                        )}
                    </>
                }
            >
                <div className="pt-1">
                    <Status status={assessment.status} />
                </div>
            </PageHeader>

            {assessment.exceedsAppetite && (
                <Alert className="mb-6 border-warning/40 text-warning" role="status">
                    <TriangleAlert />
                    <AlertDescription className="text-warning">{t('assessments.warnings.exceeds_appetite', { appetite: assessment.appetite ?? '' })}</AlertDescription>
                </Alert>
            )}

            <div className="mb-6 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                {assessment.scores.map((item) => (
                    <SectionCard key={item.type} title={item.label} action={item.score && <ScoreBadge score={item.score} />}>
                        <CardContent className="grid gap-2 py-4 text-sm">
                            {item.score ? (
                                <>
                                    <p className="text-muted-foreground tabular-nums">
                                        {t('assessments.fields.likelihood')} {item.likelihood}, {t('assessments.fields.impact')} {item.impact}
                                    </p>
                                    <p className="whitespace-pre-line">{item.justification}</p>
                                    {item.type === 'residual' && assessment.residualIncreaseReason && (
                                        <p className="mt-2">
                                            <strong>{t('assessments.fields.residual_increase_reason')}:</strong> {assessment.residualIncreaseReason}
                                        </p>
                                    )}
                                </>
                            ) : (
                                <p className="text-muted-foreground">{t('assessments.not_set')}</p>
                            )}
                        </CardContent>
                    </SectionCard>
                ))}
            </div>

            <div className="grid gap-6 xl:grid-cols-12">
                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 xl:col-span-7">
                    <SectionCard title={t('assessments.sections.controls')} empty={assessment.controls.length === 0 && t('assessments.empty_controls')}>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('assessments.fields.control_name')}</TableHead>
                                    <TableHead>{t('assessments.fields.control_type')}</TableHead>
                                    <TableHead>{t('assessments.fields.control_design')}</TableHead>
                                    <TableHead>{t('assessments.fields.effectiveness')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {assessment.controls.map((control) => (
                                    <TableRow key={control.id}>
                                        <TableCell className="whitespace-normal">
                                            {control.name}
                                            {control.description && <div className="text-xs whitespace-pre-line text-muted-foreground">{control.description}</div>}
                                        </TableCell>
                                        <TableCell>{control.type}</TableCell>
                                        <TableCell>{control.design ?? <span className="text-muted-foreground">{t('assessments.design.unset')}</span>}</TableCell>
                                        <TableCell>
                                            <Status status={control.effectiveness} />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </SectionCard>

                    <SectionCard title={t('assessments.fields.period')}>
                        <CardContent className="py-4">
                            <DetailList
                                items={[
                                    { label: t('assessments.fields.period'), value: assessment.period },
                                    { label: t('assessments.fields.matrix'), value: assessment.matrix },
                                    { label: t('assessments.fields.appetite'), value: <span className="tabular-nums">{assessment.appetite ?? '–'}</span> },
                                    {
                                        label: t('risks.fields.created_by'),
                                        value: (
                                            <>
                                                <Person name={assessment.creator} /> · <span className="tabular-nums">{assessment.updatedAt}</span>
                                            </>
                                        ),
                                    },
                                ]}
                            />
                        </CardContent>
                    </SectionCard>
                </div>

                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 xl:col-span-5">
                    <WorkflowPanel workflow={workflow} />

                    <SectionCard title={t('assessments.sections.heat_map')}>
                        <CardContent className="grid gap-2 py-4">
                            <RiskHeatMap matrix={heatMap.matrix} markers={heatMap.markers} />
                            <p className="text-xs text-muted-foreground">{t('assessments.markers.legend')}</p>
                        </CardContent>
                    </SectionCard>
                </div>
            </div>
        </AppLayout>
    );
}
