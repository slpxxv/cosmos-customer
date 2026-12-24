import { router } from '@inertiajs/react';

interface Props {
    name: string;
    email: string;
    group: string;
    logout_url: string;
    labels: Record<'title' | 'email' | 'group' | 'logout', string>;
}

export default function Account({ name, email, group, logout_url, labels }: Props) {
    return (
        <>
            <h1>{labels.title}</h1>
            <p>{name}</p>
            <p>{labels.email}: {email}</p>
            <p>{labels.group}: {group}</p>
            <button type="button" onClick={() => router.post(logout_url)}>{labels.logout}</button>
        </>
    );
}
