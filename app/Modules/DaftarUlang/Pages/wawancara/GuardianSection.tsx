import { useId } from 'react';

import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { cn } from '@/lib/utils';

import { formatRupiah, OTHER, parseAmount } from './income';
import type { GuardianAnswers, IncomeMode, IncomeStatus, InterviewGuardian, InterviewTabProps } from './types';

export type Tx = (key: string, replacements?: Array<string | number>) => string;

const selectClass =
    'h-11 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-60 aria-invalid:border-destructive sm:h-9';

interface GuardianSectionProps {
    guardian: InterviewGuardian;
    answers: GuardianAnswers;
    options: InterviewTabProps['options'];
    limits: InterviewTabProps['limits'];
    /** Messages by posted field name (occupation, income_amount, …). */
    errors: Record<string, string>;
    disabled: boolean;
    onChange: (patch: Partial<GuardianAnswers>) => void;
    tx: Tx;
}

function FieldError({ id, message }: { id: string; message?: string }) {
    if (!message) return null;
    return (
        <p id={id} role="alert" className="text-sm text-destructive">
            {message}
        </p>
    );
}

/** One parent or guardian: occupation, education, income (status, then an amount or a band) and dependants. */
export function GuardianSection({
    guardian,
    answers,
    options,
    limits,
    errors,
    disabled,
    onChange,
    tx,
}: GuardianSectionProps) {
    const id = useId();
    const field = (name: string) => `${id}-${name}`;
    const described = (name: string, help?: boolean) =>
        [help ? `${field(name)}-help` : '', errors[name] ? `${field(name)}-error` : ''].filter(Boolean).join(' ') ||
        undefined;
    const relation = tx(`tab.relation.${guardian.relation}`);
    const title = guardian.name || tx('tab.unnamed');
    const amount = parseAmount(answers.incomeAmount);

    return (
        <Card className="gap-4" data-guardian={guardian.relation}>
            <CardHeader className="gap-1">
                <CardTitle className="flex flex-wrap items-center gap-2 text-base">
                    <span>
                        {relation}
                        {guardian.kin ? ` (${guardian.kin})` : ''}: <span className="font-normal">{title}</span>
                    </span>
                    {guardian.alive === false && <Badge variant="outline">{tx('tab.deceased')}</Badge>}
                </CardTitle>
            </CardHeader>
            <CardContent>
                <fieldset disabled={disabled} className="grid gap-4 lg:grid-cols-2">
                    <legend className="sr-only">{`${relation}: ${title}`}</legend>
                    <div className="flex min-w-0 flex-col gap-2">
                        <Label htmlFor={field('occupation')}>{tx('tab.occupation')}</Label>
                        <select
                            id={field('occupation')}
                            className={selectClass}
                            value={answers.occupation}
                            aria-invalid={errors.occupation ? true : undefined}
                            aria-describedby={described('occupation')}
                            onChange={(event) => onChange({ occupation: event.target.value })}
                        >
                            <option value="">{tx('tab.occupationChoose')}</option>
                            {options.occupations.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                            <option value={OTHER}>{tx('tab.occupationOther')}</option>
                        </select>
                        <FieldError id={`${field('occupation')}-error`} message={errors.occupation} />
                        {answers.occupation === OTHER && (
                            <>
                                <Label htmlFor={field('occupation_other')}>{tx('tab.occupationOtherLabel')}</Label>
                                <Input
                                    id={field('occupation_other')}
                                    value={answers.occupationOther}
                                    maxLength={limits.otherMax + 10}
                                    className="h-11 sm:h-9"
                                    aria-invalid={errors.occupation_other ? true : undefined}
                                    aria-describedby={described('occupation_other')}
                                    onChange={(event) => onChange({ occupationOther: event.target.value })}
                                />
                                <FieldError
                                    id={`${field('occupation_other')}-error`}
                                    message={errors.occupation_other}
                                />
                            </>
                        )}
                    </div>

                    <div className="flex min-w-0 flex-col gap-2">
                        <Label htmlFor={field('education')}>{tx('tab.education')}</Label>
                        <select
                            id={field('education')}
                            className={selectClass}
                            value={answers.educationLevelId}
                            aria-invalid={errors.education_level_id ? true : undefined}
                            aria-describedby={described('education_level_id')}
                            onChange={(event) => onChange({ educationLevelId: event.target.value })}
                        >
                            <option value="">{tx('tab.educationChoose')}</option>
                            {options.educationLevels.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                        <FieldError id={`${field('education_level_id')}-error`} message={errors.education_level_id} />
                    </div>

                    <div className="flex min-w-0 flex-col gap-3 lg:col-span-2">
                        <Label id={field('income_status')}>{tx('tab.incomeStatus')}</Label>
                        <RadioGroup
                            aria-labelledby={field('income_status')}
                            aria-describedby={described('income_status')}
                            aria-invalid={errors.income_status ? true : undefined}
                            value={answers.incomeStatus}
                            onValueChange={(value) => onChange({ incomeStatus: value as IncomeStatus })}
                            disabled={disabled}
                            className="grid gap-2 sm:grid-cols-2"
                        >
                            {options.incomeStatuses.map((status) => (
                                <Label
                                    key={status}
                                    htmlFor={field(`status-${status}`)}
                                    className={cn(
                                        'flex min-h-11 cursor-pointer items-center gap-3 rounded-md border px-3 py-2 font-normal',
                                        answers.incomeStatus === status && 'border-primary bg-primary/5',
                                    )}
                                >
                                    <RadioGroupItem id={field(`status-${status}`)} value={status} />
                                    {tx(`tab.incomeStatuses.${status}`)}
                                </Label>
                            ))}
                        </RadioGroup>
                        <FieldError id={`${field('income_status')}-error`} message={errors.income_status} />

                        {answers.incomeStatus === 'known' && (
                            <div className="flex flex-col gap-3 rounded-md border p-3" data-testid="income-known">
                                <Label id={field('income_mode')}>{tx('tab.incomeMode')}</Label>
                                <RadioGroup
                                    aria-labelledby={field('income_mode')}
                                    value={answers.incomeMode}
                                    onValueChange={(value) => onChange({ incomeMode: value as IncomeMode })}
                                    disabled={disabled}
                                    className="flex flex-wrap gap-x-6 gap-y-2"
                                >
                                    {(['amount', 'band'] as const).map((mode) => (
                                        <Label
                                            key={mode}
                                            htmlFor={field(`mode-${mode}`)}
                                            className="flex min-h-11 cursor-pointer items-center gap-2 font-normal sm:min-h-0"
                                        >
                                            <RadioGroupItem id={field(`mode-${mode}`)} value={mode} />
                                            {tx(mode === 'amount' ? 'tab.incomeModeAmount' : 'tab.incomeModeBand')}
                                        </Label>
                                    ))}
                                </RadioGroup>

                                {answers.incomeMode === 'amount' ? (
                                    <div className="flex flex-col gap-2">
                                        <Label htmlFor={field('income_amount')}>{tx('tab.incomeAmount')}</Label>
                                        <Input
                                            id={field('income_amount')}
                                            inputMode="numeric"
                                            autoComplete="off"
                                            value={answers.incomeAmount}
                                            className="h-11 sm:h-9 sm:max-w-xs"
                                            aria-invalid={errors.income_amount ? true : undefined}
                                            aria-describedby={described('income_amount', true)}
                                            onChange={(event) => onChange({ incomeAmount: event.target.value })}
                                        />
                                        <p
                                            id={`${field('income_amount')}-help`}
                                            className="text-sm text-muted-foreground"
                                        >
                                            {amount !== null && amount > 0
                                                ? formatRupiah(amount)
                                                : tx('tab.incomeAmountHelp')}
                                        </p>
                                        <FieldError
                                            id={`${field('income_amount')}-error`}
                                            message={errors.income_amount}
                                        />
                                    </div>
                                ) : (
                                    <div className="flex flex-col gap-2">
                                        <Label htmlFor={field('income_band_id')}>{tx('tab.incomeBand')}</Label>
                                        <select
                                            id={field('income_band_id')}
                                            className={cn(selectClass, 'sm:max-w-xs')}
                                            value={answers.incomeBandId}
                                            aria-invalid={errors.income_band_id ? true : undefined}
                                            aria-describedby={described('income_band_id')}
                                            onChange={(event) => onChange({ incomeBandId: event.target.value })}
                                        >
                                            <option value="">{tx('tab.incomeBandChoose')}</option>
                                            {options.incomeBands.map((option) => (
                                                <option key={option.value} value={option.value}>
                                                    {option.label}
                                                </option>
                                            ))}
                                        </select>
                                        <FieldError
                                            id={`${field('income_band_id')}-error`}
                                            message={errors.income_band_id}
                                        />
                                    </div>
                                )}
                            </div>
                        )}
                    </div>

                    <div className="flex min-w-0 flex-col gap-2">
                        <Label htmlFor={field('dependants')}>{tx('tab.dependants')}</Label>
                        <Input
                            id={field('dependants')}
                            type="number"
                            inputMode="numeric"
                            min={0}
                            max={limits.dependantsMax}
                            value={answers.dependants}
                            className="h-11 sm:h-9 sm:max-w-32"
                            aria-invalid={errors.dependants ? true : undefined}
                            aria-describedby={described('dependants', true)}
                            onChange={(event) => onChange({ dependants: event.target.value })}
                        />
                        <p id={`${field('dependants')}-help`} className="text-sm text-muted-foreground">
                            {tx('tab.dependantsHelp')}
                        </p>
                        <FieldError id={`${field('dependants')}-error`} message={errors.dependants} />
                    </div>
                </fieldset>
            </CardContent>
        </Card>
    );
}
