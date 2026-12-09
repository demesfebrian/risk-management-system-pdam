import { router, useForm } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import { useRef, type FormEvent } from 'react';
import { ConfirmButton } from '@/components/confirm-button';
import { Field } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';
import type { AttachmentsData } from '@/types';

// FR-RR-06: lampiran dapat diunduh siapa pun yang boleh melihat datanya, dan dikelola selama datanya boleh diubah.
export function AttachmentsCard({ attachments }: { attachments: AttachmentsData }) {
    const { t } = useTranslation();
    const input = useRef<HTMLInputElement>(null);
    const form = useForm<{ file: File | null }>({ file: null });

    const upload = (event: FormEvent) => {
        event.preventDefault();
        form.post(attachments.uploadUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                if (input.current) {
                    input.current.value = '';
                }
            },
        });
    };

    return (
        <Card className="gap-0 py-0">
            <CardHeader className="flex items-center border-b py-4">
                <CardTitle className="text-base">{attachments.title}</CardTitle>
                <span className="ml-auto text-sm text-muted-foreground tabular-nums">
                    {attachments.items.length}/{attachments.max}
                </span>
            </CardHeader>

            {attachments.items.length === 0 ? (
                <CardContent className="py-4">
                    <p className="text-sm text-muted-foreground">{t('risks.attachments.empty')}</p>
                </CardContent>
            ) : (
                <ul className="divide-y">
                    {attachments.items.map((item) => (
                        <li key={item.id} className="flex items-start gap-3 px-6 py-3">
                            <FileText className="mt-0.5 size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                            <div className="min-w-0 flex-1">
                                <a href={item.downloadUrl} className="font-medium break-words hover:underline">
                                    {item.name}
                                </a>
                                <p className="text-sm text-muted-foreground">
                                    {item.size} · {item.uploader} · <span className="tabular-nums">{item.at}</span>
                                </p>
                            </div>
                            {item.deleteUrl && (
                                <ConfirmButton
                                    destructive
                                    size="sm"
                                    className="text-destructive"
                                    description={t('risks.attachments.confirm_delete', { name: item.name })}
                                    confirmLabel={t('app.actions.delete')}
                                    onConfirm={() => router.delete(item.deleteUrl as string, { preserveScroll: true })}
                                >
                                    {t('app.actions.delete')}
                                    <span className="sr-only">: {item.name}</span>
                                </ConfirmButton>
                            )}
                        </li>
                    ))}
                </ul>
            )}

            {attachments.canManage && attachments.items.length < attachments.max && (
                <CardContent className="border-t py-4">
                    <form onSubmit={upload} noValidate className="flex flex-wrap items-start gap-2">
                        <Field id="attachment-upload" label={t('risks.attachments.add')} help={attachments.help} error={form.errors.file} className="min-w-60 flex-1">
                            {(aria) => (
                                <Input
                                    {...aria}
                                    ref={input}
                                    type="file"
                                    accept={attachments.accept}
                                    onChange={(event) => form.setData('file', event.target.files?.[0] ?? null)}
                                />
                            )}
                        </Field>
                        <Button type="submit" variant="outline" className="mt-7" disabled={form.processing}>
                            {form.processing && <Spinner aria-hidden="true" />}
                            {form.processing ? t('risks.attachments.uploading') : t('risks.attachments.upload')}
                        </Button>
                    </form>
                </CardContent>
            )}
        </Card>
    );
}
