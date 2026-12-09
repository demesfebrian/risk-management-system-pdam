import type { ReactNode } from 'react';
import { cn } from 'cn';
import type { StatusValue } from '@/types';

export type Tone = 'success' | 'warning' | 'danger' | 'info' | 'neutral' | 'dark';

const tones: Record<Tone, string> = {
    success: 'border-success/20 bg-success/10 text-success',
    warning: 'border-warning/20 bg-warning/10 text-warning',
    danger: 'border-destructive/20 bg-destructive/10 text-destructive',
    info: 'border-info/20 bg-info/10 text-info',
    neutral: 'border-border bg-muted text-muted-foreground',
    dark: 'border-foreground/20 bg-foreground/10 text-foreground',
};

function toTone(tone: string): Tone {
    return tone in tones ? (tone as Tone) : 'neutral';
}

// Status selalu disertai titik dan teks, tidak hanya warna.
export function statusBadgeClass(tone: Tone | string, className?: string) {
    return cn(
        'inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-xs font-medium whitespace-nowrap before:size-1.5 before:rounded-full before:bg-current',
        tones[toTone(tone)],
        className,
    );
}

export function StatusBadge({ tone, children, className }: { tone: Tone | string; children: ReactNode; className?: string }) {
    return <span className={statusBadgeClass(tone, className)}>{children}</span>;
}

export function Status({ status, className }: { status: StatusValue; className?: string }) {
    return (
        <StatusBadge tone={status.tone} className={className}>
            {status.label}
        </StatusBadge>
    );
}