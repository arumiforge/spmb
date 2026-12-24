// Oxlint plugin with the rules of this repository (.oxlintrc.json, D-267).
const PHYSICAL = /(^|\s|:)-?(ml|mr|pl|pr|left|right|rounded-l|rounded-r|border-l|border-r)-/;

export default {
    meta: { name: 'spmb' },
    rules: {
        // RTL (D-109): logical classes only (ms-/me-/ps-/pe-/start-/end-), never left/right ones.
        'logical-classes': {
            create(context) {
                return {
                    Literal(node) {
                        if (typeof node.value === 'string' && PHYSICAL.test(node.value)) {
                            context.report({
                                node,
                                message:
                                    'Use logical classes (ms-, me-, ps-, pe-, start-, end-, rounded-s, border-s) for RTL (D-109).',
                            });
                        }
                    },
                };
            },
        },
    },
};
