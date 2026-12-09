/**
 * Copyright (c) 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

'use strict';

const TOKEN_TYPE = Object.freeze({
    KEY: 'key',
    STRING: 'string',
    NUMBER: 'number',
    BOOLEAN: 'boolean',
    NULL: 'null',
});
const TOKEN_TYPES = Object.values(TOKEN_TYPE);
const TOKEN_PATTERN = /("(?:[^"\\]|\\.)*")(\s*:)?|\b(true|false)\b|\b(null)\b|-?\b\d+(?:\.\d+)?(?:[eE][+-]?\d+)?\b/g;

class JsonEditor {
    #editors = [];

    constructor() {
        document.querySelectorAll('[data-json-editor]').forEach((container) => {
            this.#initEditor(container);
        });
    }

    #initEditor(container) {
        const source = container.querySelector('[data-json-source]');
        const code = container.querySelector('[data-json-code]');
        const status = container.querySelector('[data-json-status]');
        const formatButton = container.querySelector('[data-json-format]');
        const collapseButton = container.querySelector('[data-json-collapse]');

        if (!source || !code) {
            return;
        }

        const editor = { container, source, code, status, templates: this.#getTokenTemplates(container) };

        this.#renderHighlighted(editor, source.value);
        this.#validateAndUpdateStatus(source.value, status);

        source.addEventListener('input', () => {
            this.#renderHighlighted(editor, source.value);
            this.#validateAndUpdateStatus(source.value, status);
        });

        code.addEventListener('input', () => {
            const raw = code.textContent || '';

            source.value = raw;
            source.dispatchEvent(new Event('change', { bubbles: true }));

            this.#validateAndUpdateStatus(raw, status);
        });

        code.addEventListener('keydown', (event) => {
            if (event.key === 'Tab') {
                event.preventDefault();

                document.execCommand('insertText', false, '  ');
            }
        });

        formatButton?.addEventListener('click', () => {
            this.#format(editor);
        });

        collapseButton?.addEventListener('click', () => {
            this.#minify(editor);
        });

        this.#editors.push(editor);
    }

    #format(editor) {
        const { source, status } = editor;
        const raw = source.value;

        try {
            const parsed = JSON.parse(raw);
            const formatted = JSON.stringify(parsed, null, 2);

            source.value = formatted;
            source.dispatchEvent(new Event('change', { bubbles: true }));

            this.#renderHighlighted(editor, formatted);
            this.#setStatus(status, 'valid');
        } catch (error) {
            this.#setStatus(status, 'invalid', error.message);
        }
    }

    #minify(editor) {
        const { source, status } = editor;
        const raw = source.value;

        try {
            const parsed = JSON.parse(raw);
            const minified = JSON.stringify(parsed);

            source.value = minified;
            source.dispatchEvent(new Event('change', { bubbles: true }));

            this.#renderHighlighted(editor, minified);
            this.#setStatus(status, 'valid');
        } catch (error) {
            this.#setStatus(status, 'invalid', error.message);
        }
    }

    #validateAndUpdateStatus(raw, status) {
        if (!status || raw.trim() === '') {
            this.#setStatus(status, 'empty');

            return;
        }

        try {
            JSON.parse(raw);
            this.#setStatus(status, 'valid');
        } catch (error) {
            this.#setStatus(status, 'invalid', error.message);
        }
    }

    #setStatus(status, state, message) {
        if (!status) {
            return;
        }

        status.className = 'json-editor__status';

        if (state === 'valid') {
            status.classList.add('json-editor__status--valid');
            status.textContent = 'Valid JSON';

            return;
        }

        if (state === 'invalid') {
            status.classList.add('json-editor__status--invalid');
            status.textContent = message || 'Invalid JSON';

            return;
        }

        status.textContent = '';
    }

    #getTokenTemplates(container) {
        const templates = {};

        container.querySelectorAll('template[data-json-token]').forEach((template) => {
            templates[template.dataset.jsonToken] = template.content.firstElementChild;
        });

        const missing = TOKEN_TYPES.filter((type) => !templates[type]);

        if (missing.length) {
            console.error(
                `JSON editor: no <template data-json-token> for ${missing.join(', ')}; these values are not highlighted.`,
            );
        }

        return templates;
    }

    #renderHighlighted({ code, templates }, raw) {
        const fragment = document.createDocumentFragment();
        let lastIndex = 0;

        for (const match of raw.matchAll(TOKEN_PATTERN)) {
            fragment.append(raw.slice(lastIndex, match.index), this.#createToken(match, templates));
            lastIndex = match.index + match[0].length;
        }

        fragment.append(raw.slice(lastIndex));
        code.replaceChildren(fragment);
    }

    #createToken([token, string, colon, boolean, nullValue], templates) {
        const template = templates[this.#getTokenType(string, colon, boolean, nullValue)];

        if (!template) {
            return token;
        }

        const element = template.cloneNode(true);
        element.textContent = token;

        return element;
    }

    #getTokenType(string, colon, boolean, nullValue) {
        if (string !== undefined) {
            return colon ? TOKEN_TYPE.KEY : TOKEN_TYPE.STRING;
        }

        if (boolean !== undefined) {
            return TOKEN_TYPE.BOOLEAN;
        }

        if (nullValue !== undefined) {
            return TOKEN_TYPE.NULL;
        }

        return TOKEN_TYPE.NUMBER;
    }
}
document.addEventListener('DOMContentLoaded', () => {
    new JsonEditor();
});
