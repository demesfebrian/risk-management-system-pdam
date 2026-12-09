import { Head, usePage } from '@inertiajs/react';
import { useEffect, type ReactNode } from 'react';
import { AppSidebar } from '@/components/app-sidebar';
import { NotificationBell } from '@/components/notification-bell';
import { UserMenu } from '@/components/user-menu';
import { toast } from 'sonner';
import { Toaster } from '@/components/ui/sonner';
import { Separator } from '@/components/ui/separator';
import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/components/ui/sidebar';
import { useTranslation } from '@/hooks/use-translation';
import type { SharedProps } from '@/types';

type Props = { title: string; children: ReactNode };

export default function AppLayout({ title, children }: Props) {
    const { flash } = usePage<SharedProps>().props;
    const { t } = useTranslation();

    // Objek flash baru di setiap respons, sehingga pesan yang sama berurutan tetap memunculkan toast.
    useEffect(() => {
        if (flash.status) {
            toast.success(flash.status);
        }
        if (flash.error) {
            toast.error(flash.error, { duration: 10000 });
        }
    }, [flash]);

    return (
        <SidebarProvider>
            <Head title={title} />
            <a href="#main-content" className="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-primary focus:px-3 focus:py-2 focus:text-primary-foreground">
                {t('app.skip_to_content')}
            </a>
            <AppSidebar />
            <SidebarInset className="min-w-0">
                <header className="sticky top-0 z-10 flex h-14 shrink-0 items-center gap-2 border-b bg-background/90 px-4 backdrop-blur">
                    <SidebarTrigger className="-ml-1" aria-label={t('app.toggle_sidebar')} />
                    <Separator orientation="vertical" className="mr-2 data-[orientation=vertical]:h-4" />
                    <span className="truncate text-sm font-medium">{title}</span>
                    <div className="ml-auto flex items-center gap-2">
                        <NotificationBell />
                        <UserMenu />
                    </div>
                </header>
                <main id="main-content" tabIndex={-1} className="mx-auto w-full max-w-[1480px] flex-1 p-4 outline-none md:p-6">
                    {children}
                </main>
            </SidebarInset>
            <Toaster position="bottom-right" closeButton />
        </SidebarProvider>
    );
}