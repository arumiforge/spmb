import placeholderSvg from '../../../img/art/placeholder.svg?raw';

/** Neutral isometric block shown until a page's own art arrives. */
export { placeholderSvg };

/**
 * Rejects anything that is not a plain SVG document. Only a safety net: art must come from `?raw` imports
 * of files checked by ai/tools/check_assets.py, which already forbids scripts and event handlers.
 */
export function isSafeSvg(svg: string): boolean {
    const text = svg.trim();

    return (
        /^<svg[\s>]/i.test(text) &&
        /<\/svg>$/i.test(text) &&
        !/<(script|foreignObject|iframe|object|embed)\b/i.test(text) &&
        !/\son\w+\s*=/i.test(text) &&
        !/(href|src)\s*=\s*["']?\s*(javascript|data):/i.test(text)
    );
}
