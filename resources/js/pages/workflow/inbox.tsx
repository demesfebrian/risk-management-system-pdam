import { Link } from '@inertiajs/react';
import { Inbox } from 'lucide-react';
import { EmptyState } from '@/components/list-filters';
import { PageHeader } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { Card } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';

type InboxRow = { key: string; type: string; title: string; unit: string; href: string; since: string | null };

type Props = { awaiting: InboxRow[]; opinions: InboxRow[]; returned: InboxRow[] };

// FR-WF-04: yang paling lama menunggu tampil paling atas.
export default function InboxPage({ awaiting, opinions, returned }: Props) {
    const { t } = useTranslation();
    const sections = [
        { key: 'awaiting', rows: awaiting },
        { key: 'opinions', rows: opinions },
        { key: 'returned', rows: returned },
    ].filter((section) => section.rows.length > 0);

    return (
        <AppLayout title={t('workflow.inbox.title')}>
            <PageHeader title={t('workflow.inbox.title')} description={t('workflow.inbox.subtitle')} />

            {sections.length === 0 ? (
                <Card className="py-0">
                    <EmptyState icon={Inbox} title={t('workflow.inbox.empty')} />
                </Card>
            ) : (
                <div className="grid gap-6">
                    {sections.map((section) => (
                        <SectionCard
                            key={section.key}
                            title={t(`workflow.inbox.${section.key}`)}
                            action={<span className="text-sm text-muted-foreground tabular-nums">{section.rows.length}</span>}
                        >
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t('workflow.inbox.item')}</TableHead>
                                        <TableHead>{t('workflow.inbox.type')}</TableHead>
                                        <TableHead>{t('workflow.inbox.unit')}</TableHead>
                                        <TableHead>{t('workflow.inbox.since')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {section.rows.map((row) => (
                                        <TableRow key={row.key}>
                                            <TableCell className="min-w-64 whitespace-normal">
                                                <Link href={row.href} className="font-medium hover:underline">
                                                    {row.title}
                                                </Link>
                                            </TableCell>
                                            <TableCell>{row.type}</TableCell>
                                            <TableCell className="whitespace-normal">{row.unit}</TableCell>
                                            <TableCell className="tabular-nums">{row.since}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </SectionCard>
                    ))}
                </div>
            )}
        </AppLayout>
    );
}
