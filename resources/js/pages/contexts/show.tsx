import { Link, router } from '@inertiajs/react';
import { Copy, Download, Pencil } from 'lucide-react';
import type { ReactNode } from 'react';
import { ConfirmButton } from '@/components/confirm-button';
import { PageHeader } from '@/components/page-header';
import { DetailList, SectionCard } from '@/components/section-card';
import { Status } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { WorkflowPanel } from '@/components/workflow-panel';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { StatusValue, WorkflowData } from '@/types';

type Props = {
    context: {
        name: string;
        unit: string;
        period: string;
        owner: string;
        officer: string;
        updatedAt: string;
        status: StatusValue;
        objectives: Array<{ id: number; description: string; target: string; source: string }>;
        stakeholders: Array<{ id: number; name: string; type: string; relationship: string }>;
        regulations: Array<{ id: number; name: string; provision: string }>;
    };
    workflow: WorkflowData;
    can: { update: boolean; delete: boolean; copy: boolean };
    urls: { index: string; edit: string; destroy: string; copy: string; pdf: string };
};

function Rows({ heads, rows }: { heads: string[]; rows: Array<{ id: number; cells: ReactNode[] }> }) {
    return (
        <Table>
            <TableHeader>
                <TableRow>
                    {heads.map((head) => (
                        <TableHead key={head}>{head}</TableHead>
                    ))}
                </TableRow>
            </TableHeader>
            <TableBody>
                {rows.map((row) => (
                    <TableRow key={row.id}>
                        {row.cells.map((cell, index) => (
                            <TableCell key={heads[index]} className="align-top whitespace-pre-line">
                                {cell}
                            </TableCell>
                        ))}
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}

export default function ContextShow({ context, workflow, can, urls }: Props) {
    const { t } = useTranslation();

    return (
        <AppLayout title={context.name}>
            <PageHeader
                title={context.name}
                crumbs={[{ label: t('contexts.title'), href: urls.index }, { label: context.name }]}
                actions={
                    <>
                        {can.delete && (
                            <ConfirmButton destructive className="text-destructive" description={t('contexts.confirm_delete', { name: context.name })} confirmLabel={t('app.actions.delete')} onConfirm={() => router.delete(urls.destroy)}>
                                {t('app.actions.delete')}
                            </ConfirmButton>
                        )}
                        <Button variant="outline" asChild>
                            <a href={urls.pdf}>
                                <Download aria-hidden="true" />
                                {t('contexts.actions.print')}
                            </a>
                        </Button>
                        {can.copy && (
                            <Button variant="outline" asChild>
                                <Link href={urls.copy}>
                                    <Copy aria-hidden="true" />
                                    {t('contexts.actions.copy')}
                                </Link>
                            </Button>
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
                    <Status status={context.status} />
                </div>
            </PageHeader>

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-8">
                    <SectionCard title={t('contexts.sections.objectives')}>
                        <Rows
                            heads={[t('contexts.fields.objective'), t('contexts.fields.target_unit'), t('contexts.fields.source')]}
                            rows={context.objectives.map((row) => ({ id: row.id, cells: [row.description, row.target, row.source] }))}
                        />
                    </SectionCard>
                    <SectionCard title={t('contexts.sections.stakeholders')}>
                        <Rows
                            heads={[t('contexts.fields.stakeholder'), t('contexts.fields.stakeholder_type'), t('contexts.fields.relationship')]}
                            rows={context.stakeholders.map((row) => ({ id: row.id, cells: [row.name, row.type, row.relationship] }))}
                        />
                    </SectionCard>
                    <SectionCard title={t('contexts.sections.regulations')}>
                        <Rows heads={[t('contexts.fields.regulation'), t('contexts.fields.provision')]} rows={context.regulations.map((row) => ({ id: row.id, cells: [row.name, row.provision] }))} />
                    </SectionCard>
                </div>

                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-4">
                    <SectionCard title={t('contexts.sections.identity')}>
                        <CardContent className="py-4">
                            <DetailList
                                items={[
                                    { label: t('contexts.fields.unit'), value: context.unit },
                                    { label: t('contexts.fields.period'), value: context.period },
                                    { label: t('contexts.fields.owner'), value: context.owner },
                                    { label: t('contexts.fields.officer'), value: context.officer },
                                    { label: t('contexts.fields.updated_at'), value: <span className="tabular-nums">{context.updatedAt}</span> },
                                ]}
                            />
                        </CardContent>
                    </SectionCard>
                    <WorkflowPanel workflow={workflow} />
                </div>
            </div>
        </AppLayout>
    );
}
