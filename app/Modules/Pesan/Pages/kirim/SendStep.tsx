import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { useT } from '@/lib/i18n';

export type When = 'sekarang' | 'nanti';

/** Step 4: send now (in small groups from now on) or at a chosen date and time in the school's time zone. */
export function SendStep({
    when,
    at,
    min,
    timezone,
    error,
    onWhen,
    onAt,
}: {
    when: When;
    at: string;
    min: string;
    timezone: string;
    error?: string;
    onWhen: (when: When) => void;
    onAt: (at: string) => void;
}) {
    const t = useT();

    return (
        <fieldset className="flex flex-col gap-4">
            <legend className="sr-only">{t('Pesan.sendTitle')}</legend>
            <RadioGroup value={when} onValueChange={(next) => onWhen(next as When)} className="flex flex-col gap-3">
                <Label htmlFor="waktu-sekarang" className="flex cursor-pointer items-start gap-3 font-normal">
                    <RadioGroupItem id="waktu-sekarang" value="sekarang" className="mt-0.5" />
                    <span className="flex flex-col gap-0.5">
                        <span className="font-medium">{t('Pesan.sendNow')}</span>
                        <span className="text-sm text-muted-foreground">{t('Pesan.sendNowHelp')}</span>
                    </span>
                </Label>
                <Label htmlFor="waktu-nanti" className="flex cursor-pointer items-start gap-3 font-normal">
                    <RadioGroupItem id="waktu-nanti" value="nanti" className="mt-0.5" />
                    <span className="flex flex-col gap-0.5">
                        <span className="font-medium">{t('Pesan.sendLater')}</span>
                        <span className="text-sm text-muted-foreground">{t('Pesan.sendLaterHelp', [timezone])}</span>
                    </span>
                </Label>
            </RadioGroup>
            {when === 'nanti' && (
                <div className="flex w-full flex-col gap-2 sm:w-72">
                    <Label htmlFor="jadwal">{t('Pesan.sendAt')}</Label>
                    <Input
                        id="jadwal"
                        type="datetime-local"
                        value={at}
                        min={min}
                        onChange={(event) => onAt(event.target.value)}
                        aria-invalid={error ? true : undefined}
                        aria-describedby={error ? 'jadwal-error' : undefined}
                    />
                </div>
            )}
            {error && (
                <p id="jadwal-error" className="text-sm text-destructive" role="alert">
                    {error}
                </p>
            )}
        </fieldset>
    );
}
