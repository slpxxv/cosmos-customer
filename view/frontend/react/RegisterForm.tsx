import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface Props {
    action: string;
    labels: Record<'title' | 'name' | 'email' | 'password' | 'submit', string>;
}

const FIELDS = [['name', 'text'], ['email', 'email'], ['password', 'password']] as const;

export default function RegisterForm({ action, labels }: Props) {
    const form = useForm({ name: '', email: '', password: '' });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(action);
    };

    return (
        <form method="post" action={action} onSubmit={submit}>
            <h1>{labels.title}</h1>
            {FIELDS.map(([field, type]) => (
                <div key={field}>
                    <p><label>{labels[field]} <input type={type} name={field} required value={form.data[field]} onChange={(e) => form.setData(field, e.target.value)} /></label></p>
                    {form.errors[field] && <p role="alert">{form.errors[field]}</p>}
                </div>
            ))}
            <p><button type="submit" disabled={form.processing}>{labels.submit}</button></p>
        </form>
    );
}
