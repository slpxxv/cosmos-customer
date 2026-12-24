import { Private } from '@cosmos';
import { Link } from '@inertiajs/react';

export default function AccountLink({ url, label }: { url: string; label: string }) {
    return (
        <Link href={url}>
            <Private name="customer.name" fallback={label} />
        </Link>
    );
}
