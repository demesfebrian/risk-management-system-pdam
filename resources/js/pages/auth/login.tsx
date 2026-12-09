import { useForm } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import type { FormEvent } from 'react';
import { PasswordInput } from '@/components/password-input';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/use-translation';
import AuthLayout from '@/layouts/auth-layout';

export default function Login({ storeUrl }: { storeUrl: string }) {
    const { t } = useTranslation();
    const form = useForm({ username: '', password: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(storeUrl, { onFinish: () => form.reset('password') });
    };

    return (
        <AuthLayout title={t('auth.login.title')}>
            <div className="mb-6 space-y-1">
                <h1 className="text-2xl font-semibold tracking-tight">{t('auth.login.title')}</h1>
                <p className="text-sm text-muted-foreground">{t('auth.login.subtitle')}</p>
            </div>

            <form onSubmit={submit} noValidate className="grid gap-4">
                {form.errors.username && (
                    <Alert variant="destructive" role="alert">
                        <CircleAlert />
                        <AlertDescription>{form.errors.username}</AlertDescription>
                    </Alert>
                )}

                <div className="grid gap-2">
                    <Label htmlFor="username">{t('auth.fields.username')}</Label>
                    <Input
                        id="username"
                        name="username"
                        value={form.data.username}
                        onChange={(event) => form.setData('username', event.target.value)}
                        autoComplete="username"
                        autoCapitalize="none"
                        spellCheck={false}
                        required
                        autoFocus
                        aria-invalid={form.errors.username ? true : undefined}
                    />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="password">{t('auth.fields.password')}</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        autoComplete="current-password"
                        required
                        aria-invalid={form.errors.password ? true : undefined}
                        aria-describedby={form.errors.password ? 'password-error' : undefined}
                    />
                    {form.errors.password && (
                        <p id="password-error" className="text-sm text-destructive">
                            {form.errors.password}
                        </p>
                    )}
                </div>

                <Button type="submit" className="w-full" disabled={form.processing}>
                    {form.processing && <Spinner aria-hidden="true" />}
                    {t('auth.login.submit')}
                </Button>
            </form>

            <p className="mt-6 text-sm text-muted-foreground">{t('auth.login.help')}</p>
        </AuthLayout>
    );
}