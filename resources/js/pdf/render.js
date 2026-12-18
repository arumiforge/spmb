/*
 * Browser PDF engine (D-170, D-195): turns the document HTML that PdfHtml rendered on the server into a pdfmake
 * document definition with html-to-pdfmake, and renders it on the viewer's device.
 *
 * This module imports nothing: pdfmake, html-to-pdfmake and the window are passed in, so the same code runs in the
 * Vite bundle (resources/js/pdf/browser.js) and in the test harness (classic scripts in headless Chrome).
 *
 * Only the CSS subset of resources/pdf/base.css is mapped. html-to-pdfmake reads inline styles only, so the
 * stylesheet rules are rebuilt here as html-to-pdfmake default styles, pdfmake styles (one per class) and table
 * layouts.
 */

export const FONT_NAME = 'DejaVuSans';

const POINTS_PER_MM = 72 / 25.4;

/** Millimetres to PDF points. */
export function mm(value) {
    return Math.round(Number(value) * POINTS_PER_MM * 100) / 100;
}

/** Element defaults that replace html-to-pdfmake's own (mirrors base.css). */
const DEFAULT_STYLES = {
    h1: { fontSize: 16, bold: true, marginBottom: mm(4) },
    h2: { fontSize: 13, bold: true, marginTop: mm(5), marginBottom: mm(3) },
    h3: { fontSize: 11, bold: true, marginTop: mm(4), marginBottom: mm(2) },
    p: { margin: [0, 0, 0, mm(2)] },
    table: { marginBottom: mm(3) },
    th: { bold: true, fillColor: '' },
    a: { color: '', decoration: '' },
};

/** One pdfmake style per class of base.css (html-to-pdfmake copies the class names into `style`). */
const CLASS_STYLES = {
    'html-small': { fontSize: 8 },
    small: { fontSize: 8 },
    muted: { color: '#555555' },
    center: { alignment: 'center' },
    right: { alignment: 'right' },
    bold: { bold: true },
    label: { color: '#333333' },
};

const GRID_LINE = { width: mm(0.3), color: '#444444' };
const GRID_HEADER_FILL = '#eeeeee';
const CELL_PADDING = { x: mm(2), y: mm(1.5) };
const BOX_PADDING = mm(3);

const TABLE_LAYOUTS = {
    spmbGrid: {
        hLineWidth: () => GRID_LINE.width,
        vLineWidth: () => GRID_LINE.width,
        hLineColor: () => GRID_LINE.color,
        vLineColor: () => GRID_LINE.color,
        paddingLeft: () => CELL_PADDING.x,
        paddingRight: () => CELL_PADDING.x,
        paddingTop: () => CELL_PADDING.y,
        paddingBottom: () => CELL_PADDING.y,
    },
    spmbPlain: {
        hLineWidth: () => 0,
        vLineWidth: () => 0,
        paddingLeft: () => CELL_PADDING.x,
        paddingRight: () => CELL_PADDING.x,
        paddingTop: () => CELL_PADDING.y,
        paddingBottom: () => CELL_PADDING.y,
    },
    spmbBox: {
        hLineWidth: () => GRID_LINE.width,
        vLineWidth: () => GRID_LINE.width,
        hLineColor: () => GRID_LINE.color,
        vLineColor: () => GRID_LINE.color,
        paddingLeft: () => BOX_PADDING,
        paddingRight: () => BOX_PADDING,
        paddingTop: () => BOX_PADDING,
        paddingBottom: () => BOX_PADDING,
    },
};

function styles(node) {
    if (!node || typeof node !== 'object' || node.style === undefined) {
        return [];
    }

    return Array.isArray(node.style) ? node.style : [node.style];
}

function hasStyle(node, name) {
    return styles(node).includes(name);
}

function columnCount(row) {
    return row.reduce((count, cell) => count + (cell && typeof cell === 'object' && cell.colSpan ? cell.colSpan : 1), 0);
}

function columnWidths(table) {
    const first = table.body[0] ?? [];
    const widths = [];

    for (const cell of first) {
        const span = cell && typeof cell === 'object' && cell.colSpan ? cell.colSpan : 1;

        for (let i = 0; i < span; i += 1) {
            // `table.fields td.label { width: 35% }`; every other column shares the rest (`table { width: 100% }`).
            widths.push(span === 1 && hasStyle(cell, 'label') ? '35%' : '*');
        }
    }

    return widths.length === columnCount(first) ? widths : first.map(() => '*');
}

function setMargin(node, index, value) {
    const margin = Array.isArray(node.margin) ? [...node.margin] : [0, 0, 0, 0];
    margin[index] = value;
    node.margin = margin;
}

/**
 * Classes whose CSS does not inherit. html-to-pdfmake copies classes to descendants (and not always to the element
 * itself), so markOwnClasses() records them on the element's own node as `spmbOwn`.
 */
const OWN_CLASSES = ['box', 'mt', 'mb', 'page-break'];

/** html-to-pdfmake `customTag` hook. */
function markOwnClasses({ element, ret }) {
    const own = Array.from(element.classList ?? []).filter((name) => OWN_CLASSES.includes(name));

    if (own.length) {
        ret.spmbOwn = own;
    }

    return ret;
}

function needsWidths(table) {
    return !Array.isArray(table.widths) || table.widths.length === 0 || table.widths.every((width) => width === 'auto');
}

/** Applies what pdfmake styles cannot express: table layouts and widths, boxes, margins and page breaks. */
function adapt(node) {
    if (Array.isArray(node)) {
        return node.map(adapt);
    }

    if (!node || typeof node !== 'object') {
        return node;
    }

    const own = node.spmbOwn ?? [];
    delete node.spmbOwn;

    for (const key of ['stack', 'text', 'ul', 'ol', 'columns']) {
        if (Array.isArray(node[key])) {
            node[key] = node[key].map(adapt);
        }
    }

    if (node.table && Array.isArray(node.table.body)) {
        const grid = hasStyle(node, 'grid');

        node.table.body = node.table.body.map((row) => row.map((cell) => {
            const adapted = adapt(cell);

            if (grid && hasStyle(adapted, 'html-th') && adapted.fillColor === undefined) {
                adapted.fillColor = GRID_HEADER_FILL;
            }

            return adapted;
        }));

        if (needsWidths(node.table)) {
            node.table.widths = columnWidths(node.table);
        }

        node.layout = node.layout ?? (grid ? 'spmbGrid' : 'spmbPlain');
    }

    if (own.includes('mt')) {
        setMargin(node, 1, mm(4));
    }

    if (own.includes('mb')) {
        setMargin(node, 3, mm(4));
    }

    if (own.includes('page-break')) {
        node.pageBreak = 'after';
    }

    if (own.includes('box')) {
        // pdfmake has no borders on blocks: a one-cell table draws the `.box` border and padding.
        const { margin, pageBreak, ...content } = node;
        const boxed = { table: { widths: ['*'], body: [[content]] }, layout: 'spmbBox', margin: margin ?? [0, 0, 0, mm(3)] };

        return pageBreak ? { ...boxed, pageBreak } : boxed;
    }

    return node;
}

/** The `<title>` and `<body>` of the complete document HTML. */
export function parseSource(html, win) {
    const parsed = new win.DOMParser().parseFromString(html, 'text/html');

    return { title: (parsed.title || '').trim(), body: parsed.body ? parsed.body.innerHTML : html };
}

/**
 * The pdfmake document definition of the document HTML.
 *
 * @param {string} html complete HTML from PdfHtml
 * @param {{width: number, height: number, landscape: boolean, margins: number[]}} options PdfOptions::toArray()
 * @param {{htmlToPdfmake: Function, window: Window}} deps
 */
export function htmlToPdfDefinition(html, options, { htmlToPdfmake, window }) {
    const { title, body } = parseSource(html, window);
    const [top, right, bottom, left] = options.margins ?? [15, 15, 15, 15];
    const content = htmlToPdfmake(body, {
        window,
        tableAutoSize: true,
        removeExtraBlanks: true,
        defaultStyles: DEFAULT_STYLES,
        customTag: markOwnClasses,
    });

    return {
        info: title ? { title } : {},
        pageSize: { width: mm(options.width), height: mm(options.height) },
        pageOrientation: options.landscape ? 'landscape' : 'portrait',
        // pdfmake order: left, top, right, bottom (PdfOptions: top, right, bottom, left).
        pageMargins: [mm(left), mm(top), mm(right), mm(bottom)],
        defaultStyle: { font: FONT_NAME, fontSize: 10, lineHeight: 1.15, color: '#111111' },
        styles: CLASS_STYLES,
        content: adapt(content),
    };
}

/** A font value is a URL (`https://…`, `/…`) or base64 file data. */
function isUrl(value) {
    return /^(https?:)?\//i.test(value);
}

/**
 * Registers DejaVu Sans with pdfmake. `fonts.files` maps a file name to its base64 data or a URL; `fonts.variants`
 * maps normal, bold, italics and bolditalics to a file name (several variants may share one file).
 */
export function registerFonts(pdfMake, fonts, win) {
    const vfs = {};
    const located = {};

    for (const [file, data] of Object.entries(fonts.files ?? {})) {
        if (isUrl(data)) {
            located[file] = new win.URL(data, win.document.baseURI).href;
        } else {
            vfs[file] = data;
            located[file] = file;
        }
    }

    const family = {};

    for (const [variant, file] of Object.entries(fonts.variants ?? {})) {
        if (located[file] === undefined) {
            throw new Error(`PDF font file missing: ${file}`);
        }

        family[variant] = located[file];
    }

    pdfMake.addVirtualFileSystem(vfs);
    pdfMake.setFonts({ [FONT_NAME]: family });
    pdfMake.addTableLayouts(TABLE_LAYOUTS);
}

/** The pdfmake output document (call `.download(name)`, `.getBase64()`, `.getBlob()` on it). */
export function createPdf(pdfMake, htmlToPdfmake, sourceHtml, options, fonts, win = globalThis.window) {
    registerFonts(pdfMake, fonts, win);

    return pdfMake.createPdf(htmlToPdfDefinition(sourceHtml, options, { htmlToPdfmake, window: win }));
}

/** Renders the document and resolves with the PDF as base64. */
export async function renderPdf(pdfMake, htmlToPdfmake, sourceHtml, options, fonts, win = globalThis.window) {
    return createPdf(pdfMake, htmlToPdfmake, sourceHtml, options, fonts, win).getBase64();
}
