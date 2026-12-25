import type { FormDataType } from '@inertiajs/core';
import { useForm } from '@inertiajs/react';
import { Alert, Button, Dialog } from '@eduksx/ui';
import type { FormEvent, ReactNode } from 'react';
import { useId } from 'react';

type Values = Record<string, string | number | boolean>;

/** Zugriff der Felder auf das Formular. */
export type DialogForm<T extends Values> = {
    data: T;
    errors: Partial<Record<string, string>>;
    set: <K extends keyof T>(key: K, value: T[K]) => void;
};

/**
 * Dialog zum Anlegen (`id` fehlt) oder Ändern eines Eintrags. Er schliesst erst, wenn der Server gespeichert hat; Fehler
 * stehen bei den Feldern. `lock_version` verhindert, dass Änderungen anderer Personen verloren gehen.
 */
export default function FormDialog<T extends Values>({
    title,
    description,
    url,
    id,
    initial,
    onClose,
    saveLabel = 'Speichern',
    transform,
    children,
}: {
    title: string;
    description?: string;
    url: string;
    id?: string;
    initial: T;
    onClose: () => void;
    saveLabel?: string;
    /** Form der gesendeten Daten, wenn sie von den Feldern abweicht */
    transform?: (data: T) => FormDataType<object>;
    children: (form: DialogForm<T>) => ReactNode;
}) {
    const formId = useId();
    const form = useForm<Values>(initial);
    const errors: Partial<Record<string, string>> = form.errors;
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        if (transform) {
            form.transform((data) => transform(data as T));
        }
        form.submit(id ? 'put' : 'post', id ? `${url}/${id}` : url, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <Dialog
            open
            onOpenChange={(open) => (open ? undefined : onClose())}
            title={title}
            description={description}
            size="lg"
            footer={
                <>
                    <Button variant="outline" onClick={onClose}>
                        Abbrechen
                    </Button>
                    <Button
                        type="submit"
                        form={formId}
                        loading={form.processing}
                    >
                        {saveLabel}
                    </Button>
                </>
            }
        >
            <form
                id={formId}
                onSubmit={submit}
                className="flex flex-col gap-4"
                noValidate
            >
                {errors.lock_version ? (
                    <Alert variant="destructive" announce>
                        {errors.lock_version}
                    </Alert>
                ) : null}
                {children({
                    data: form.data as T,
                    errors,
                    set: (key, value) => form.setData(key as string, value),
                })}
            </form>
        </Dialog>
    );
}
