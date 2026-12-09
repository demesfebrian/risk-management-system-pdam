import type { ComponentProps, ReactNode } from 'react';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    children: ReactNode;
    description: string;
    onConfirm: () => void;
    title?: string;
    confirmLabel?: string;
    destructive?: boolean;
    disabled?: boolean;
    variant?: ComponentProps<typeof Button>['variant'];
    size?: ComponentProps<typeof Button>['size'];
    className?: string;
};

// Aksi yang tidak bisa dibatalkan (hapus, ajukan, setujui) selalu lewat dialog konfirmasi.
export function ConfirmButton({ children, description, onConfirm, title, confirmLabel, destructive = false, disabled, variant, size, className }: Props) {
    const { t } = useTranslation();

    return (
        <AlertDialog>
            <AlertDialogTrigger asChild>
                <Button type="button" variant={variant ?? (destructive ? 'ghost' : 'default')} size={size} disabled={disabled} className={className}>
                    {children}
                </Button>
            </AlertDialogTrigger>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>{title ?? t('app.confirm.title')}</AlertDialogTitle>
                    <AlertDialogDescription>{description}</AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>{t('app.actions.cancel')}</AlertDialogCancel>
                    <AlertDialogAction variant={destructive ? 'destructive' : 'default'} onClick={onConfirm}>
                        {confirmLabel ?? t('app.confirm.proceed')}
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
