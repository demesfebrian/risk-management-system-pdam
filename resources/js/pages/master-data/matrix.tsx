import { Link, router, useForm } from '@inertiajs/react';
import { Database, Plus } from 'lucide-react';
import { Fragment, type FormEvent, useState } from 'react';
import { ConfirmButton } from '@/components/confirm-button';
import { Field } from '@/components/form-field';
import { EmptyState } from '@/components/list-filters';
import { FormDialog, MasterDataLayout } from '@/components/master-data';
import { RiskHeatMap } from '@/components/risk-heat-map';
import { SectionCard } from '@/components/section-card';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import type { MatrixData } from '@/types';
import { cn } from 'cn';

type Level = { name: string; minScore: number; maxScore: number; color: string };
type Scale = { value: number; label: string; description: string | null; financialCriteria?: string | null };

type MatrixItem = {
    id: number;
    name: string;
    size: string;
    isActive: boolean;
    can: { activate: boolean; delete: boolean };
    urls: { show: string; activate: string; destroy: string };
};

type MatrixDetail = {
    id: number;
    name: string;
    isActive: boolean;
    maxScore: number;
    heatMap: MatrixData;
    cells: number[][];
    categoryCriteria: { code: string; impacts: string[] }[];
    levels: Level[];
    likelihood: Scale[];
    impact: Scale[];
    can: { update: boolean; activate: boolean };
    urls: { update: string; activate: string };
};

type Props = {
    matrices: MatrixItem[];
    matrix: MatrixDetail | null;
    axisLabels: { likelihood: string; impact: string };
    limits: { minSize: number; maxSize: number; maxLevels: number };
    can: { create: boolean };
    urls: { store: string };
};

// FR-MD-03, BR-01: matriks risiko; besaran dari nilai sel, level dari rentang besaran matriks aktif.
export default function Matrix({ matrices, matrix, axisLabels, limits, can, urls }: Props) {
    const { t } = useTranslation();
    const [creating, setCreating] = useState(false);
    const [editing, setEditing] = useState(false);
    const activate = (url: string) => router.post(url, {}, { preserveScroll: true });

    return (
        <MasterDataLayout
            title={t('master-data.matrix.title')}
            description={t('master-data.matrix.subtitle')}
            actions={
                can.create && (
                    <Button variant="outline" onClick={() => setCreating(true)}>
                        <Plus aria-hidden="true" />
                        {t('master-data.matrix.actions.create')}
                    </Button>
                )
            }
        >
            {matrix === null ? (
                <Card className="py-0">
                    <EmptyState icon={Database} title={t('master-data.matrix.empty')} />
                </Card>
            ) : (
                <div className="grid gap-4">
                    {matrices.length > 1 && (
                        <Card className="gap-0 py-0">
                            <ul className="divide-y">
                                {matrices.map((item) => (
                                    <li key={item.id} className="flex flex-wrap items-center gap-2 px-4 py-3">
                                        <Link
                                            href={item.urls.show}
                                            preserveScroll
                                            onClick={() => setEditing(false)}
                                            aria-current={item.id === matrix.id ? 'true' : undefined}
                                            className={cn('text-sm underline-offset-4 hover:underline', item.id === matrix.id ? 'font-semibold' : 'text-primary')}
                                        >
                                            {item.name}
                                        </Link>
                                        <span className="text-sm text-muted-foreground tabular-nums">{item.size}</span>
                                        {item.isActive && <StatusBadge tone="success">{t('master-data.matrix.active')}</StatusBadge>}
                                        <span className="ml-auto flex gap-1">
                                            {item.can.activate && (
                                                <ConfirmButton variant="outline" size="sm" description={t('master-data.matrix.confirm_activate', { name: item.name })} onConfirm={() => activate(item.urls.activate)}>
                                                    {t('master-data.matrix.actions.activate')}
                                                    <span className="sr-only">: {item.name}</span>
                                                </ConfirmButton>
                                            )}
                                            {item.can.delete && (
                                                <ConfirmButton
                                                    destructive
                                                    size="sm"
                                                    className="text-destructive"
                                                    description={t('master-data.matrix.confirm_delete', { name: item.name })}
                                                    confirmLabel={t('app.actions.delete')}
                                                    onConfirm={() => router.delete(item.urls.destroy, { preserveScroll: true })}
                                                >
                                                    {t('app.actions.delete')}
                                                    <span className="sr-only">: {item.name}</span>
                                                </ConfirmButton>
                                            )}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    )}

                    <div className="grid gap-4 xl:grid-cols-[5fr_7fr]">
                        <SectionCard
                            title={matrix.name}
                            action={
                                matrix.isActive ? (
                                    <StatusBadge tone="success">{t('master-data.matrix.active')}</StatusBadge>
                                ) : (
                                    matrix.can.activate && (
                                        <ConfirmButton variant="outline" size="sm" description={t('master-data.matrix.confirm_activate', { name: matrix.name })} onConfirm={() => activate(matrix.urls.activate)}>
                                            {t('master-data.matrix.actions.activate')}
                                        </ConfirmButton>
                                    )
                                )
                            }
                        >
                            <CardContent className="py-4">
                                <RiskHeatMap matrix={matrix.heatMap} markers={[]} />
                            </CardContent>
                        </SectionCard>

                        {editing ? (
                            <MatrixForm key={matrix.id} matrix={matrix} axisLabels={axisLabels} maxLevels={limits.maxLevels} onClose={() => setEditing(false)} />
                        ) : (
                            <SectionCard
                                title={t('master-data.matrix.levels_title')}
                                action={
                                    matrix.can.update && (
                                        <Button size="sm" onClick={() => setEditing(true)}>
                                            {t('master-data.matrix.actions.edit')}
                                        </Button>
                                    )
                                }
                            >
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>{t('master-data.matrix.fields.level_name')}</TableHead>
                                            <TableHead>{t('master-data.matrix.fields.score_range')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {matrix.levels.map((level) => (
                                            <TableRow key={level.name}>
                                                <TableCell>
                                                    <span className="mr-2 inline-block size-3.5 rounded-sm align-middle" style={{ backgroundColor: level.color }} aria-hidden="true" />
                                                    <span className="font-medium">{level.name}</span>
                                                </TableCell>
                                                <TableCell className="tabular-nums">
                                                    {level.minScore}–{level.maxScore}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </SectionCard>
                        )}
                    </div>

                    {!editing && (
                        <>
                            <ScaleTable title={t('master-data.matrix.scale_title', { axis: axisLabels.likelihood })} scales={matrix.likelihood} />
                            <ScaleTable title={t('master-data.matrix.scale_title', { axis: axisLabels.impact })} scales={matrix.impact} financial />
                            {matrix.categoryCriteria.length > 0 && <CategoryCriteriaTable rows={matrix.categoryCriteria} impacts={matrix.impact} />}
                        </>
                    )}
                </div>
            )}

            {creating && <CreateDialog storeUrl={urls.store} limits={limits} onClose={() => setCreating(false)} />}
        </MasterDataLayout>
    );
}

function ScaleTable({ title, scales, financial = false }: { title: string; scales: Scale[]; financial?: boolean }) {
    const { t } = useTranslation();

    return (
        <SectionCard title={title}>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead className="w-16 text-center">{t('master-data.matrix.fields.value')}</TableHead>
                        <TableHead>{t('master-data.matrix.fields.label')}</TableHead>
                        <TableHead>{financial ? t('master-data.matrix.fields.non_financial') : t('master-data.matrix.fields.likelihood_criteria')}</TableHead>
                        {financial && <TableHead>{t('master-data.matrix.fields.financial')}</TableHead>}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {scales.map((scale) => (
                        <TableRow key={scale.value}>
                            <TableCell className="text-center font-semibold tabular-nums">{scale.value}</TableCell>
                            <TableCell className="font-medium">{scale.label}</TableCell>
                            <TableCell className="text-sm whitespace-normal">{scale.description ?? '–'}</TableCell>
                            {financial && <TableCell className="text-sm whitespace-normal">{scale.financialCriteria ?? t('master-data.matrix.not_set')}</TableCell>}
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </SectionCard>
    );
}

function CategoryCriteriaTable({ rows, impacts }: { rows: { code: string; impacts: string[] }[]; impacts: Scale[] }) {
    const { t } = useTranslation();

    return (
        <SectionCard title={t('master-data.matrix.category_criteria_title')}>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead className="w-20">{t('master-data.categories.fields.code')}</TableHead>
                        {impacts.map((scale) => (
                            <TableHead key={scale.value}>
                                {scale.value} {scale.label}
                            </TableHead>
                        ))}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {rows.map((row) => (
                        <TableRow key={row.code}>
                            <TableCell className="font-medium">{row.code}</TableCell>
                            {row.impacts.map((text, index) => (
                                <TableCell key={index} className="text-sm whitespace-normal">
                                    {text}
                                </TableCell>
                            ))}
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </SectionCard>
    );
}

type LevelInput ={ name: string; min_score: string; max_score: string; color: string };
type ScaleInput = { label: string; description: string; financial_criteria?: string };

function MatrixForm({ matrix, axisLabels, maxLevels, onClose }: { matrix: MatrixDetail; axisLabels: Props['axisLabels']; maxLevels: number; onClose: () => void }) {
    const { t } = useTranslation();
    const form = useForm<{ name: string; cells: string[][]; levels: LevelInput[]; likelihood: ScaleInput[]; impact: ScaleInput[] }>({
        name: matrix.name,
        cells: matrix.cells.map((row) => row.map(String)),
        levels: matrix.levels.map((level) => ({ name: level.name, min_score: String(level.minScore), max_score: String(level.maxScore), color: level.color })),
        likelihood: matrix.likelihood.map((scale) => ({ label: scale.label, description: scale.description ?? '' })),
        impact: matrix.impact.map((scale) => ({ label: scale.label, description: scale.description ?? '', financial_criteria: scale.financialCriteria ?? '' })),
    });
    const errors = form.errors as Record<string, string | undefined>;

    const setLevel = (index: number, field: keyof LevelInput, value: string) =>
        form.setData(
            'levels',
            form.data.levels.map((level, i) => (i === index ? { ...level, [field]: value } : level)),
        );
    const setScale = (axis: 'likelihood' | 'impact', index: number, field: keyof ScaleInput, value: string) =>
        form.setData(
            axis,
            form.data[axis].map((row, i) => (i === index ? { ...row, [field]: value } : row)),
        );

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(matrix.urls.update, { preserveScroll: true, onSuccess: onClose });
    };

    const levelErrors = (index: number) => (['name', 'min_score', 'max_score', 'color'] as const).map((field) => errors[`levels.${index}.${field}`]).filter(Boolean);

    return (
        <form onSubmit={submit} noValidate className="xl:col-span-1">
            <SectionCard title={t('master-data.matrix.actions.edit')}>
                <CardContent className="grid gap-6 py-4">
                    <Field id="matrix-name" label={t('master-data.matrix.fields.name')} required error={form.errors.name}>
                        {(aria) => <Input {...aria} value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />}
                    </Field>

                    <fieldset className="grid gap-3">
                        <legend className="mb-1 font-medium">{t('master-data.matrix.cells_title')}</legend>
                        <p className="text-sm text-muted-foreground">{t('master-data.matrix.help.cells')}</p>
                        {(form.errors as Record<string, string | undefined>).cells && (
                            <p role="alert" className="rounded-md border border-destructive/30 bg-destructive/5 px-3 py-2 text-sm text-destructive">
                                {(form.errors as Record<string, string | undefined>).cells}
                            </p>
                        )}
                        <div className="grid gap-2" style={{ gridTemplateColumns: `minmax(7rem,auto) repeat(${matrix.impact.length}, minmax(3.5rem, 1fr))` }}>
                            <div />
                            {matrix.impact.map((scale) => (
                                <div key={scale.value} className="text-center text-xs font-medium">
                                    {scale.value} {scale.label}
                                </div>
                            ))}
                            {form.data.cells
                                .map((row, rowIndex) => ({ row, rowIndex }))
                                .reverse()
                                .map(({ row, rowIndex }) => (
                                    <Fragment key={rowIndex}>
                                        <div className="self-center text-xs font-medium">
                                            {rowIndex + 1} {matrix.likelihood[rowIndex]?.label}
                                        </div>
                                        {row.map((value, columnIndex) => (
                                            <Input
                                                key={columnIndex}
                                                type="number"
                                                min={1}
                                                inputMode="numeric"
                                                className="text-center tabular-nums"
                                                aria-label={t('master-data.matrix.cell_label', { likelihood: rowIndex + 1, impact: columnIndex + 1 })}
                                                aria-invalid={errors[`cells.${rowIndex}.${columnIndex}`] ? true : undefined}
                                                value={value}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'cells',
                                                        form.data.cells.map((cellRow, r) => (r === rowIndex ? cellRow.map((cell, c) => (c === columnIndex ? event.target.value : cell)) : cellRow)),
                                                    )
                                                }
                                            />
                                        ))}
                                    </Fragment>
                                ))}
                        </div>
                    </fieldset>

                    <fieldset className="grid gap-3">
                        <legend className="mb-1 font-medium">{t('master-data.matrix.levels_title')}</legend>
                        <p className="text-sm text-muted-foreground">{t('master-data.matrix.help.levels', { max: matrix.maxScore })}</p>
                        {form.errors.levels && (
                            <p role="alert" className="rounded-md border border-destructive/30 bg-destructive/5 px-3 py-2 text-sm text-destructive">
                                {form.errors.levels}
                            </p>
                        )}
                        {form.data.levels.map((level, index) => (
                            <div key={index} className="grid grid-cols-3 items-end gap-2 sm:grid-cols-[2fr_1fr_1fr_1fr_auto]">
                                <div className="col-span-3 grid gap-1 sm:col-span-1">
                                    <Label htmlFor={`level-name-${index}`} className="text-xs">
                                        {t('master-data.matrix.fields.level_name')}
                                    </Label>
                                    <Input id={`level-name-${index}`} value={level.name} aria-invalid={errors[`levels.${index}.name`] ? true : undefined} onChange={(event) => setLevel(index, 'name', event.target.value)} />
                                </div>
                                <div className="grid gap-1">
                                    <Label htmlFor={`level-min-${index}`} className="text-xs">
                                        {t('master-data.matrix.fields.min_score')}
                                    </Label>
                                    <Input id={`level-min-${index}`} type="number" min={1} inputMode="numeric" value={level.min_score} aria-invalid={errors[`levels.${index}.min_score`] ? true : undefined} onChange={(event) => setLevel(index, 'min_score', event.target.value)} />
                                </div>
                                <div className="grid gap-1">
                                    <Label htmlFor={`level-max-${index}`} className="text-xs">
                                        {t('master-data.matrix.fields.max_score')}
                                    </Label>
                                    <Input id={`level-max-${index}`} type="number" min={1} inputMode="numeric" value={level.max_score} aria-invalid={errors[`levels.${index}.max_score`] ? true : undefined} onChange={(event) => setLevel(index, 'max_score', event.target.value)} />
                                </div>
                                <div className="grid gap-1">
                                    <Label htmlFor={`level-color-${index}`} className="text-xs">
                                        {t('master-data.matrix.fields.color')}
                                    </Label>
                                    <Input id={`level-color-${index}`} type="color" className="p-1" value={level.color} aria-invalid={errors[`levels.${index}.color`] ? true : undefined} onChange={(event) => setLevel(index, 'color', event.target.value)} />
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    className="col-span-3 justify-self-end text-destructive sm:col-span-1"
                                    disabled={form.data.levels.length <= 1}
                                    onClick={() =>
                                        form.setData(
                                            'levels',
                                            form.data.levels.filter((_, i) => i !== index),
                                        )
                                    }
                                >
                                    {t('app.actions.delete')}
                                    <span className="sr-only">: {level.name}</span>
                                </Button>
                                {levelErrors(index).map((message) => (
                                    <p key={message} role="alert" className="col-span-full text-sm text-destructive">
                                        {message}
                                    </p>
                                ))}
                            </div>
                        ))}
                        {form.data.levels.length < maxLevels && (
                            <Button type="button" variant="outline" size="sm" className="justify-self-start" onClick={() => form.setData('levels', [...form.data.levels, { name: '', min_score: '', max_score: '', color: '#737373' }])}>
                                {t('master-data.matrix.actions.add_level')}
                            </Button>
                        )}
                    </fieldset>

                    {(['likelihood', 'impact'] as const).map((axis) => (
                        <fieldset key={axis} className="grid gap-3">
                            <legend className="mb-1 font-medium">{t('master-data.matrix.scale_title', { axis: axisLabels[axis] })}</legend>
                            {form.data[axis].map((row, index) => (
                                <div key={index} className={cn('grid gap-2', axis === 'impact' ? 'sm:grid-cols-[2rem_1fr_1fr_1fr]' : 'sm:grid-cols-[2rem_1fr_2fr]')}>
                                    <div className="font-semibold tabular-nums sm:pt-7">{index + 1}</div>
                                    <Field id={`${axis}-label-${index}`} label={t('master-data.matrix.fields.label')} required error={errors[`${axis}.${index}.label`]}>
                                        {(aria) => <Input {...aria} value={row.label} onChange={(event) => setScale(axis, index, 'label', event.target.value)} />}
                                    </Field>
                                    <Field id={`${axis}-desc-${index}`} label={axis === 'likelihood' ? t('master-data.matrix.fields.likelihood_criteria') : t('master-data.matrix.fields.non_financial')} error={errors[`${axis}.${index}.description`]}>
                                        {(aria) => <Textarea {...aria} rows={2} value={row.description} onChange={(event) => setScale(axis, index, 'description', event.target.value)} />}
                                    </Field>
                                    {axis === 'impact' && (
                                        <Field id={`impact-fin-${index}`} label={t('master-data.matrix.fields.financial')} error={errors[`impact.${index}.financial_criteria`]}>
                                            {(aria) => <Textarea {...aria} rows={2} value={row.financial_criteria ?? ''} onChange={(event) => setScale('impact', index, 'financial_criteria', event.target.value)} />}
                                        </Field>
                                    )}
                                </div>
                            ))}
                        </fieldset>
                    ))}

                    <div className="sticky bottom-0 -mx-6 flex justify-end gap-2 border-t bg-card px-6 py-3">
                        <Button type="button" variant="outline" onClick={onClose}>
                            {t('app.actions.cancel')}
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <Spinner aria-hidden="true" />}
                            {t('app.actions.save')}
                        </Button>
                    </div>
                </CardContent>
            </SectionCard>
        </form>
    );
}

function CreateDialog({ storeUrl, limits, onClose }: { storeUrl: string; limits: Props['limits']; onClose: () => void }) {
    const { t } = useTranslation();
    const form = useForm({ name: '', likelihood_size: '5', impact_size: '5' });

    return (
        <FormDialog
            open
            onOpenChange={(open) => !open && onClose()}
            title={t('master-data.matrix.actions.create')}
            description={t('master-data.matrix.help.create')}
            onSubmit={() => form.post(storeUrl, { onSuccess: onClose })}
            processing={form.processing}
        >
            <div className="grid gap-4 sm:grid-cols-2">
                <Field id="new-name" label={t('master-data.matrix.fields.name')} required error={form.errors.name} className="sm:col-span-2">
                    {(aria) => <Input {...aria} autoComplete="off" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />}
                </Field>
                <Field id="new-likelihood" label={t('master-data.matrix.fields.likelihood_size')} required error={form.errors.likelihood_size}>
                    {(aria) => <Input {...aria} type="number" min={limits.minSize} max={limits.maxSize} value={form.data.likelihood_size} onChange={(event) => form.setData('likelihood_size', event.target.value)} />}
                </Field>
                <Field id="new-impact" label={t('master-data.matrix.fields.impact_size')} required error={form.errors.impact_size}>
                    {(aria) => <Input {...aria} type="number" min={limits.minSize} max={limits.maxSize} value={form.data.impact_size} onChange={(event) => form.setData('impact_size', event.target.value)} />}
                </Field>
            </div>
        </FormDialog>
    );
}
