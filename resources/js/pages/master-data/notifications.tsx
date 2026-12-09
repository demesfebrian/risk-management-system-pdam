import { useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';
import { Field } from '@/components/form-field';
import { MasterDataLayout } from '@/components/master-data';
import { SectionCard } from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';

type TemplateField = { key: string; part: 'title' | 'body'; value: string; default: string; placeholders: string[]; max: number };
type Template = { id: string; name: string; fields: TemplateField[] };

type Props = {
    escalation: { days: number; max: number; default: number };
    templates: Template[];
    can: { update: boolean };
    urls: { escalation: string; templates: string };
};

// FR-WF-05 dan FR-NT-02.
export default function Notifications({ escalation, templates, can, urls }: Props) {
    const { t } = useTranslation();

    const escalationForm = useForm({ days: String(escalation.days) });
    const templatesForm = useForm({
        texts: Object.fromEntries(templates.flatMap((template) => template.fields.map((field) => [field.key, field.value]))) as Record<string, string>,
    });

    const saveEscalation = (event: FormEvent) => {
        event.preventDefault();
        escalationForm.put(urls.escalation, { preserveScroll: true });
    };

    const saveTemplates = (event: FormEvent) => {
        event.preventDefault();
        templatesForm.put(urls.templates, { preserveScroll: true });
    };

    const setText = (key: string, value: string) => templatesForm.setData('texts', { ...templatesForm.data.texts, [key]: value });
    const errorFor = (key: string) => (templatesForm.errors as Record<string, string | undefined>)[`texts.${key}`];

    return (
        <MasterDataLayout title={t('master-data.notifications.title')} description={t('master-data.notifications.subtitle')}>
            <div className="grid gap-4">
                <form onSubmit={saveEscalation} noValidate>
                    <SectionCard title={t('master-data.notifications.escalation.title')}>
                        <CardContent className="grid gap-4 py-4">
                            <p className="text-sm text-muted-foreground">{t('master-data.notifications.escalation.description')}</p>
                            <Field id="escalation-days" label={t('master-data.notifications.escalation.days')} required help={t('master-data.notifications.escalation.help', { max: escalation.max })} error={escalationForm.errors.days}>
                                {(aria) => <Input {...aria} type="number" min={0} max={escalation.max} className="w-28 tabular-nums" disabled={!can.update} value={escalationForm.data.days} onChange={(event) => escalationForm.setData('days', event.target.value)} />}
                            </Field>
                            {can.update && (
                                <div className="flex justify-end border-t pt-4">
                                    <Button type="submit" disabled={escalationForm.processing}>
                                        {escalationForm.processing && <Spinner aria-hidden="true" />}
                                        {t('master-data.notifications.escalation.save')}
                                    </Button>
                                </div>
                            )}
                        </CardContent>
                    </SectionCard>
                </form>

                <form onSubmit={saveTemplates} noValidate>
                    <SectionCard title={t('master-data.notifications.templates.title')}>
                        <CardContent className="grid gap-6 py-4">
                            <p className="text-sm text-muted-foreground">{t('master-data.notifications.templates.description')}</p>
                            {templates.map((template) => (
                                <fieldset key={template.id} className="grid gap-3 rounded-lg border p-4">
                                    <legend className="px-1 text-sm font-semibold">{template.name}</legend>
                                    {template.fields.map((field) => {
                                        const id = `template-${field.key}`;
                                        const label = t(`master-data.notifications.templates.${field.part}_field`);
                                        const value = templatesForm.data.texts[field.key] ?? '';
                                        const help = (
                                            <>
                                                <span className="block">
                                                    {t('master-data.notifications.templates.placeholders')}: {field.placeholders.map((name) => `:${name}`).join(' ')}
                                                </span>
                                                <span className="block">
                                                    {t('master-data.notifications.templates.default')}: {field.default}
                                                </span>
                                            </>
                                        );

                                        return (
                                            <Field key={field.key} id={id} label={label} help={help} error={errorFor(field.key)}>
                                                {(aria) =>
                                                    field.part === 'title' ? (
                                                        <Input {...aria} maxLength={field.max} disabled={!can.update} placeholder={field.default} value={value} onChange={(event) => setText(field.key, event.target.value)} />
                                                    ) : (
                                                        <Textarea {...aria} rows={3} maxLength={field.max} disabled={!can.update} placeholder={field.default} value={value} onChange={(event) => setText(field.key, event.target.value)} />
                                                    )
                                                }
                                            </Field>
                                        );
                                    })}
                                    {can.update && template.fields.some((field) => (templatesForm.data.texts[field.key] ?? '') !== '') && (
                                        <div>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => templatesForm.setData('texts', { ...templatesForm.data.texts, ...Object.fromEntries(template.fields.map((field) => [field.key, ''])) })}
                                            >
                                                {t('master-data.notifications.templates.use_default')}
                                            </Button>
                                        </div>
                                    )}
                                </fieldset>
                            ))}
                            <p className="text-sm text-muted-foreground">{t('master-data.notifications.templates.note')}</p>
                            {can.update && (
                                <div className="flex justify-end border-t pt-4">
                                    <Button type="submit" disabled={templatesForm.processing}>
                                        {templatesForm.processing && <Spinner aria-hidden="true" />}
                                        {t('master-data.notifications.templates.save')}
                                    </Button>
                                </div>
                            )}
                        </CardContent>
                    </SectionCard>
                </form>
            </div>
        </MasterDataLayout>
    );
}