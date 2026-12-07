/**
 * jsdom gaps that Radix needs, for the kit tests only (imported by the test files).
 */
class ResizeObserverStub {
    observe() {}
    unobserve() {}
    disconnect() {}
}

const g = globalThis as Record<string, unknown>;
g.ResizeObserver ??= ResizeObserverStub;

const proto = Element.prototype as unknown as Record<string, unknown>;
proto.hasPointerCapture ??= () => false;
proto.setPointerCapture ??= () => {};
proto.releasePointerCapture ??= () => {};
proto.scrollIntoView ??= () => {};
