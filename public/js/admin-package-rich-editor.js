document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('.package-builder');
    const editorRoot = form?.querySelector('[data-rich-editor]');
    if (!form || !editorRoot) return;

    const editor = editorRoot.querySelector('[data-rich-content]');
    const source = form.querySelector('[data-rich-editor-source]');
    const count = editorRoot.querySelector('[data-rich-count]');
    let savedRange = null;

    const saveSelection = () => {
        const selection = window.getSelection();
        if (selection?.rangeCount && editor.contains(selection.anchorNode)) {
            savedRange = selection.getRangeAt(0).cloneRange();
        }
    };
    const restoreSelection = () => {
        editor.focus();
        if (!savedRange) return;
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(savedRange);
    };
    const sync = () => {
        source.value = editor.innerHTML;
        const words = editor.innerText.trim().split(/\s+/).filter(Boolean).length;
        count.textContent = `${words} ${words === 1 ? 'word' : 'words'} · ${source.value.length}/30000 characters`;
        source.dispatchEvent(new Event('input', { bubbles: true }));
        source.dispatchEvent(new Event('change', { bubbles: true }));
    };

    editor.addEventListener('keyup', saveSelection);
    editor.addEventListener('mouseup', saveSelection);
    editor.addEventListener('input', () => { saveSelection(); sync(); });
    document.addEventListener('selectionchange', saveSelection);

    editorRoot.querySelectorAll('[data-rich-command]').forEach(button => {
        button.addEventListener('mousedown', event => event.preventDefault());
        button.addEventListener('click', () => {
            restoreSelection();
            document.execCommand('styleWithCSS', false, true);
            document.execCommand(button.dataset.richCommand, false, null);
            sync();
            saveSelection();
        });
    });

    const formatSelect = editorRoot.querySelector('[data-rich-format]');
    formatSelect?.addEventListener('change', () => {
        restoreSelection();
        document.execCommand('formatBlock', false, `<${formatSelect.value}>`);
        sync();
        saveSelection();
    });

    const fontSelect = editorRoot.querySelector('[data-rich-font]');
    fontSelect?.addEventListener('change', () => {
        restoreSelection();
        document.execCommand('styleWithCSS', false, true);
        document.execCommand('fontName', false, fontSelect.value);
        editor.querySelectorAll('font[face]').forEach(font => {
            const span = document.createElement('span');
            span.style.fontFamily = font.getAttribute('face');
            span.innerHTML = font.innerHTML;
            font.replaceWith(span);
        });
        sync();
        saveSelection();
    });

    const sizeSelect = editorRoot.querySelector('[data-rich-size]');
    sizeSelect?.addEventListener('change', () => {
        restoreSelection();
        document.execCommand('styleWithCSS', false, true);
        document.execCommand('fontSize', false, '4');
        editor.querySelectorAll('font[size="4"]').forEach(font => {
            const span = document.createElement('span');
            span.style.fontSize = sizeSelect.value;
            span.innerHTML = font.innerHTML;
            font.replaceWith(span);
        });
        sync();
        saveSelection();
    });

    editorRoot.querySelector('[data-rich-link]')?.addEventListener('mousedown', event => event.preventDefault());
    editorRoot.querySelector('[data-rich-link]')?.addEventListener('click', () => {
        restoreSelection();
        const url = window.prompt('Enter a web link (https://...)');
        if (url?.trim()) document.execCommand('createLink', false, url.trim());
        sync();
        saveSelection();
    });

    editorRoot.querySelector('[data-rich-table]')?.addEventListener('mousedown', event => event.preventDefault());
    editorRoot.querySelector('[data-rich-table]')?.addEventListener('click', () => {
        restoreSelection();
        document.execCommand('insertHTML', false, '<table><tbody><tr><td>Cell</td><td>Cell</td></tr><tr><td>Cell</td><td>Cell</td></tr></tbody></table><p><br></p>');
        sync();
        saveSelection();
    });

    form.addEventListener('submit', event => {
        sync();
        if (source.value.length > Number(source.maxLength)) {
            event.preventDefault();
            window.alert('The overview is longer than 30,000 characters. Please shorten it before saving.');
            editor.focus();
        }
    });

    sync();
});
