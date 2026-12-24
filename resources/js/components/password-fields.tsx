import { useForm } from '@inertiajs/react';
import { Button, Field, Input } from '@eduksx/ui';
import type { FormEvent } from 'react';

/** Neues Passwort setzen, zweimal eingegeben. */
export default function PasswordFields({
    url,
    method,
    minimum,
    account,
    submit,
}: {
    url: string;
    method: 'post' | 'put';
    minimum: number;
    account: string;
    submit: string;
}) {
    const form = useForm({ password: '', password_confirmation: '' });
    const send = (event: FormEvent): void => {
        event.preventDefault();
        form.submit(method, url, {
            preserveScroll: true,
            onFinish: () => form.reset(),
        });
    };

    return (
        <form onSubmit={send} className="flex flex-col gap-4" noValidate>
            <input
                type="text"
                name="username"
                autoComplete="username"
                value={account}
                readOnly
                hidden
            />
            <Field
                label="Neues Passwort"
                hint={`Mindestens ${minimum} Zeichen, zum Beispiel vier zufällige Wörter.`}
                error={form.errors.password}
                required
            >
                <Input
                    type="password"
                    autoComplete="new-password"
                    value={form.data.password}
                    onChange={(e) => form.setData('password', e.target.value)}
                />
            </Field>
            <Field label="Passwort wiederholen" required>
                <Input
                    type="password"
                    autoComplete="new-password"
                    value={form.data.password_confirmation}
                    onChange={(e) =>
                        form.setData('password_confirmation', e.target.value)
                    }
                />
            </Field>
            <Button
                type="submit"
                className="self-start"
                loading={form.processing}
            >
                {submit}
            </Button>
        </form>
    );
}
