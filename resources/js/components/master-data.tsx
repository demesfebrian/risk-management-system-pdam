import { Link, router, usePage } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import { ConfirmButton } from '@/components/confirm-button';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import { cn } from 'cn';

export type MasterDataTab = { label: string; href: string; active: boolean };

// Halaman data master berbagi judul dan tab sub-halaman; tab dikirim controller sesuai route yang tersedia.
export function MasterDataLayout({ title, description, actions, children }: { title: string; description: string; actions?: ReactNode; children: ReactNode }) {
    const { t } = useTranslation();
    const { masterDataTabs } = usePage<{ masterDataTabs: MasterDataTab[] }>().props;

    return (
        <AppLayout title={title}>
            <PageHeader title={t('app.nav.master_data')} description={description} actions={actions} />
            <nav className="-mx-1 mb-4 overflow-x-auto px-1" aria-label={t('app.nav.master_data')}>
                <div className="inline-flex rounded-lg bg-muted p-1">
                    {masterDataTabs.map((tab) => (
                        <Link
                            key={tab.href}
                            href={tab.href}
                            aria-current={tab.active ? 'page' : undefined}
                            className={cn(
                                'rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors',
                                tab.active ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {tab.label}
                        </Link>
                    ))}
                </div>
            </nav>
            {children}
        </AppLayout>
    );
}

type FormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description?: string;
    onSubmit: () => void;
    processing: boolean;
    submitLabel?: string;
    className?: string;
    children: ReactNode;
};

export function FormDialog({ open, onOpenChange, title, description, onSubmit, processing, submitLabel, className, children }: FormDialogProps) {
    const { t } = useTranslation();

    const submit = (event: FormEvent) => {
        event.preventDefault();
        onSubmit();
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className={className}>
                <form onSubmit={submit} noValidate className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        {description ? <DialogDescription>{description}</DialogDescription> : <DialogDescription className="sr-only">{title}</DialogDescription>}
                    </DialogHeader>
                    {children}
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            {t('app.actions.cancel')}
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner aria-hidden="true" />}
                            {submitLabel ?? t('app.actions.save')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export function ActiveCheckbox({ id, checked, onChange, label, help }: { id: string; checked: boolean; onChange: (checked: boolean) => void; label: string; help?: string }) {
    return (
        <div className="grid gap-1">
            <div className="flex items-center gap-2">
                <Switch id={id} checked={checked} onCheckedChange={onChange} aria-describedby={help ? `${id}-help` : undefined} />
                <Label htmlFor={id}>{label}</Label>
            </div>
            {help && (
                <p id={`${id}-help`} className="text-sm text-muted-foreground">
                    {help}
                </p>
            )}
        </div>
    );
}

export function RowActions({ name, canEdit, canDelete, onEdit, deleteUrl, confirm }: { name: string; canEdit: boolean; canDelete: boolean; onEdit: () => void; deleteUrl: string; confirm: string }) {
    const { t } = useTranslation();

    return (
        <div className="flex justify-end gap-1">
            {canEdit && (
                <Button variant="outline" size="sm" onClick={onEdit}>
                    {t('app.actions.edit')}
                    <span className="sr-only">: {name}</span>
                </Button>
            )}
            {canDelete && (
                <ConfirmButton destructive size="sm" className="text-destructive" description={confirm} confirmLabel={t('app.actions.delete')} onConfirm={() => router.delete(deleteUrl, { preserveScroll: true })}>
                    {t('app.actions.delete')}
                    <span className="sr-only">: {name}</span>
                </ConfirmButton>
            )}
        </div>
    );
}
