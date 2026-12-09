import { cn } from 'cn';
import type { MatrixData } from '@/types';

export type { MatrixData, MatrixScale } from '@/types';

type Props = {
    id: string;
    matrix: MatrixData;
    counts: Record<string, number>;
    caption: string;
    likelihoodLabel: string;
    impactLabel: string;
    cellLabel: (score: number, level: string, count: number) => string;
};

// FR-RP-01: sel berwarna level matriks, angka = jumlah risiko; sel kosong diredupkan agar konsentrasi risiko menonjol.
export function HeatMap({ id, matrix, counts, caption, likelihoodLabel, impactLabel, cellLabel }: Props) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full border-separate border-spacing-[3px] text-center text-sm" aria-describedby={`${id}-caption`}>
                <caption id={`${id}-caption`} className="caption-bottom pt-2 text-left text-xs text-muted-foreground">
                    {caption}
                </caption>
                <thead>
                    <tr>
                        <th scope="col" className="px-1 text-left text-xs font-normal text-muted-foreground">
                            {likelihoodLabel} \ {impactLabel}
                        </th>
                        {matrix.impacts.map((impact) => (
                            <th key={impact.value} scope="col" title={impact.label} className="text-xs font-medium">
                                {impact.value}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {matrix.likelihoods.map((likelihood) => (
                        <tr key={likelihood.value}>
                            <th scope="row" title={likelihood.label} className="px-1 text-left text-xs font-medium whitespace-nowrap">
                                {likelihood.value}
                            </th>
                            {matrix.impacts.map((impact) => {
                                const key = `${likelihood.value}:${impact.value}`;
                                const cell = matrix.cells[key];
                                const count = counts[key] ?? 0;
                                const label = cellLabel(cell.score, cell.level, count);

                                return (
                                    <td
                                        key={key}
                                        title={label}
                                        className={cn('h-11 min-w-11 rounded-md font-semibold tabular-nums', count === 0 && 'opacity-35')}
                                        style={{ backgroundColor: cell.color, color: cell.textColor }}
                                    >
                                        {count > 0 && <span aria-hidden="true">{count}</span>}
                                        <span className="sr-only">{label}</span>
                                    </td>
                                );
                            })}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}