import { cn } from 'cn';
import type { Score } from '@/types';

export type { Score };

// Warna berasal dari level matriks risiko yang dikonfigurasi Risk Admin.
export function ScoreBadge({ score, className }: { score: Score; className?: string }) {
    return (
        <span
            className={cn('inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold whitespace-nowrap tabular-nums', className)}
            style={{ backgroundColor: score.color, color: score.textColor }}
        >
            {score.score} · {score.level}
        </span>
    );
}