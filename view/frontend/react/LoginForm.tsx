import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface Props {
    action: string;
    register_url: string;
    forgot_url: string;
    status?: string | null;
    labels: Record<'title' | 'email' | 'password' | 'remember' | 'submit' | 'register' | 'forgot', string>;
}

export default function LoginForm({ action, register_url, forgot_url, status, labels }: Props) {
    const form = useForm({ email: '', password: '', remember: false });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(action, { onFinish: () => form.reset('password') });
    };

    return (
        <form method="post" action={action} onSubmit={submit}>
            <h1>{labels.title}</h1>
            {status && <p role="status">{status}</p>}
            <p><label>{labels.email} <input type="email" name="email" autoComplete="username" required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} /></label></p>
            {form.errors.email && <p role="alert">{form.errors.email}</p>}
            <p><label>{labels.password} <input type="password" name="password" autoComplete="current-password" required value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} /></label></p>
            <p><label><input type="checkbox" name="remember" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} /> {labels.remember}</label></p>
            <p><button type="submit" disabled={form.processing}>{labels.submit}</button> <Link href={register_url}>{labels.register}</Link></p>
            <p><Link href={forgot_url}>{labels.forgot}</Link></p>
        </form>
    );
}
