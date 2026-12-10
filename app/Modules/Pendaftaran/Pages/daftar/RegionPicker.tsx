import { useCallback, useEffect, useRef, useState } from 'react';
import { useFormContext, useFormState, useWatch } from 'react-hook-form';

import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { getJson, withQuery } from './http';
import { selectClass, shownLevels } from './region';
import type { FormValues } from './schema';
import { REGION_LEVELS, regionCode, type RegionLevel } from './steps';
import type { DaftarFields } from './types';

export interface Region {
    code: string;
    name: string;
    level?: string;
}

type ListState = { status: 'ok'; items: Region[] } | { status: 'failed' };

/**
 * Cascading province → regency → district → village selects from the national region list (D-111). Each choice
 * sets the code field (`province_code`, …) and the name field (`province`, …) and empties the levels below it.
 */
export function RegionPicker({ url, fields }: { url: string; fields: DaftarFields }) {
    const t = useT();
    const { control, setValue } = useFormContext<FormValues>();
    const codes = useWatch({ control, name: REGION_LEVELS.map(regionCode) }) as (string | undefined)[];
    const { errors } = useFormState({ control, name: REGION_LEVELS.map(regionCode) });
    const [lists, setLists] = useState<Record<string, ListState>>({});
    const pending = useRef(new Set<string>());
    const levels = shownLevels(fields);

    const load = useCallback(
        (parent: string) => {
            if (pending.current.has(parent)) {
                return;
            }
            pending.current.add(parent);
            const fail = () => {
                pending.current.delete(parent);
                setLists((current) => ({ ...current, [parent]: { status: 'failed' } }));
            };
            getJson<Region[]>(parent === '' ? url : withQuery(url, 'induk', parent))
                .then((result) => {
                    if (!result.ok || !Array.isArray(result.data)) {
                        fail();

                        return;
                    }
                    const items = result.data.map((item) => ({ code: String(item.code), name: String(item.name) }));
                    setLists((current) => ({ ...current, [parent]: { status: 'ok', items } }));
                })
                .catch(fail);
        },
        [url],
    );

    const codeKey = codes.map((code) => code ?? '').join('|');
    useEffect(() => {
        const current = codeKey.split('|');
        load('');
        levels.forEach((_level, index) => {
            const parent = index === 0 ? '' : (current[index - 1] ?? '');
            if (index > 0 && parent !== '') {
                load(parent);
            }
        });
    }, [codeKey, levels.length, load]); // eslint-disable-line react-hooks/exhaustive-deps -- levels is derived from fields, which never change

    const choose = (index: number, code: string, items: Region[]) => {
        const level = levels[index] as RegionLevel;
        const picked = items.find((item) => item.code === code);
        setValue(regionCode(level), picked ? code : '', { shouldDirty: true });
        setValue(level, picked?.name ?? '', { shouldDirty: true });
        for (const lower of REGION_LEVELS.slice(index + 1)) {
            setValue(regionCode(lower), '', { shouldDirty: true });
            setValue(lower, '', { shouldDirty: true });
        }
    };

    return (
        <>
            {levels.map((level, index) => {
                const label = t(`Daftar.fields.${level}`);
                const parentLevel = index > 0 ? levels[index - 1] : undefined;
                const parentCode = index === 0 ? '' : (codes[index - 1] ?? '');
                const waiting = index > 0 && parentCode === '';
                const list = waiting ? undefined : lists[parentCode];
                const loading = !waiting && list === undefined;
                const failed = list?.status === 'failed';
                const items = list?.status === 'ok' ? list.items : [];
                const value = codes[index] ?? '';
                const codeError = errors[regionCode(level)]?.message;
                const required = fields[level] === 'required';

                return (
                    <FormField
                        key={level}
                        control={control}
                        name={level}
                        render={() => (
                            <FormItem>
                                <FormLabel>
                                    <span>{label}</span>
                                    {required && (
                                        <span aria-hidden="true" className="text-destructive">
                                            *
                                        </span>
                                    )}
                                </FormLabel>
                                <FormControl>
                                    <select
                                        name={regionCode(level)}
                                        className={selectClass}
                                        value={items.some((item) => item.code === value) ? value : ''}
                                        disabled={waiting || loading || failed}
                                        aria-required={required || undefined}
                                        aria-busy={loading || undefined}
                                        onChange={(event) => choose(index, event.target.value, items)}
                                    >
                                        <option value="">
                                            {waiting && parentLevel
                                                ? t('Daftar.region.first', [
                                                      t(`Daftar.fields.${parentLevel}`).toLocaleLowerCase(),
                                                  ])
                                                : loading
                                                  ? t('Daftar.region.loading')
                                                  : t('Daftar.region.choose', [label.toLocaleLowerCase()])}
                                        </option>
                                        {items.map((item) => (
                                            <option key={item.code} value={item.code}>
                                                {item.name}
                                            </option>
                                        ))}
                                    </select>
                                </FormControl>
                                {failed && (
                                    <FormDescription className="flex items-start gap-1.5 text-destructive">
                                        <Icon name="alert-circle" className="mt-0.5 size-4" />
                                        {t('Daftar.region.failed')}
                                    </FormDescription>
                                )}
                                <FormMessage />
                                {codeError && <p className="text-sm text-destructive">{String(codeError)}</p>}
                            </FormItem>
                        )}
                    />
                );
            })}
        </>
    );
}
