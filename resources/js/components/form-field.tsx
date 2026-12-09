import { cn } from 'cn';
import type { ReactNode } from 'react';
import { FieldError } from '@/components/field-error';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { Option } from '@/types';

type FieldProps = {
    id: string;
    label: ReactNode;
    error?: string;
    help?: ReactNode;
    required?: boolean;
    className?: string;
    labelClassName?: string;
    children: (aria: { id: string; 'aria-invalid'?: true; 'aria-describedby'?: string; required?: boolean }) => ReactNode;
};

// Label, bantuan, dan pesan error terhubung ke kontrol lewat aria-describedby.
export function Field({ id, label, error, help, required, className, labelClassName, children }: FieldProps) {
    const describedBy = [help ? `${id}-help` : undefined, error ? `${id}-error` : undefined].filter(Boolean).join(' ') || undefined;

    return (
        <div className={cn('grid content-start gap-2', className)}>
            <Label htmlFor={id} className={labelClassName}>
                {label}
                {required && (
                    <span className="text-destructive" aria-hidden="true">
                        *
                    </span>
                )}
            </Label>
            {children({ id, 'aria-invalid': error ? true : undefined, 'aria-describedby': describedBy, required })}
            {help && (
                <p id={`${id}-help`} className="text-sm text-muted-foreground">
                    {help}
                </p>
            )}
            <FieldError id={`${id}-error`} message={error} />
        </div>
    );
}

type SelectFieldProps = {
    id: string;
    value: string;
    onChange: (value: string) => void;
    options: Option[];
    placeholder: string;
    disabled?: boolean;
    className?: string;
    'aria-invalid'?: true;
    'aria-describedby'?: string;
    required?: boolean;
};

// Radix Select tidak menerima nilai kosong pada item, jadi "belum dipilih" ditampilkan lewat placeholder.
export function SelectField({ id, value, onChange, options, placeholder, disabled, className, ...aria }: SelectFieldProps) {
    return (
        <Select value={value} onValueChange={onChange} disabled={disabled}>
            <SelectTrigger id={id} className={cn('w-full', className)} {...aria}>
                <SelectValue placeholder={placeholder} />
            </SelectTrigger>
            <SelectContent>
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {'— '.repeat(option.depth ?? 0)}
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

export function FormSection({ title, description, required, children, action }: { title: ReactNode; description?: ReactNode; required?: boolean; children: ReactNode; action?: ReactNode }) {
    return (
        <fieldset className="grid gap-4 border-b p-6 last:border-b-0">
            <legend className="sr-only">{title}</legend>
            <div className="flex items-start gap-2">
                <div className="space-y-1">
                    <h2 className="text-base font-semibold" aria-hidden="true">
                        {title}
                        {required && <span className="text-destructive"> *</span>}
                    </h2>
                    {description && <p className="text-sm text-muted-foreground">{description}</p>}
                </div>
                {action && <div className="ml-auto">{action}</div>}
            </div>
            {children}
        </fieldset>
    );
}
