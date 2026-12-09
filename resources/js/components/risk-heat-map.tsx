import { useTranslation } from '@/hooks/use-translation';
import type { MatrixData } from '@/types';

type Marker = { likelihood: number; impact: number; label: string };

// Kemungkinan di sumbu vertikal (tinggi di atas), dampak di sumbu horizontal; penanda I/R/T menunjukkan posisi skor.
export function RiskHeatMap({ matrix, markers }: { matrix: MatrixData; markers: Marker[] }) {
    const { t } = useTranslation();

    return (
        <div className="overflow-x-auto">
            <table className="w-full border-separate border-spacing-[3px] text-center text-sm">
                <caption className="caption-bottom pt-2 text-left text-xs text-muted-foreground">{t('master-data.matrix.heat_map_caption')}</caption>
                <thead>
                    <tr>
                        <th scope="col" className="px-1 text-left text-xs font-normal text-muted-foreground">
                            {t('master-data.matrix.axis.likelihood')} \ {t('master-data.matrix.axis.impact')}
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
                                {likelihood.value} <span className="hidden text-muted-foreground sm:inline">{likelihood.label}</span>
                            </th>
                            {matrix.impacts.map((impact) => {
                                const key = `${likelihood.value}:${impact.value}`;
                                const cell = matrix.cells[key];
                                const labels = markers.filter((marker) => marker.likelihood === likelihood.value && marker.impact === impact.value).map((marker) => marker.label);

                                return (
                                    <td
                                        key={key}
                                        title={t('master-data.matrix.cell_title', { score: cell.score, level: cell.level })}
                                        className="h-11 min-w-11 rounded-md font-semibold tabular-nums"
                                        style={{ backgroundColor: cell.color, color: cell.textColor }}
                                    >
                                        {labels.length > 0 ? (
                                            <>
                                                <span className="rounded bg-background/90 px-1 text-xs text-foreground ring-2 ring-foreground">{labels.join(' ')}</span>
                                                <span className="sr-only"> {cell.score}</span>
                                            </>
                                        ) : (
                                            cell.score
                                        )}
                                        <span className="sr-only"> ({cell.level})</span>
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
