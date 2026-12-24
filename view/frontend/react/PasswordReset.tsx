import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface Props {
    action: string;
    token: string;
    email: string;
    labels: Record<'title' | 'email' | 'password' | 'confirmation' | 'submit', string>;
}

export default function PasswordReset({ action, token, email, labels }: Props) {
    const form = useForm({ token, email, password: '', password_confirmation: '' });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(action);
    };
    const field = (name: 'email' | 'password' | 'password_confirmation', label: string, type: string, autoComplete: string) => (
        <p><label>{label} <input type={type} name={name} autoComplete={autoComplete} required value={form.data[name]} onChange={(e) => form.setData(name, e.target.value)} /></label></p>
    );

    return (
        <form method="post" action={action} onSubmit={submit}>
            <h1>{labels.title}</h1>
            {field('email', labels.email, 'email', 'username')}
            {form.errors.email && <p role="alert">{form.errors.email}</p>}
            {field('password', labels.password, 'password', 'new-password')}
            {field('password_confirmation', labels.confirmation, 'password', 'new-password')}
            {form.errors.password && <p role="alert">{form.errors.password}</p>}
            <p><button type="submit" disabled={form.processing}>{labels.submit}</button></p>
        </form>
    );
}
