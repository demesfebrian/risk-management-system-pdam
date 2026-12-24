import { Link, useForm } from '@inertiajs/react';
import { Plus, Trash2, TriangleAlert } from 'lucide-react';
import { Fragment, type FormEvent } from 'react';
import { Field, FormSection, SelectField } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { ScoreBadge } from '@/components/score-badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { MatrixData, Option, Score } from '@/types';

type ScoreValue = { likelihood: string; impact: string; justification: string };
type Control = { name: string; type: string; design: string; effectiveness: string; description: string };

type Values = {
    period_id: string;
    scores: Record<string, ScoreValue>;
    with_target: boolean;
    controls: Control[];
    residual_increase_reason: string;
};

type Props = {
    risk: { code: string; title: string; href: string };
    assessment: { period: string } | null;
    values: Values;
    matrix: MatrixData | null;
    appetite: number | null;
    maxControls: number;
    scoreTypes: Array<{ value: string; label: string; required: boolean }>;
    options: { periods: Option[]; controlTypes: Option[]; designs: Option[]; effectiveness: Option[] };
    library: Array<Option & { name: string; type: string; description: string }>;
    defaults: { controlType: string; effectiveness: string; missingDesign: string; ineffective: string };
    urls: { risks: string; submit: string; cancel: string };
};

// FR-RA-01..06. Skor dihitung di server; pratinjau di sini hanya membaca sel matriks aktif (BR-01).
export default function AssessmentForm({ risk, assessment, values, matrix, appetite, maxControls, scoreTypes, options, library, defaults, urls }: Props) {
    const { t } = useTranslation();
    const form = useForm<Values>(values);
    const title = assessment ? t('assessments.actions.edit') : t('assessments.actions.create');
    const error = (key: string) => (form.errors as Record<string, string | undefined>)[key];

    const preview = (type: string): Score | null => {
        const value = form.data.scores[type];
        return matrix && value?.likelihood && value?.impact ? (matrix.cells[`${value.likelihood}:${value.impact}`] ?? null) : null;
    };
    const inherent = preview('inherent');
    const residual = preview('residual');
    const residualIncreased = inherent !== null && residual !== null && residual.score > inherent.score;
    const exceedsAppetite = appetite !== null && residual !== null && residual.score > appetite;

    const setScore = (type: string, field: keyof ScoreValue, value: string) => {
        form.setData('scores', { ...form.data.scores, [type]: { ...form.data.scores[type], [field]: value } });
    };
    const setControl = (index: number, field: keyof Control, value: string) => {
        form.setData(
            'controls',
            form.data.controls.map((control, i) => {
                if (i !== index) {
                    return control;
                }
                const next = { ...control, [field]: value };
                // Desain T berarti tidak ada pengendalian, jadi efektivitas dikunci Tidak Efektif (juga diperiksa di server).
                return field === 'design' && value === defaults.missingDesign ? { ...next, effectiveness: defaults.ineffective } : next;
            }),
        );
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (assessment) {
            form.put(urls.submit);
        } else {
            form.post(urls.submit);
        }
    };

    const header = (
        <PageHeader
            title={title}
            description={risk.title}
            crumbs={[{ label: t('risks.title'), href: urls.risks }, { label: risk.code, href: risk.href }]}
            actions={
                <Button variant="outline" asChild>
                    <Link href={urls.cancel}>{t('app.actions.cancel')}</Link>
                </Button>
            }
        />
    );

    if (matrix === null || (assessment === null && options.periods.length === 0)) {
        return (
            <AppLayout title={title}>
                {header}
                <Alert variant="destructive" role="alert">
                    <TriangleAlert />
                    <AlertDescription>{matrix === null ? t('assessments.errors.no_matrix') : t('assessments.errors.no_open_period')}</AlertDescription>
                </Alert>
            </AppLayout>
        );
    }

    const likelihoods = [...matrix.likelihoods].sort((a, b) => a.value - b.value);
    const scales = { likelihood: likelihoods, impact: matrix.impacts };

    const controlsSection = (
        <FormSection title={t('assessments.sections.controls')} description={t('assessments.help.controls')}>
            {form.data.controls.length === 0 && <p className="text-sm text-muted-foreground">{t('assessments.empty_controls')}</p>}
            {form.data.controls.map((control, index) => (
                <div key={index} className="grid gap-3 rounded-lg border p-4 md:grid-cols-5">
                    <Field id={`control-${index}-name`} label={t('assessments.fields.control_name')} required error={error(`controls.${index}.name`)} className="md:col-span-2">
                        {(aria) => <Input {...aria} autoComplete="off" value={control.name} onChange={(event) => setControl(index, 'name', event.target.value)} />}
                    </Field>
                    <Field id={`control-${index}-type`} label={t('assessments.fields.control_type')} error={error(`controls.${index}.type`)}>
                        {(aria) => <SelectField {...aria} value={control.type} onChange={(value) => setControl(index, 'type', value)} options={options.controlTypes} placeholder={t('master-data.choose')} />}
                    </Field>
                    <Field id={`control-${index}-effectiveness`} label={t('assessments.fields.effectiveness')} error={error(`controls.${index}.effectiveness`)}>
                        {(aria) => (
                            <SelectField {...aria} value={control.effectiveness} onChange={(value) => setControl(index, 'effectiveness', value)} options={options.effectiveness} placeholder={t('master-data.choose')} disabled={control.design === defaults.missingDesign} />
                        )}
                    </Field>
                    <div className="flex items-start gap-2 md:col-span-5">
                        <Field id={`control-${index}-description`} label={t('assessments.fields.control_description')} labelClassName="sr-only" error={error(`controls.${index}.description`)} className="flex-1">
                            {(aria) => (
                                <Textarea
                                    {...aria}
                                    rows={1}
                                    placeholder={t('assessments.fields.control_description')}
                                    value={control.description}
                                    onChange={(event) => setControl(index, 'description', event.target.value)}
                                />
                            )}
                        </Field>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="text-destructive"
                            onClick={() => form.setData('controls', form.data.controls.filter((_, i) => i !== index))}
                        >
                            <Trash2 aria-hidden="true" />
                            <span className="sr-only">
                                {t('app.actions.delete')}: {t('assessments.fields.control_name')} {index + 1}
                            </span>
                        </Button>
                    </div>
                </div>
            ))}
            {form.data.controls.length < maxControls && (
                <div className="flex flex-wrap items-end gap-3">
                    {library.length > 0 && (
                        <div className="w-full max-w-sm">
                            <Field id="control-library" label={t('assessments.library.pick')}>
                                {(aria) => (
                                    <SelectField
                                        {...aria}
                                        value=""
                                        onChange={(id) => {
                                            const template = library.find((item) => item.value === id);
                                            if (template) {
                                                form.setData('controls', [...form.data.controls, { name: template.name, type: template.type, design: '', effectiveness: defaults.effectiveness, description: template.description }]);
                                            }
                                        }}
                                        options={library}
                                        placeholder={t('assessments.library.choose')}
                                    />
                                )}
                            </Field>
                        </div>
                    )}
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => form.setData('controls', [...form.data.controls, { name: '', type: defaults.controlType, design: '', effectiveness: defaults.effectiveness, description: '' }])}
                    >
                        <Plus aria-hidden="true" />
                        {t('assessments.actions.add_control')}
                    </Button>
                </div>
            )}
        </FormSection>
    );

    return (
        <AppLayout title={title}>
            {header}

            <form onSubmit={submit} noValidate>
                <Card className="gap-0 py-0">
                    <FormSection title={t('assessments.fields.period')}>
                        {assessment ? (
                            <p className="text-sm">{assessment.period}</p>
                        ) : (
                            <Field id="assessment-period" label={t('assessments.fields.period')} required help={t('assessments.help.period')} error={form.errors.period_id} className="md:max-w-md">
                                {(aria) => <SelectField {...aria} value={form.data.period_id} onChange={(value) => form.setData('period_id', value)} options={options.periods} placeholder={t('master-data.choose')} />}
                            </Field>
                        )}
                    </FormSection>

                    {scoreTypes.map((type) => {
                        const score = preview(type.value);
                        const value = form.data.scores[type.value];
                        const visible = type.value !== 'target' || form.data.with_target;

                        return (
                            <Fragment key={type.value}>
                                {/* Kontrol dinilai di antara inheren dan residual karena menjadi dasar penurunan skor. */}
                                {type.value === 'residual' && controlsSection}
                                <FormSection
                                    title={t(`assessments.sections.${type.value}`)}
                                    description={t(`assessments.help.${type.value}`)}
                                    required={type.required}
                                    action={score && <ScoreBadge score={score} />}
                                >
                                    {type.value === 'target' && (
                                        <div className="flex items-center gap-2">
                                            <Checkbox id="with-target" checked={form.data.with_target} onCheckedChange={(checked) => form.setData('with_target', checked === true)} />
                                            <Label htmlFor="with-target">{t('assessments.fields.with_target')}</Label>
                                        </div>
                                    )}

                                    {visible && (
                                        <div className="grid gap-4 md:grid-cols-2">
                                            {(['likelihood', 'impact'] as const).map((axis) => {
                                                const selected = scales[axis].find((item) => String(item.value) === value[axis]);

                                                return (
                                                    <Field
                                                        key={axis}
                                                        id={`${type.value}-${axis}`}
                                                        label={t(`assessments.fields.${axis}`)}
                                                        required
                                                        help={selected?.description ?? undefined}
                                                        error={error(`scores.${type.value}.${axis}`)}
                                                    >
                                                        {(aria) => (
                                                            <SelectField
                                                                {...aria}
                                                                value={value[axis]}
                                                                onChange={(next) => setScore(type.value, axis, next)}
                                                                options={scales[axis].map((item) => ({ value: String(item.value), label: `${item.value} · ${item.label}` }))}
                                                                placeholder={t('master-data.choose')}
                                                            />
                                                        )}
                                                    </Field>
                                                );
                                            })}
                                            <Field id={`${type.value}-justification`} label={t('assessments.fields.justification')} required error={error(`scores.${type.value}.justification`)} className="md:col-span-2">
                                                {(aria) => <Textarea {...aria} rows={2} value={value.justification} onChange={(event) => setScore(type.value, 'justification', event.target.value)} />}
                                            </Field>

                                            {type.value === 'residual' && residualIncreased && (
                                                <Field
                                                    id="residual-increase-reason"
                                                    label={t('assessments.fields.residual_increase_reason')}
                                                    required
                                                    help={t('assessments.help.residual_increase')}
                                                    error={form.errors.residual_increase_reason}
                                                    className="md:col-span-2"
                                                >
                                                    {(aria) => <Textarea {...aria} rows={2} value={form.data.residual_increase_reason} onChange={(event) => form.setData('residual_increase_reason', event.target.value)} />}
                                                </Field>
                                            )}
                                            {type.value === 'residual' && exceedsAppetite && (
                                                <Alert className="border-warning/40 text-warning md:col-span-2" role="status">
                                                    <TriangleAlert />
                                                    <AlertDescription className="text-warning">{t('assessments.warnings.exceeds_appetite', { appetite: appetite ?? '' })}</AlertDescription>
                                                </Alert>
                                            )}
                                        </div>
                                    )}
                                </FormSection>
                            </Fragment>
                        );
                    })}

                    <div className="sticky bottom-0 flex justify-end gap-2 rounded-b-xl border-t bg-background/95 p-4 backdrop-blur">
                        <Button variant="outline" asChild>
                            <Link href={urls.cancel}>{t('app.actions.cancel')}</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <Spinner aria-hidden="true" />}
                            {t('risks.actions.save_draft')}
                        </Button>
                    </div>
                </Card>
            </form>
        </AppLayout>
    );
}
