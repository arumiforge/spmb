import { useFormContext } from 'react-hook-form';

import { InputField, SpmbForm, SubmitButton, SwitchField, TextareaField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { TranslationFields } from '../components/TranslationFields';
import type { FormValues } from '../types';
import { questionSchema, questionValues, type QuestionInput } from './schema';

/** Topic: a text box that suggests the topics already there (a new name makes a new topic). */
function TopicField({ topics }: { topics: string[] }) {
    const t = useT();
    const { control } = useFormContext<QuestionInput>();

    return (
        <FormField
            control={control}
            name="topic"
            render={({ field }) => (
                <FormItem>
                    <FormLabel>
                        <span>{t('Situs.qaFieldTopic')}</span>
                        <span aria-hidden="true" className="text-destructive">
                            *
                        </span>
                    </FormLabel>
                    <FormControl>
                        <Input
                            {...field}
                            value={field.value ?? ''}
                            list="topik-list"
                            autoComplete="off"
                            aria-required
                        />
                    </FormControl>
                    <datalist id="topik-list">
                        {topics.map((topic) => (
                            <option key={topic} value={topic} />
                        ))}
                    </datalist>
                    <FormDescription>{t('Situs.qaFieldTopicHelp')}</FormDescription>
                    <FormMessage />
                </FormItem>
            )}
        />
    );
}

/** Add or edit one question inside the dialog of Situs/Admin/TanyaJawab. */
export function QuestionForm({
    values,
    prefill,
    topics,
    locales,
    limits,
    action,
    onDone,
}: {
    values: FormValues | null;
    prefill: { topic: string; question: string };
    topics: string[];
    locales: string[];
    limits: { topic: number; question: number; answer: number };
    action: string;
    onDone: () => void;
}) {
    const t = useT();
    const form = useSpmbForm({
        schema: questionSchema(t, limits, locales),
        defaultValues: questionValues(values, prefill, locales),
    });

    return (
        <SpmbForm form={form} action={action} onSuccess={onDone} className="grid gap-5">
            <TopicField topics={topics} />
            <InputField<QuestionInput>
                name="question"
                label={t('Situs.qaFieldQuestion')}
                description={t('Situs.qaFieldQuestionHelp')}
                required
            />
            <TextareaField<QuestionInput>
                name="answer"
                label={t('Situs.qaFieldAnswer')}
                description={t('Situs.qaFieldAnswerHelp')}
                required
                rows={8}
            />
            <TranslationFields
                locales={locales}
                fields={[
                    { name: 'topic', label: t('Situs.qaFieldTopic') },
                    { name: 'question', label: t('Situs.qaFieldQuestion') },
                    { name: 'answer', label: t('Situs.qaFieldAnswer'), multiline: true, rows: 6 },
                ]}
            />
            <SwitchField<QuestionInput> name="is_published" label={t('Situs.qaFieldPublished')} />
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('App.cancel')}
                </Button>
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('Situs.qaSave')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}
