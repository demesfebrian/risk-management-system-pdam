import { router, useForm } from '@inertiajs/react';
import { type FormEvent, useEffect, useMemo } from 'react';
import { ConfirmButton } from '@/components/confirm-button';
import { Field } from '@/components/form-field';
import { MasterDataLayout } from '@/components/master-data';
import { SectionCard } from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    branding: { name: string; shortName: string; primaryColor: string | null; logoUrl: string | null };
    defaults: { name: string; shortName: string };
    limits: { logoKilobytes: number; minContrast: number };
    can: { update: boolean };
    urls: { update: string; reset: string };
};

const DEFAULT_COLOR = '#171717';
const HEX = /^#[0-9A-Fa-f]{6}$/;

// Sama dengan ColorContrast::foregroundFor di server, hanya untuk pratinjau.
function foregroundFor(hex: string): string {
    const [r, g, b] = [1, 3, 5].map((start) => parseInt(hex.slice(start, start + 2), 16) / 255);
    const linear = (c: number) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4);
    return 0.2126 * linear(r) + 0.7152 * linear(g) + 0.0722 * linear(b) > 0.179 ? '#171717' : '#FFFFFF';
}

// OSR-09: identitas organisasi diatur Risk Admin tanpa mengubah kode.
export default function Branding({ branding, defaults, limits, can, urls }: Props) {
    const { t } = useTranslation();
    const form = useForm({
        name: branding.name,
        short_name: branding.shortName,
        primary_color: branding.primaryColor ?? '',
        logo: null as File | null,
        remove_logo: false,
    });

    const logoPreview = useMemo(() => (form.data.logo ? URL.createObjectURL(form.data.logo) : null), [form.data.logo]);
    useEffect(() => () => (logoPreview ? URL.revokeObjectURL(logoPreview) : undefined), [logoPreview]);

    const color = HEX.test(form.data.primary_color) ? form.data.primary_color : null;
    const shownLogo = form.data.remove_logo ? null : (logoPreview ?? branding.logoUrl);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(urls.update, { forceFormData: true, preserveScroll: true, onSuccess: () => form.setData((data) => ({ ...data, logo: null, remove_logo: false })) });
    };

    return (
        <MasterDataLayout title={t('master-data.branding.title')} description={t('master-data.branding.subtitle')}>
            <div className="grid gap-4 xl:grid-cols-[7fr_5fr]">
                <form onSubmit={submit} noValidate>
                    <SectionCard title={t('master-data.branding.title')}>
                        <CardContent className="grid gap-4 py-4">
                            <Field id="brand-name" label={t('master-data.branding.fields.name')} required help={t('master-data.branding.help.name')} error={form.errors.name}>
                                {(aria) => <Input {...aria} disabled={!can.update} placeholder={defaults.name} value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />}
                            </Field>
                            <Field id="brand-short" label={t('master-data.branding.fields.short_name')} required help={t('master-data.branding.help.short_name')} error={form.errors.short_name}>
                                {(aria) => <Input {...aria} disabled={!can.update} maxLength={20} placeholder={defaults.shortName} value={form.data.short_name} onChange={(event) => form.setData('short_name', event.target.value)} />}
                            </Field>

                            <Field id="brand-color" label={t('master-data.branding.fields.primary_color')} help={t('master-data.branding.help.primary_color')} error={form.errors.primary_color}>
                                {(aria) => (
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Input type="color" aria-label={t('master-data.branding.fields.primary_color')} className="h-9 w-14 p-1" disabled={!can.update} value={color ?? DEFAULT_COLOR} onChange={(event) => form.setData('primary_color', event.target.value.toUpperCase())} />
                                        <Input {...aria} className="w-32 tabular-nums" disabled={!can.update} placeholder={DEFAULT_COLOR} maxLength={7} value={form.data.primary_color} onChange={(event) => form.setData('primary_color', event.target.value)} />
                                        {can.update && form.data.primary_color !== '' && (
                                            <Button type="button" variant="ghost" size="sm" onClick={() => form.setData('primary_color', '')}>
                                                {t('master-data.branding.actions.default_color')}
                                            </Button>
                                        )}
                                    </div>
                                )}
                            </Field>

                            <Field id="brand-logo" label={t('master-data.branding.fields.logo')} help={t('master-data.branding.help.logo', { max: limits.logoKilobytes })} error={form.errors.logo}>
                                {(aria) => <Input {...aria} type="file" accept="image/png,image/jpeg" disabled={!can.update} onChange={(event) => form.setData((data) => ({ ...data, logo: event.target.files?.[0] ?? null, remove_logo: false }))} />}
                            </Field>
                            {branding.logoUrl && can.update && !form.data.logo && (
                                <div className="flex items-center gap-2">
                                    <Checkbox id="brand-remove-logo" checked={form.data.remove_logo} onCheckedChange={(checked) => form.setData('remove_logo', checked === true)} />
                                    <Label htmlFor="brand-remove-logo">{t('master-data.branding.fields.remove_logo')}</Label>
                                </div>
                            )}

                            {can.update && (
                                <div className="flex flex-wrap items-center justify-between gap-2 border-t pt-4">
                                    <ConfirmButton variant="outline" description={t('master-data.branding.confirm_reset')} confirmLabel={t('master-data.branding.actions.reset')} onConfirm={() => router.delete(urls.reset, { preserveScroll: true })}>
                                        {t('master-data.branding.actions.reset')}
                                    </ConfirmButton>
                                    <Button type="submit" disabled={form.processing}>
                                        {form.processing && <Spinner aria-hidden="true" />}
                                        {t('master-data.branding.actions.save')}
                                    </Button>
                                </div>
                            )}
                        </CardContent>
                    </SectionCard>
                </form>

                <SectionCard title={t('master-data.branding.preview')}>
                    <CardContent className="grid gap-4 py-4" aria-live="polite">
                        <div className="flex items-center gap-3 rounded-lg border p-3">
                            {shownLogo ? (
                                <img src={shownLogo} alt="" className="size-10 rounded-lg bg-white object-contain" />
                            ) : (
                                <span className="flex size-10 items-center justify-center rounded-lg text-xs font-semibold" style={{ backgroundColor: color ?? DEFAULT_COLOR, color: foregroundFor(color ?? DEFAULT_COLOR) }} aria-hidden="true">
                                    {form.data.short_name.slice(0, 3).toUpperCase()}
                                </span>
                            )}
                            <span className="grid leading-tight">
                                <span className="font-semibold">{form.data.short_name}</span>
                                <span className="text-xs text-muted-foreground">{form.data.name}</span>
                            </span>
                        </div>
                        <div>
                            <span className="inline-flex h-9 items-center rounded-md px-4 text-sm font-medium" style={{ backgroundColor: color ?? DEFAULT_COLOR, color: foregroundFor(color ?? DEFAULT_COLOR) }}>
                                {t('master-data.branding.actions.save')}
                            </span>
                        </div>
                    </CardContent>
                </SectionCard>
            </div>
        </MasterDataLayout>
    );
}
