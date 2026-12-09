import { router } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useRef, useState, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Empty, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useTranslation } from '@/hooks/use-translation';
import type { Option } from '@/types';

const ALL = 'all';

// Filter daftar disimpan di URL agar bisa dibagikan; pencarian dikirim setelah pengguna berhenti mengetik.
export function useListFilters<F extends { search: string }>(filters: F, url: string) {
    const [search, setSearch] = useState(filters.search);
    // Lewati pencarian tertunda saat reset, agar filter lama tidak terkirim ulang.
    const skipSearch = useRef(true);

    const apply = (next: Partial<F>) => {
        const query = Object.fromEntries(Object.entries({ ...filters, ...next }).filter(([, value]) => value !== ''));
        router.get(url, query, { preserveState: true, preserveScroll: true, replace: true });
    };

    useEffect(() => {
        if (skipSearch.current) {
            skipSearch.current = false;
            return;
        }
        const timer = window.setTimeout(() => apply({ search } as Partial<F>), 400);
        return () => window.clearTimeout(timer);
    }, [search]);

    const reset = (keep: Partial<F> = {}) => {
        skipSearch.current = search !== '';
        setSearch('');
        router.get(url, Object.fromEntries(Object.entries(keep).filter(([, value]) => value !== '')), { preserveState: true, replace: true });
    };

    return { search, setSearch, apply, reset };
}

export function FilterBar({ searchId, searchLabel, search, onSearch, onReset, children }: { searchId: string; searchLabel: string; search: string; onSearch: (value: string) => void; onReset: () => void; children?: ReactNode }) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-wrap items-center gap-2 border-b p-4">
            <label htmlFor={searchId} className="sr-only">
                {searchLabel}
            </label>
            <Input id={searchId} type="search" className="w-full sm:w-64" placeholder={searchLabel} value={search} onChange={(event) => onSearch(event.target.value)} />
            {children}
            <Button variant="ghost" onClick={() => onReset()}>
                {t('app.actions.reset')}
            </Button>
        </div>
    );
}

export function FilterSelect({ id, label, allLabel, value, options, onChange }: { id: string; label: string; allLabel: string; value: string; options: Option[]; onChange: (value: string) => void }) {
    return (
        <div>
            <label htmlFor={id} className="sr-only">
                {label}
            </label>
            <Select value={value === '' ? ALL : value} onValueChange={(next) => onChange(next === ALL ? '' : next)}>
                <SelectTrigger id={id} className="min-w-44">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value={ALL}>{allLabel}</SelectItem>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {'— '.repeat(option.depth ?? 0)}
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

export function EmptyState({ icon: Icon, title }: { icon: LucideIcon; title: string }) {
    return (
        <Empty className="border-0 py-12">
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <Icon aria-hidden="true" />
                </EmptyMedia>
                <EmptyTitle className="text-sm">{title}</EmptyTitle>
            </EmptyHeader>
        </Empty>
    );
}
