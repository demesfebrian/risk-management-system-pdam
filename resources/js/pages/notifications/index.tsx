import { router } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import { EmptyState } from '@/components/list-filters';
import { PageHeader } from '@/components/page-header';
import { Pagination, type PaginationMeta } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import { cn } from 'cn';

type NotificationRow = { id: string; title: string; body: string; at: string | null; unread: boolean; urls: { open: string; read: string } };

type Props = {
    filter: 'all' | 'unread';
    unread: number;
    notifications: { data: NotificationRow[]; meta: PaginationMeta };
    urls: { index: string; readAll: string };
};

// FR-NT-01: membuka notifikasi sekaligus menandainya dibaca.
export default function NotificationIndex({ filter, unread, notifications, urls }: Props) {
    const { t } = useTranslation();
    const post = (url: string) => router.post(url, {}, { preserveScroll: true });

    return (
        <AppLayout title={t('notifications.title')}>
            <PageHeader
                title={t('notifications.title')}
                description={t('notifications.subtitle')}
                actions={
                    unread > 0 && (
                        <Button variant="outline" onClick={() => post(urls.readAll)}>
                            <CheckCheck aria-hidden="true" />
                            {t('notifications.actions.mark_all')}
                        </Button>
                    )
                }
            />

            <Card className="gap-0 py-0">
                <div className="flex items-center gap-2 border-b p-4">
                    <Label htmlFor="notification-filter" className="sr-only">
                        {t('notifications.filters.label')}
                    </Label>
                    <Select value={filter} onValueChange={(value) => router.get(urls.index, value === 'unread' ? { filter: value } : {}, { preserveState: true, preserveScroll: true })}>
                        <SelectTrigger id="notification-filter" className="w-full sm:w-64">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{t('notifications.filters.all')}</SelectItem>
                            <SelectItem value="unread">{t('notifications.filters.unread', { count: unread })}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                {notifications.data.length === 0 ? (
                    <EmptyState icon={Bell} title={t('notifications.empty')} />
                ) : (
                    <ul className="divide-y">
                        {notifications.data.map((notification) => (
                            <li key={notification.id} className={cn('flex items-start gap-3 px-4 py-3', notification.unread && 'bg-primary/5')}>
                                {notification.unread && <span className="mt-2 size-2 shrink-0 rounded-full bg-primary" aria-hidden="true" />}
                                <div className={cn('grid min-w-0 flex-1 gap-1 text-sm', !notification.unread && 'pl-5')}>
                                    <button type="button" className="text-left font-medium hover:underline" onClick={() => post(notification.urls.open)}>
                                        {notification.title}
                                        {notification.unread && <span className="sr-only"> {t('notifications.unread_marker')}</span>}
                                    </button>
                                    <p>{notification.body}</p>
                                    <p className="text-muted-foreground tabular-nums">{notification.at}</p>
                                </div>
                                {notification.unread && (
                                    <Button variant="ghost" size="sm" onClick={() => post(notification.urls.read)}>
                                        {t('notifications.actions.mark_read')}
                                    </Button>
                                )}
                            </li>
                        ))}
                    </ul>
                )}

                {(notifications.meta.prev || notifications.meta.next) && <Pagination meta={notifications.meta} />}
            </Card>
        </AppLayout>
    );
}
