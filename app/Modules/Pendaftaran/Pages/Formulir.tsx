import { Head, router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import { useDocumentLanguage } from '@/lib/locale';

import { ClassChoiceScreen, type Started } from './components/ClassChoiceScreen';
import { FormSteps } from './components/FormSteps';
import type { FormulirProps } from './components/types';

/**
 * The public registration form (D-240…D-245): the class choice first (or why registration is closed), then the
 * form steps of the draft, autosaved, and "Periksa dan kirim". Phone first; nothing reads `window` while rendering.
 */
export default function Formulir(props: FormulirProps) {
    const t = useT();
    const { locale } = useDocumentLanguage();
    const [started, setStarted] = useState<Started | null>(
        props.form && props.draft ? { form: props.form, draft: props.draft } : null,
    );
    const [expired, setExpired] = useState(props.draftExpired);
    const [expiredMessage, setExpiredMessage] = useState<string | null>(null);
    const [round, setRound] = useState(0);

    const restart = () => {
        setStarted(null);
        setExpired(false);
        setExpiredMessage(null);
        setRound((value) => value + 1);
        router.reload({ only: ['classChoice', 'availability'] });
    };

    return (
        <>
            <Head title={props.title} />
            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6 sm:py-10" data-testid="daftar-page">
                <h1 className="text-2xl font-bold sm:text-3xl">{props.title}</h1>

                {expired && (
                    <div
                        className="flex flex-col gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-950 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-50"
                        role="alert"
                        data-testid="daftar-expired"
                    >
                        <p className="flex items-center gap-2 font-semibold">
                            <Icon name="time-quarter-pass" className="size-5" />
                            {t('Pendaftaran.page.expired.title')}
                        </p>
                        <p className="text-sm" data-testid="daftar-expired-message">
                            {expiredMessage ?? t('Pendaftaran.page.expired.help', { minutes: props.sessionMinutes })}
                        </p>
                        {started && (
                            <Button
                                type="button"
                                className="h-11 self-start"
                                onClick={restart}
                                data-testid="daftar-restart"
                            >
                                <Icon name="refresh" className="size-4" />
                                {t('Pendaftaran.page.expired.restart')}
                            </Button>
                        )}
                    </div>
                )}

                {started && !expired ? (
                    <FormSteps
                        key={started.draft.expires_at}
                        initialForm={started.form}
                        initialDraft={started.draft}
                        classes={props.classChoice.classes}
                        turnstile={props.turnstile}
                        locale={locale}
                        onExpired={(message) => {
                            setExpiredMessage(message ?? null);
                            setExpired(true);
                        }}
                    />
                ) : (
                    !started && (
                        <ClassChoiceScreen
                            key={round}
                            choice={props.classChoice}
                            availability={props.availability}
                            locale={locale}
                            onStarted={(value) => {
                                setExpired(false);
                                setStarted(value);
                            }}
                        />
                    )
                )}

                {started && !expired && (
                    <p className="text-sm text-muted-foreground" data-testid="daftar-session-note">
                        {t('Pendaftaran.page.sessionNote', { minutes: props.sessionMinutes })}
                    </p>
                )}
            </div>
        </>
    );
}

Formulir.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
