import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';

export type PaginationMeta = { from: number | null; to: number | null; total: number; prev: string | null; next: string | null };
export function Pagination({ meta }: { meta: PaginationMeta }) {
    const { t } = useTranslation();

    return (
        <nav aria-label={t('app.pagination.label')} className="flex items-center justify-between gap-2 border-t px-4 py-3 text-sm">
            <span className="text-muted-foreground min-w-0 tabular-nums">{t('app.pagination.summary', { from: meta.from ?? 0, to: meta.to ?? 0, total: meta.total })}</span>
            <div className="flex shrink-0 gap-2 whitespace-nowrap">
                <Button variant="outline" size="sm" asChild={meta.prev !== null} disabled={meta.prev === null}>
                    {meta.prev !== null ? (
                        <Link href={meta.prev} preserveScroll>
                            <ChevronLeft aria-hidden="true" />
                            {t('app.pagination.previous')}
                        </Link>
                    ) : (
                        <>
                            <ChevronLeft aria-hidden="true" />
                            {t('app.pagination.previous')}
                        </>
                    )}
                </Button>
                <Button variant="outline" size="sm" asChild={meta.next !== null} disabled={meta.next === null}>
                    {meta.next !== null ? (
                        <Link href={meta.next} preserveScroll>
                            {t('app.pagination.next')}
                            <ChevronRight aria-hidden="true" />
                        </Link>
                    ) : (
                        <>
                            {t('app.pagination.next')}
                            <ChevronRight aria-hidden="true" />
                        </>
                    )}
                </Button>
            </div>
        </nav>
    );
}
