import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import type { SharedProps, Translations } from '@/types';

type Params = Record<string, string | number>;

function lookup(source: Translations, key: string): string | undefined {
    const value = key.split('.').reduce<unknown>((node, part) => (node && typeof node === 'object' ? (node as Record<string, unknown>)[part] : undefined), source);
    return typeof value === 'string' ? value : undefined;
}

function replace(line: string, params: Params): string {
    return Object.entries(params).reduce((text, [name, value]) => text.replaceAll(`:${name}`, String(value)), line);
}

// Membaca file lang Laravel yang dikirim server, dengan placeholder :nama dan bentuk tunggal|jamak seperti trans_choice.
export function useTranslation() {
    const { translations, pageTranslations } = usePage<SharedProps>().props;

    const t = useCallback(
        (key: string, params: Params = {}): string => {
            const line = lookup(pageTranslations ?? {}, key) ?? lookup(translations, key);
            return line === undefined ? key : replace(line, params);
        },
        [translations, pageTranslations],
    );

    const choice = useCallback(
        (key: string, count: number, params: Params = {}): string => {
            const forms = t(key, { count, ...params }).split('|');
            return forms.length > 1 && count !== 1 ? forms[1] : forms[0];
        },
        [t],
    );

    return { t, choice };
}