import { Link } from '@inertiajs/react';

export default function LoginLink({ url, label }: { url: string; label: string }) {
    return <Link href={url}>{label}</Link>;
}
