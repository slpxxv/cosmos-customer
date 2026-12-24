import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface Props {
    action: string;
    status?: string | null;
    labels: Record<'title' | 'email' | 'submit', string>;
}

export default function PasswordRequest({ action, status, labels }: Props) {
    const form = useForm({ email: '' });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(action);
    };

    return (
        <form method="post" action={action} onSubmit={submit}>
            <h1>{labels.title}</h1>
            {status && <p role="status">{status}</p>}
            <p><label>{labels.email} <input type="email" name="email" autoComplete="username" required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} /></label></p>
            {form.errors.email && <p role="alert">{form.errors.email}</p>}
            <p><button type="submit" disabled={form.processing}>{labels.submit}</button></p>
        </form>
    );
}
