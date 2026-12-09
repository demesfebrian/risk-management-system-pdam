import type { ReactNode } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Props = {
    title: ReactNode;
    action?: ReactNode;
    empty?: string | false;
    children?: ReactNode;
    className?: string;
};

// Kartu berjudul untuk tabel atau isi detail; menampilkan teks kosong bila empty diisi.
export function SectionCard({ title, action, empty, children, className }: Props) {
    return (
        <Card className={className ?? 'gap-0 py-0'}>
            <CardHeader className="flex min-h-14 flex-wrap items-center gap-2 border-b py-3">
                <CardTitle className="text-base">{title}</CardTitle>
                {action && <div className="ml-auto">{action}</div>}
            </CardHeader>
            {empty ? (
                <CardContent className="py-4">
                    <p className="text-sm text-muted-foreground">{empty}</p>
                </CardContent>
            ) : (
                children
            )}
        </Card>
    );
}

export function DetailList({ items }: { items: Array<{ label: string; value: ReactNode }> }) {
    return (
        <dl className="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[minmax(8rem,auto)_1fr]">
            {items.map((item) => (
                <div key={item.label} className="contents">
                    <dt className="text-muted-foreground">{item.label}</dt>
                    <dd className="whitespace-pre-line">{item.value}</dd>
                </div>
            ))}
        </dl>
    );
}
