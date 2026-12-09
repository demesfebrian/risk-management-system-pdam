import { router, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FieldError } from '@/components/field-error';
import { PasswordInput } from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/use-translation';
import AuthLayout from '@/layouts/auth-layout';
import type { SharedProps } from '@/types';

type Props = { updateUrl: string; reason: 'first_login' | 'expired' | null };

export default function ChangePassword({ updateUrl, reason }: Props) {
    const { accountUrls: urls } = usePage<SharedProps>().props;
    const { t } = useTranslation();
    const form = useForm({ current_password: '', password: '', password_confirmation: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(updateUrl, {
            onError: (errors) => form.reset(...(Object.keys(errors) as Array<keyof typeof form.data>), 'password_confirmation'),
        });
    };

    const describedBy = (field: 'current_password' | 'password', extra?: string) =>
        [extra, form.errors[field] ? `${field}-error` : undefined].filter(Boolean).join(' ') || undefined;

    return (
        <AuthLayout title={t('auth.change_password.title')}>
            <div className="mb-6 space-y-1">
                <h1 className="text-2xl font-semibold tracking-tight">{t('auth.change_password.title')}</h1>
                <p className="text-sm text-muted-foreground">{reason ? t(`auth.change_password.reason_${reason}`) : t('auth.change_password.subtitle')}</p>
            </div>

            <form onSubmit={submit} noValidate className="grid gap-4">
                <div className="grid gap-2">
                    <Label htmlFor="current_password">{t('auth.fields.current_password')}</Label>
                    <PasswordInput
                        id="current_password"
                        value={form.data.current_password}
                        onChange={(event) => form.setData('current_password', event.target.value)}
                        autoComplete="current-password"
                        required
                        autoFocus
                        aria-invalid={form.errors.current_password ? true : undefined}
                        aria-describedby={describedBy('current_password')}
                    />
                    <FieldError id="current_password-error" message={form.errors.current_password} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="password">{t('auth.fields.new_password')}</Label>
                    <PasswordInput
                        id="password"
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        autoComplete="new-password"
                        minLength={12}
                        required
                        aria-invalid={form.errors.password ? true : undefined}
                        aria-describedby={describedBy('password', 'password-help')}
                    />
                    <p id="password-help" className="text-sm text-muted-foreground">
                        {t('auth.change_password.rules')}
                    </p>
                    <FieldError id="password-error" message={form.errors.password} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="password_confirmation">{t('auth.fields.password_confirmation')}</Label>
                    <PasswordInput
                        id="password_confirmation"
                        value={form.data.password_confirmation}
                        onChange={(event) => form.setData('password_confirmation', event.target.value)}
                        autoComplete="new-password"
                        required
                    />
                </div>

                <Button type="submit" className="w-full" disabled={form.processing}>
                    {form.processing && <Spinner aria-hidden="true" />}
                    {t('auth.change_password.submit')}
                </Button>
            </form>

            <div className="mt-4 text-center">
                <Button variant="link" size="sm" className="text-muted-foreground" onClick={() => router.post(urls.logout)}>
                    {t('auth.logout')}
                </Button>
            </div>
        </AuthLayout>
    );
}