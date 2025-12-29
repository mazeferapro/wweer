const getToolbarCategories = ({ markdownMode }) => [
    {
        name: 'Headings',
        includeInBubbleMenu: false,
        buttons: [
            ...[1, 2, 3, 4, 5, 6].map((level) => ({
                name: `Heading ${level}`,
                key: 'heading',
                icon: ['fas', `fa-${level}`],
                args: [{ level }],
            })),
        ],
    },
    {
        name: 'Formatting',
        buttons: [
            {
                name: 'Bold',
                icon: ['fas', 'fa-bold'],
                shortcut: 'B',
            },
            {
                name: 'Italic',
                icon: ['fas', 'fa-italic'],
                shortcut: 'I',
            },
            {
                name: 'Underline',
                disabled: markdownMode,
                icon: ['fas', 'fa-underline'],
                shortcut: 'U',
            },
            {
                name: 'Strikethrough',
                disabled: markdownMode,
                key: 'strike',
                icon: ['fas', 'fa-strikethrough'],
            },
            {
                name: 'Code',
                icon: ['fas', 'fa-terminal'],
                shortcut: 'E',
            },
        ],
    },
    {
        name: 'Blocks',
        includeInBubbleMenu: false,
        buttons: [
            {
                name: 'Blockquote',
                key: 'blockquote',
                icon: ['fas', 'fa-quote-right'],
            },
            {
                name: 'Code block',
                key: 'codeBlock',
                icon: ['fas', 'fa-code'],
            },
            {
                name: 'Horizontal rule',
                commands: ['setHorizontalRule'],
                icon: ['fas', 'fa-left-right'],
            },
        ],
    },
    {
        name: 'Utils',
        buttons: [
            {
                name: 'Link',
                icon: ['fas', 'fa-link'],
                component: 'TextEditorToolbarLinkButton',
            },
            {
                name: 'Image',
                icon: ['fas', 'fa-image'],
                component: 'TextEditorToolbarImageButton',
            },
        ],
    },
    {
        name: 'Lists',
        includeInBubbleMenu: false,
        buttons: [
            {
                name: 'Unordered list',
                key: 'bulletList',
                icon: ['fas', 'fa-list-ul'],
            },
            {
                name: 'Ordered list',
                key: 'orderedList',
                icon: ['fas', 'fa-list-ol'],
            },
        ],
    },
    {
        name: 'Style',
        includeInBubbleMenu: false,
        buttons: [
            {
                name: 'Color',
                disabled: markdownMode,
                component: 'TextEditorToolbarColorButton',
            },
            {
                name: 'Unset color',
                disabled: markdownMode,
                commands: ['unsetColor'],
                icon: ['fas', 'fa-droplet-slash'],
            },
            {
                name: 'Clear formatting',
                commands: ['clearNodes', 'unsetAllMarks'],
                key: 'clear',
                icon: ['fas', 'fa-remove-format'],
            },
        ],
    },
    {
        name: 'Alignment',
        includeInBubbleMenu: false,
        buttons: [
            ...['left', 'center', 'right', 'justify'].map((alignment) => ({
                name: `Align ${alignment}`,
                disabled: markdownMode,
                key: 'textAlign',
                commands: ['setTextAlign'],
                icon: ['fas', `fa-align-${alignment}`],
                args: [alignment],
                isActiveArgs: [{ textAlign: alignment }],
            })),
        ],
    },
    {
        name: 'History',
        includeInBubbleMenu: false,
        buttons: [
            {
                name: 'Undo',
                commands: ['undo'],
                key: 'undo',
                shortcut: 'Z',
                icon: ['fas', 'fa-rotate-left'],
                condition: true,
            },
            {
                name: 'Redo',
                commands: ['redo'],
                key: 'redo',
                shortcut: 'Y',
                icon: ['fas', 'fa-rotate-right'],
                condition: true,
            },
        ],
    },
];

export default getToolbarCategories;
