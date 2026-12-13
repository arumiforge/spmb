import {
    closestCenter,
    DndContext,
    KeyboardSensor,
    PointerSensor,
    useSensor,
    useSensors,
    type Announcements,
    type DragEndEvent,
    type UniqueIdentifier,
} from '@dnd-kit/core';
import {
    arrayMove,
    SortableContext,
    sortableKeyboardCoordinates,
    useSortable,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { useState, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';

/** Texts of the kit in plain Indonesian; `{label}`, `{position}` and `{total}` are filled in. */
export const sortableDefaults = {
    handle: 'Seret untuk mengurutkan: {label}',
    moveUp: 'Pindah ke atas: {label}',
    moveDown: 'Pindah ke bawah: {label}',
    instructions:
        'Untuk memindahkan, tekan Spasi atau Enter, pindahkan dengan panah atas atau bawah, lalu tekan Spasi atau Enter lagi. Tekan Esc untuk batal.',
    picked: '{label} diangkat, di urutan {position} dari {total}.',
    moved: '{label} sekarang di urutan {position} dari {total}.',
    dropped: '{label} diletakkan di urutan {position} dari {total}.',
    cancelled: 'Batal. {label} kembali ke tempat semula.',
};

export type SortableListTexts = typeof sortableDefaults;

function fill(text: string, values: Record<string, string | number>): string {
    return text.replace(/\{(\w+)\}/g, (match, key: string) => (key in values ? String(values[key]) : match));
}

/** What each row gets besides its item: the drag handle and the move buttons, placed where the row wants them. */
export interface SortableControls {
    /** Drag handle (pointer, touch and keyboard); null while the list has fewer than two items. */
    handle: ReactNode;
    /** "Pindah ke atas" and "Pindah ke bawah" buttons; null while the list has fewer than two items. */
    moveButtons: ReactNode;
    index: number;
    dragging: boolean;
}

export interface SortableListProps<T> {
    items: readonly T[];
    getId: (item: T) => UniqueIdentifier;
    /** Name of an item for the buttons and the screen reader messages. */
    getLabel: (item: T) => string;
    /** Called once per change with every id in the new order (and the items in that order). */
    onReorder: (ids: UniqueIdentifier[], items: T[]) => void;
    children: (item: T, controls: SortableControls) => ReactNode;
    /** Accessible name of the list. */
    label: string;
    as?: 'ol' | 'ul';
    className?: string;
    itemClassName?: string;
    /** Turns sorting off (e.g. while the new order is being saved). */
    disabled?: boolean;
    texts?: Partial<SortableListTexts>;
}

/**
 * A list the user can put in order (dnd-kit): drag the handle with a mouse or finger, or focus it and use
 * Space and the arrow keys; the "Pindah ke atas/bawah" buttons do the same in one tap. The new order shows at
 * once and `onReorder` gets every id in that order, so the page can save it in one request; fresh `items`
 * from the server replace the local order.
 */
export function SortableList<T>({
    items,
    getId,
    getLabel,
    onReorder,
    children,
    label,
    as: List = 'ol',
    className,
    itemClassName,
    disabled = false,
    texts,
}: SortableListProps<T>) {
    const text = { ...sortableDefaults, ...texts };
    const say = (key: keyof SortableListTexts, values: Record<string, string | number>) => fill(text[key], values);

    // The order shown: the server's until the user moves something, then the local one until new items come.
    const [state, setState] = useState({ source: items, local: [...items] });
    if (state.source !== items) {
        setState({ source: items, local: [...items] });
    }
    const local = state.source === items ? state.local : [...items];

    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 4 } }),
        useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
    );

    const ids = local.map(getId);
    const total = local.length;
    const sortable = total > 1 && !disabled;
    const find = (id: UniqueIdentifier) => ids.indexOf(id);
    const name = (id: UniqueIdentifier) => {
        const item = local[find(id)];
        return item === undefined ? '' : getLabel(item);
    };

    const apply = (from: number, to: number) => {
        if (from === to || from < 0 || to < 0 || from >= total || to >= total) {
            return;
        }
        const next = arrayMove(local, from, to);
        setState({ source: items, local: next });
        onReorder(next.map(getId), next);
    };

    const onDragEnd = ({ active, over }: DragEndEvent) => {
        if (over) {
            apply(find(active.id), find(over.id));
        }
    };

    const announcements: Announcements = {
        onDragStart: ({ active }) => say('picked', { label: name(active.id), position: find(active.id) + 1, total }),
        onDragOver: ({ active, over }) =>
            over ? say('moved', { label: name(active.id), position: find(over.id) + 1, total }) : undefined,
        onDragEnd: ({ active, over }) =>
            over ? say('dropped', { label: name(active.id), position: find(over.id) + 1, total }) : undefined,
        onDragCancel: ({ active }) => say('cancelled', { label: name(active.id) }),
    };

    return (
        <DndContext
            sensors={sensors}
            collisionDetection={closestCenter}
            onDragEnd={onDragEnd}
            accessibility={{ announcements, screenReaderInstructions: { draggable: text.instructions } }}
        >
            <SortableContext items={ids} strategy={verticalListSortingStrategy} disabled={!sortable}>
                <List aria-label={label} className={className}>
                    {local.map((item, index) => (
                        <SortableRow
                            key={getId(item)}
                            id={getId(item)}
                            label={getLabel(item)}
                            index={index}
                            total={total}
                            sortable={sortable}
                            texts={text}
                            className={itemClassName}
                            onMove={(to) => apply(index, to)}
                        >
                            {(controls) => children(item, controls)}
                        </SortableRow>
                    ))}
                </List>
            </SortableContext>
        </DndContext>
    );
}

function SortableRow({
    id,
    label,
    index,
    total,
    sortable,
    texts,
    className,
    onMove,
    children,
}: {
    id: UniqueIdentifier;
    label: string;
    index: number;
    total: number;
    sortable: boolean;
    texts: SortableListTexts;
    className?: string;
    onMove: (to: number) => void;
    children: (controls: SortableControls) => ReactNode;
}) {
    const { attributes, listeners, setNodeRef, setActivatorNodeRef, transform, transition, isDragging } = useSortable({
        id,
        disabled: !sortable,
    });
    const named = (text: string) => fill(text, { label });
    const shown = total > 1;

    const handle = shown ? (
        <button
            type="button"
            ref={setActivatorNodeRef}
            {...attributes}
            {...listeners}
            disabled={!sortable}
            aria-label={named(texts.handle)}
            data-sortable-handle=""
            className="inline-flex size-8 shrink-0 cursor-grab touch-none items-center justify-center rounded-md text-muted-foreground outline-none hover:bg-accent hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 active:cursor-grabbing disabled:cursor-default disabled:opacity-50"
        >
            <Icon name="drag-04" />
        </button>
    ) : null;

    const moveButtons = shown ? (
        <span className="inline-flex shrink-0 gap-1">
            <Button
                type="button"
                variant="ghost"
                size="icon-sm"
                disabled={!sortable || index === 0}
                aria-label={named(texts.moveUp)}
                title={named(texts.moveUp)}
                onClick={() => onMove(index - 1)}
            >
                <Icon name="arrow-up-01-round" />
            </Button>
            <Button
                type="button"
                variant="ghost"
                size="icon-sm"
                disabled={!sortable || index === total - 1}
                aria-label={named(texts.moveDown)}
                title={named(texts.moveDown)}
                onClick={() => onMove(index + 1)}
            >
                <Icon name="arrow-down-01-round" />
            </Button>
        </span>
    ) : null;

    return (
        <li
            ref={setNodeRef}
            style={{ transform: CSS.Translate.toString(transform), transition }}
            data-dragging={isDragging || undefined}
            className={cn('relative bg-card', isDragging && 'z-10 rounded-md shadow-lg ring-1 ring-border', className)}
        >
            {children({ handle, moveButtons, index, dragging: isDragging })}
        </li>
    );
}
