import { Head, usePage } from '@inertiajs/react';
import { Droplets } from 'lucide-react';
import type { ReactNode } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import type { SharedProps } from '@/types';

type Props = { title: string; children: ReactNode };

export default function AuthLayout({ title, children }: Props) {
    const { organization } = usePage<SharedProps>().props;
    const { t } = useTranslation();

    return (
        <div className="grid min-h-svh lg:grid-cols-2">
            <Head title={title} />
            <aside className="hidden flex-col justify-between bg-primary p-10 text-primary-foreground lg:flex">
                <div className="flex items-center gap-3">
                    {organization.logoUrl ? (
                        <img src={organization.logoUrl} alt="" className="size-10 rounded-lg bg-white object-contain p-0.5" />
                    ) : (
                        <span className="flex size-10 items-center justify-center rounded-lg border border-primary-foreground/20" aria-hidden="true">
                            <Droplets className="size-5" />
                        </span>
                    )}
                    <span className="leading-tight">
                        <span className="block font-semibold">{organization.shortName}</span>
                        <span className="block text-sm text-primary-foreground/60">{organization.name}</span>
                    </span>
                </div>
                <p className="max-w-md text-2xl leading-snug font-semibold tracking-tight">{t('app.auth.tagline')}</p>
                <p className="text-sm text-primary-foreground/60">{t('app.auth.framework')}</p>
            </aside>
            <main className="flex items-center justify-center p-6 md:p-10">
                <div className="w-full max-w-sm">{children}</div>
            </main>
        </div>
    );
}