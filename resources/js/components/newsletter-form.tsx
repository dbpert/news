import { useForm, usePage } from '@inertiajs/react';
import { FormEventHandler, useEffect } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { type SharedData } from '@/types';

interface NewsletterFormProps {
    variant?: 'inline' | 'stacked';
    className?: string;
}

export default function NewsletterForm({ variant = 'inline', className = '' }: NewsletterFormProps) {
    const { flash } = usePage<SharedData>().props;
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
    });

    useEffect(() => {
        if (flash?.success) {
            reset('email');
        }
    }, [flash?.success, reset]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post('/newsletter', { preserveScroll: true });
    };

    const fieldRow = variant === 'inline' ? 'flex flex-col gap-2 sm:flex-row sm:items-start' : 'flex flex-col gap-2';

    return (
        <form onSubmit={submit} className={className} noValidate>
            <div className={fieldRow}>
                <div className="min-w-0 flex-1">
                    <label htmlFor="newsletter-email" className="sr-only">
                        Email address
                    </label>
                    <Input
                        id="newsletter-email"
                        type="email"
                        name="email"
                        autoComplete="email"
                        placeholder="you@example.com"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        required
                        className="border-[var(--wf-border)] bg-[var(--wf-surface)]"
                    />
                    <InputError message={errors.email} className="mt-1" />
                    {flash?.success && <p className="wf-meta mt-1 text-sm text-[var(--wf-accent)]">{flash.success}</p>}
                    {flash?.error && <p className="wf-meta mt-1 text-sm text-red-700">{flash.error}</p>}
                </div>
                <Button
                    type="submit"
                    disabled={processing}
                    className="shrink-0 bg-[var(--wf-ink)] text-[var(--wf-ground)] hover:bg-[var(--wf-accent)]"
                >
                    Subscribe
                </Button>
            </div>
        </form>
    );
}