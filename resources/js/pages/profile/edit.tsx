import { router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useMemo, type FormEvent } from 'react';
import { ConfirmButton } from '@/components/confirm-button';
import { Field } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { DetailList, SectionCard } from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { CardContent, CardFooter } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { UserAvatar } from '@/components/user-avatar';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { SharedProps } from '@/types';

type Props = {
    profile: { name: string; username: string; email: string | null; hasPhoto: boolean };
    limits: { photoKilobytes: number };
    urls: { update: string; destroy: string };
};

export default function ProfileEdit({ profile, limits, urls }: Props) {
    const { auth } = usePage<SharedProps>().props;
    const { t } = useTranslation();
    const form = useForm({ photo: null as File | null });

    const preview = useMemo(() => (form.data.photo ? URL.createObjectURL(form.data.photo) : null), [form.data.photo]);
    useEffect(() => () => (preview ? URL.revokeObjectURL(preview) : undefined), [preview]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(urls.update, { forceFormData: true, preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <AppLayout title={t('auth.profile.title')}>
            <PageHeader title={t('auth.profile.title')} description={t('auth.profile.subtitle')} />

            <div className="grid gap-6 lg:grid-cols-2">
                <form onSubmit={submit} noValidate>
                    <SectionCard title={t('auth.profile.fields.photo')}>
                        <CardContent className="grid gap-4 py-4">
                            <UserAvatar name={profile.name} src={preview ?? auth.user?.avatarUrl} className="size-24 text-3xl" />
                            <Field id="profile-photo" label={t('auth.profile.fields.photo')} help={t('auth.profile.help', { max: limits.photoKilobytes })} error={form.errors.photo}>
                                {(aria) => (
                                    <Input
                                        {...aria}
                                        key={form.data.photo ? 'selected' : 'empty'}
                                        type="file"
                                        accept="image/png,image/jpeg"
                                        onChange={(event) => form.setData('photo', event.target.files?.[0] ?? null)}
                                    />
                                )}
                            </Field>
                        </CardContent>
                        <CardFooter className="gap-2 border-t py-3">
                            <Button type="submit" disabled={form.processing || !form.data.photo}>
                                {form.processing && <Spinner aria-hidden="true" />}
                                {t('auth.profile.save')}
                            </Button>
                            {profile.hasPhoto && (
                                <ConfirmButton destructive className="text-destructive" description={t('auth.profile.confirm_remove')} confirmLabel={t('auth.profile.remove')} onConfirm={() => router.delete(urls.destroy, { preserveScroll: true })}>
                                    {t('auth.profile.remove')}
                                </ConfirmButton>
                            )}
                        </CardFooter>
                    </SectionCard>
                </form>

                <SectionCard title={t('auth.profile.account')}>
                    <CardContent className="py-4">
                        <DetailList
                            items={[
                                { label: t('auth.profile.fields.name'), value: profile.name },
                                { label: t('auth.profile.fields.username'), value: profile.username },
                                { label: t('auth.profile.fields.email'), value: profile.email ?? '–' },
                            ]}
                        />
                    </CardContent>
                </SectionCard>
            </div>
        </AppLayout>
    );
}