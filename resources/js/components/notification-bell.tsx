import { Link, usePage, usePoll } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { SharedProps } from '@/types';

// FR-NT-01: jumlah belum dibaca diperbarui berkala tanpa memuat ulang halaman.
export function NotificationBell() {
    const { notifications, accountUrls: urls } = usePage<SharedProps>().props;
    const unread = notifications.unread;
    usePoll(60_000, { only: ['notifications'] });

    return (
        <Button variant="outline" size="icon" className="relative" asChild>
            <Link href={urls.notifications} aria-label={notifications.label}>
                <Bell />
                {unread > 0 && (
                    <span className="absolute -top-1.5 -right-1.5 min-w-[1.125rem] rounded-full border-2 border-background bg-destructive px-1 text-center text-[0.6875rem] leading-[0.9rem] font-semibold text-white tabular-nums" aria-hidden="true">
                        {unread > 99 ? '99+' : unread}
                    </span>
                )}
            </Link>
        </Button>
    );
}