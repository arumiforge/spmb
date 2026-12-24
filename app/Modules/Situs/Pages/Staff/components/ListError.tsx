import { useFormContext } from 'react-hook-form';

/** The server's message about a whole list (too many rows, a repeated row). */
export function ListError({ name }: { name: string }) {
    const { errors } = useFormContext().formState;
    const message = errors[name]?.message;

    return typeof message === 'string' && message !== '' ? (
        <p role="alert" className="text-sm text-destructive">
            {message}
        </p>
    ) : null;
}
