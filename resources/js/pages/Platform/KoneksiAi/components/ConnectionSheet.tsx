import { useWatch } from 'react-hook-form';

import { InputField, SelectField, SpmbForm, SubmitButton, SwitchField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { useT } from '@/lib/i18n';

import { connectionDefaults, connectionPayload, connectionSchema, needsBaseUrl, needsKey } from '../connection-form';
import type { AiConnectionRow, AiProviderOption } from '../types';

interface ConnectionSheetProps {
    /** The connection to change, or null for a new one. */
    connection: AiConnectionRow | null;
    providers: AiProviderOption[];
    storeAction: string;
    onClose: () => void;
}

/** Side panel to add or change one connection. Mount it with a `key` per connection, so it starts with fresh values. */
export function ConnectionSheet({ connection, providers, storeAction, onClose }: ConnectionSheetProps) {
    const t = useT();
    const form = useSpmbForm({
        schema: connectionSchema(t, providers, connection),
        defaultValues: connectionDefaults(connection),
    });
    const [provider, baseUrl] = useWatch({ control: form.control, name: ['provider', 'base_url'] });
    const keyNeeded = needsKey(providers, connection, { provider, base_url: baseUrl });

    return (
        <Sheet open onOpenChange={(open) => !open && onClose()}>
            <SheetContent className="w-full gap-0 sm:max-w-lg" closeLabel={t('PlatformAi.form.cancel')}>
                <SheetHeader className="border-b pe-12">
                    <SheetTitle>
                        {connection ? t('PlatformAi.form.editTitle', [connection.name]) : t('PlatformAi.form.addTitle')}
                    </SheetTitle>
                    <SheetDescription>{t('PlatformAi.form.description')}</SheetDescription>
                </SheetHeader>
                <SpmbForm
                    form={form}
                    action={connection ? connection.actions.update : storeAction}
                    method={connection ? 'put' : 'post'}
                    transform={(values) => connectionPayload(values, providers)}
                    onSuccess={onClose}
                    autoComplete="off"
                    className="flex min-h-0 flex-1 flex-col"
                >
                    <div className="grid min-h-0 flex-1 content-start gap-5 overflow-y-auto p-4">
                        <InputField
                            name="name"
                            label={t('PlatformAi.form.name')}
                            description={t('PlatformAi.form.nameHint')}
                            required
                        />
                        <SelectField
                            name="provider"
                            label={t('PlatformAi.form.provider')}
                            options={providers.map(({ value, label }) => ({ value, label }))}
                            required
                        />
                        {needsBaseUrl(providers, provider) && (
                            <InputField
                                name="base_url"
                                type="url"
                                inputMode="url"
                                label={t('PlatformAi.form.baseUrl')}
                                description={t('PlatformAi.form.baseUrlHint')}
                                required
                            />
                        )}
                        <InputField
                            name="model"
                            label={t('PlatformAi.form.model')}
                            description={t('PlatformAi.form.modelHint')}
                            required
                        />
                        <InputField
                            name="api_key"
                            type="password"
                            autoComplete="new-password"
                            label={t('PlatformAi.form.key')}
                            placeholder={connection && !keyNeeded ? t('PlatformAi.form.keyPlaceholder') : undefined}
                            description={t(
                                `PlatformAi.form.${!connection?.keyStored ? 'keyHint' : keyNeeded ? 'keyAgain' : 'keyKeep'}`,
                            )}
                            required={keyNeeded}
                        />
                        <div className="grid items-start gap-5 sm:grid-cols-2">
                            <InputField
                                name="timeout_seconds"
                                inputMode="numeric"
                                label={t('PlatformAi.form.timeout')}
                                description={t('PlatformAi.form.timeoutHint')}
                                required
                            />
                            <InputField
                                name="temperature"
                                inputMode="decimal"
                                label={t('PlatformAi.form.temperature')}
                                description={t('PlatformAi.form.temperatureHint')}
                            />
                        </div>
                        <InputField
                            name="max_tokens"
                            inputMode="numeric"
                            label={t('PlatformAi.form.maxTokens')}
                            description={t('PlatformAi.form.maxTokensHint')}
                            required
                        />
                        <SwitchField
                            name="is_active"
                            label={t('PlatformAi.form.active')}
                            description={t('PlatformAi.form.activeHint')}
                        />
                    </div>
                    <SheetFooter className="flex-row justify-end border-t">
                        <Button type="button" variant="outline" onClick={onClose}>
                            {t('PlatformAi.form.cancel')}
                        </Button>
                        <SubmitButton>{t('PlatformAi.form.save')}</SubmitButton>
                    </SheetFooter>
                </SpmbForm>
            </SheetContent>
        </Sheet>
    );
}
