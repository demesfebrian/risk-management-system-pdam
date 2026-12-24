import { Link, router, usePage, usePoll } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from 'cn';
import type { BellNotification, SharedProps } from '@/types';

const relativeTime = new Intl.RelativeTimeFormat('id', { numeric: 'auto' });

const UNITS: [Intl.RelativeTimeFormatUnit, number][] = [
    ['year', 31_536_000],
    ['month', 2_592_000],
    ['week', 604_800],
    ['day', 86_400],
    ['hour', 3_600],
    ['minute', 60],
];

function timeAgo(iso: string | null): string {
    if (!iso) {
        return '';
    }

    const seconds = Math.round((new Date(iso).getTime() - Date.now()) / 1000);
    const [unit, size] = UNITS.find(([, size]) => Math.abs(seconds) >= size) ?? ['second', 1];

    return relativeTime.format(Math.trunc(seconds / size), unit);
}

// FR-NT-01: jumlah belum dibaca diperbarui berkala tanpa memuat ulang halaman.
export function NotificationBell() {
    const { notifications, accountUrls: urls } = usePage<SharedProps>().props;
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);
    // Status baca sementara sebelum server menjawab; dibuang begitu data server tiba.
    const [localRead, setLocalRead] = useState<string[]>([]);
    const [allRead, setAllRead] = useState(false);
    usePoll(60_000, { only: ['notifications'] });

    useEffect(() => {
        setLocalRead([]);
        setAllRead(false);
    }, [notifications]);

    const isUnread = (item: BellNotification) => !allRead && item.readAt === null && !localRead.includes(item.id);
    const unread = allRead ? 0 : Math.max(0, notifications.unread - notifications.recent.filter((item) => item.readAt === null && localRead.includes(item.id)).length);
    const label = unread > 0 ? `${t('app.notifications.title')}, ${unread} ${t('app.notifications.unread').toLowerCase()}` : t('app.notifications.title');

    const requestOptions = (revert: () => void) => ({
        preserveScroll: true,
        preserveState: true,
        only: ['notifications'],
        onError: () => {
            revert();
            toast.error(t('app.notifications.save_failed'));
        },
        onHttpException: () => {
            revert();
            toast.error(t('app.notifications.save_failed'));
            return false;
        },
        onNetworkError: () => {
            revert();
            toast.error(t('app.notifications.save_failed'));
            return false;
        },
    });

    // Tujuan bisa halaman yang belum dimigrasi ke Inertia (ADR 0002), jadi dibuka dengan muat ulang penuh.
    const openItem = (item: BellNotification) => {
        setOpen(false);

        if (!isUnread(item)) {
            window.location.assign(item.href);
            return;
        }

        setLocalRead((ids) => [...ids, item.id]);
        router.post(
            item.readUrl,
            {},
            {
                ...requestOptions(() => setLocalRead((ids) => ids.filter((id) => id !== item.id))),
                onFinish: () => window.location.assign(item.href),
            },
        );
    };

    const markAll = () => {
        setAllRead(true);
        router.post(notifications.readAllUrl, {}, requestOptions(() => setAllRead(false)));
    };

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <Button variant="outline" size="icon" className="relative" aria-label={label}>
                    <Bell />
                    {unread > 0 && (
                        <span className="absolute -top-1.5 -right-1.5 min-w-[1.125rem] rounded-full border-2 border-background bg-destructive px-1 text-center text-[0.6875rem] leading-[0.9rem] font-semibold text-white tabular-nums" aria-hidden="true">
                            {unread > 9 ? '9+' : unread}
                        </span>
                    )}
                </Button>
            </PopoverTrigger>
            <PopoverContent align="end" className="w-80 max-w-[calc(100vw-1rem)] p-0">
                <div className="flex items-center justify-between gap-2 border-b px-4 py-3">
                    <h2 className="text-sm font-semibold">{t('app.notifications.title')}</h2>
                    {unread > 0 && (
                        <button type="button" onClick={markAll} className="rounded-sm text-xs text-primary underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-hidden">
                            {t('app.notifications.mark_all')}
                        </button>
                    )}
                </div>

                {notifications.recent.length === 0 ? (
                    <div className="px-4 py-8 text-center">
                        <p className="text-sm font-medium">{t('app.notifications.empty')}</p>
                        <p className="mt-1 text-xs text-muted-foreground">{t('app.notifications.empty_hint')}</p>
                    </div>
                ) : (
                    <ul className="max-h-[min(24rem,60vh)] divide-y overflow-y-auto">
                        {notifications.recent.map((item) => {
                            const itemUnread = isUnread(item);

                            return (
                                <li key={item.id}>
                                    <button
                                        type="button"
                                        onClick={() => openItem(item)}
                                        className={cn(
                                            'flex w-full items-start gap-3 px-4 py-3 text-left hover:bg-accent focus-visible:bg-accent focus-visible:outline-hidden',
                                            !itemUnread && 'text-muted-foreground',
                                        )}
                                    >
                                        <span className="mt-1.5 flex size-2 shrink-0" aria-hidden="true">
                                            {itemUnread && <span className="size-2 rounded-full bg-blue-600" />}
                                        </span>
                                        <span className="min-w-0 flex-1">
                                            <span className={cn('line-clamp-2 text-sm', itemUnread && 'font-medium text-foreground')}>
                                                {itemUnread && <span className="sr-only">{t('app.notifications.unread')}: </span>}
                                                {item.title}
                                            </span>
                                            <span className="mt-0.5 block text-xs text-muted-foreground">{timeAgo(item.createdAt)}</span>
                                        </span>
                                    </button>
                                </li>
                            );
                        })}
                    </ul>
                )}

                <div className="border-t px-4 py-2 text-center">
                    <Link href={urls.notifications} onClick={() => setOpen(false)} className="rounded-sm text-xs text-primary underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-hidden">
                        {t('app.notifications.view_all')}
                    </Link>
                </div>
            </PopoverContent>
        </Popover>
    );
}
