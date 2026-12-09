import { CartesianGrid, Line, LineChart, ReferenceLine, XAxis, YAxis } from 'recharts';
import { ChartContainer, ChartTooltip, type ChartConfig } from '@/components/ui/chart';

type Point = { period: string; value: number; display: string; status: string };

type Props = {
    points: Point[];
    yellow: number | null;
    red: number | null;
    unit: string;
    labels: { value: string; yellow: string; red: string; aria: string };
};

const number = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 4 });

// FR-KRI-05: satu seri nilai bertinta teks; ambang memakai warna status dengan garis putus-putus dan
// label teks di legenda serta tooltip, sehingga identitas tidak hanya dibawa oleh warna.
export function KriTrendChart({ points, yellow, red, unit, labels }: Props) {
    const config = { value: { label: labels.value, color: 'var(--foreground)' } } satisfies ChartConfig;
    const hasThresholds = yellow !== null && red !== null;
    // Rentang sumbu mencakup garis ambang agar keduanya selalu terlihat meski semua nilai jauh di bawahnya.
    const domainValues = [...points.map((point) => point.value), ...(hasThresholds ? [yellow, red] : [])];
    const min = Math.min(...domainValues);
    const max = Math.max(...domainValues);
    const padding = (max - min || Math.abs(max) || 1) * 0.1;

    return (
        <div className="grid gap-2">
            <ul className="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground" aria-hidden="true">
                <li className="flex items-center gap-2">
                    <span className="h-0.5 w-4 bg-foreground" />
                    {labels.value}
                </li>
                {hasThresholds && (
                    <>
                        <li className="flex items-center gap-2">
                            <span className="w-4 border-t-2 border-dashed border-warning" />
                            {labels.yellow}
                        </li>
                        <li className="flex items-center gap-2">
                            <span className="w-4 border-t-2 border-dashed border-destructive" />
                            {labels.red}
                        </li>
                    </>
                )}
            </ul>
            <ChartContainer config={config} className="h-[260px] w-full" role="img" aria-label={labels.aria}>
                <LineChart data={points} margin={{ top: 8, right: 16, left: 0, bottom: 0 }} accessibilityLayer>
                    <CartesianGrid vertical={false} />
                    <XAxis dataKey="period" tickLine={false} axisLine={false} tickMargin={8} minTickGap={16} />
                    <YAxis tickLine={false} axisLine={false} width={64} domain={[min - padding, max + padding]} tickFormatter={(value: number) => number.format(value)} />
                    {hasThresholds && (
                        <>
                            <ReferenceLine y={yellow} stroke="var(--warning)" strokeWidth={2} strokeDasharray="6 4" ifOverflow="extendDomain" />
                            <ReferenceLine y={red} stroke="var(--destructive)" strokeWidth={2} strokeDasharray="6 4" ifOverflow="extendDomain" />
                        </>
                    )}
                    <ChartTooltip
                        cursor={{ stroke: 'var(--border)' }}
                        content={({ active, payload }) => {
                            const point = active ? (payload?.[0]?.payload as Point | undefined) : undefined;
                            if (!point) {
                                return null;
                            }

                            return (
                                <div className="grid gap-1 rounded-lg border bg-background px-3 py-2 text-xs shadow-md">
                                    <div className="font-medium">{point.period}</div>
                                    <div className="tabular-nums">
                                        {labels.value}: {point.display} {unit}
                                    </div>
                                    <div className="text-muted-foreground">{point.status}</div>
                                    {hasThresholds && (
                                        <div className="text-muted-foreground tabular-nums">
                                            {labels.yellow}: {number.format(yellow)} · {labels.red}: {number.format(red)}
                                        </div>
                                    )}
                                </div>
                            );
                        }}
                    />
                    <Line
                        dataKey="value"
                        type="linear"
                        stroke="var(--color-value)"
                        strokeWidth={2}
                        dot={{ r: 4, fill: 'var(--color-value)', stroke: 'var(--background)', strokeWidth: 2 }}
                        activeDot={{ r: 6, stroke: 'var(--background)', strokeWidth: 2 }}
                        isAnimationActive={false}
                    />
                </LineChart>
            </ChartContainer>
        </div>
    );
}
