import { Eye, EyeOff } from 'lucide-react';
import { useState, type ComponentProps } from 'react';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';

export function PasswordInput(props: Omit<ComponentProps<typeof Input>, 'type'>) {
    const [visible, setVisible] = useState(false);
    const { t } = useTranslation();

    return (
        <div className="relative">
            <Input {...props} type={visible ? 'text' : 'password'} className="pr-10" />
            <button
                type="button"
                onClick={() => setVisible((value) => !value)}
                aria-pressed={visible}
                aria-label={t('auth.show_password')}
                aria-controls={props.id}
                className="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-md text-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
            >
                {visible ? <EyeOff className="size-4" aria-hidden="true" /> : <Eye className="size-4" aria-hidden="true" />}
            </button>
        </div>
    );
}