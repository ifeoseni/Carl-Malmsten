{{-- Turns every textarea[data-editor] into a visual editor. The textarea keeps the saved text, so forms work as before. --}}
<link rel="stylesheet" href="{{ asset('vendor/toastui/editor.min.css') }}?v=3.2.2">
<style>
    .toastui-editor-defaultUI { border-radius: 8px; border-color: var(--border); background: var(--surface); }
    .toastui-editor-contents { font-size: 16px; line-height: 1.65; }
    .toastui-editor-contents h1, .toastui-editor-contents h2 { border: 0; }
    .rich-extra { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; align-items: center; }
    dialog { margin: auto; width: min(440px, 92vw); border: 0; border-radius: 10px; padding: 22px; box-shadow: 0 20px 60px var(--shadow); }
    dialog::backdrop { background: var(--overlay); }
    dialog p { margin: 12px 0; }
    dialog h2 { font-size: 18px; }
</style>
<dialog id="video-dialog" aria-labelledby="video-heading">
    <h2 id="video-heading">Add a video</h2>
    <p><label for="video-title">What is the video called?</label><br><input type="text" id="video-title" maxlength="150"></p>
    <p><label for="video-link">Paste a YouTube link</label><br><input type="url" id="video-link" placeholder="https://www.youtube.com/watch?v=…"></p>
    <p><label for="video-file">…or upload a video from your computer (MP4 or WebM, up to 100 MB)</label><br><input type="file" id="video-file" accept="video/mp4,video/webm"></p>
    <p class="desc">YouTube is best: it plays smoothly and can show captions for visitors who cannot hear.</p>
    <p id="video-status" role="status"></p>
    <p style="display:flex;gap:8px;justify-content:flex-end"><button type="button" class="button" id="video-cancel">Cancel</button><button type="button" class="button button-primary" id="video-add">Add video</button></p>
</dialog>
{{-- Deferred: the rest of the page is usable while the editor downloads. --}}
<script defer src="{{ asset('vendor/toastui/editor.min.js') }}?v=3.2.2"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const token = document.querySelector('input[name=_token]').value;
    const upload = async (url, field, file) => {
        const data = new FormData();
        data.append(field, file);
        data.append('_token', token);
        const response = await fetch(url, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
        if (response.status === 413) throw new Error('The file is larger than the server accepts.');
        const result = await response.json();
        if (!response.ok) throw new Error(result.message);
        return result.url;
    };
    const $id = (id) => document.getElementById(id);
    let active = null;

    document.querySelectorAll('textarea[data-editor]').forEach((area) => {
        const holder = document.createElement('div');
        const extra = document.createElement('div');
        extra.className = 'rich-extra';
        area.after(extra, holder);

        const editor = new toastui.Editor({
            el: holder,
            height: area.dataset.height || '520px',
            initialEditType: 'wysiwyg',
            hideModeSwitch: true,
            usageStatistics: false,
            autofocus: false,
            initialValue: area.value,
            toolbarItems: [['heading', 'bold', 'italic'], ['ul', 'ol', 'quote', 'hr'], ['link', 'image']],
            hooks: {
                addImageBlobHook: (blob, done) => {
                    upload(@json(route('admin.pages.images')), 'image', blob)
                        .then((url) => done(url))
                        .catch((error) => alert('The picture was not added. ' + error.message));
                },
            },
        });
        area.hidden = true;

        // Screen readers need a name for the writing area and for the overflow button shown on narrow screens.
        const name = document.querySelector('label[for="' + area.id + '"]')?.childNodes[0].textContent.trim() || 'Page text';
        const label = () => {
            holder.querySelectorAll('.ProseMirror').forEach((box) => {
                if (!box.hasAttribute('aria-label')) { box.setAttribute('aria-label', name); box.setAttribute('role', 'textbox'); box.setAttribute('aria-multiline', 'true'); }
            });
            holder.querySelectorAll('button.more:not([aria-label])').forEach((more) => more.setAttribute('aria-label', 'More tools'));
        };
        label();
        new MutationObserver(label).observe(holder, { childList: true, subtree: true });
        document.querySelector('label[for="' + area.id + '"]')?.addEventListener('click', () => editor.focus());

        // Tab must move on from the writing area. Inside a list it still indents; Escape then Tab leaves.
        let leave = false;
        holder.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') { leave = true; return; }
            if (event.key !== 'Tab' || !event.target.closest('.ProseMirror')) return;
            const inList = window.getSelection().anchorNode?.parentElement?.closest('li');
            if (inList && !leave) return;
            event.preventDefault();
            event.stopPropagation();
            leave = false;
            const fields = [...document.querySelectorAll('a[href], button, input:not([type=hidden]), select, textarea, summary, .ProseMirror')]
                .filter((el) => el.offsetParent !== null && !el.disabled && el.tabIndex >= 0 || el === event.target);
            const next = event.shiftKey
                ? fields.slice(0, fields.indexOf(event.target)).filter((el) => !holder.contains(el)).pop()
                : fields.slice(fields.indexOf(event.target) + 1).find((el) => !holder.contains(el));
            next?.focus();
        }, true);

        // What the editor shows as separate paragraphs must be separate on the website too: it writes only one
        // line break between them, and <br> for empty lines (the website would drop text that follows one).
        const kind = (line) => /^\s*([-*+]|\d+\.)\s/.test(line) ? 'list' : /^\s*>/.test(line) ? 'quote' : /^\s*\|/.test(line) ? 'table' : 'text';
        const spaced = (markdown) => markdown.replace(/<br\s*\/?>/gi, '\n').split('\n').reduce((lines, line) => {
            const before = lines[lines.length - 1];
            const together = !before || !line || /^\s{2,}/.test(line) || (kind(before) === kind(line) && kind(line) !== 'text');
            return lines.concat(together ? [line] : ['', line]);
        }, []).join('\n').replace(/\n{3,}/g, '\n\n');
        const sync = () => { area.value = spaced(editor.getMarkdown()); };
        editor.on('change', () => { sync(); area.dispatchEvent(new Event('input', { bubbles: true })); });
        area.form.addEventListener('submit', sync);

        editor.on('focus', () => { editor.touched = true; });
        const video = document.createElement('button');
        video.type = 'button';
        video.className = 'button';
        video.textContent = '▶ Add a video';
        video.addEventListener('click', () => { active = editor; $id('video-status').textContent = ''; $id('video-dialog').showModal(); });
        extra.append(video);
        const hint = document.createElement('span');
        hint.className = 'desc';
        hint.textContent = 'Select words and press the chain button to link them. A video looks like a blue link here and plays on the website.';
        extra.append(hint);
    });

    // A picture needs a description for people who cannot see it.
    document.addEventListener('click', (event) => {
        const ok = event.target.closest('.toastui-editor-popup .toastui-editor-ok-button');
        const alt = ok && ok.closest('.toastui-editor-popup').querySelector('#toastuiAltTextInput');
        if (!alt || alt.value.trim()) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        alt.setAttribute('aria-invalid', 'true');
        alt.style.borderColor = 'var(--danger)';
        alt.placeholder = 'Say what the picture shows, then press OK';
        alt.focus();
    }, true);

    $id('video-cancel').addEventListener('click', () => $id('video-dialog').close());
    $id('video-add').addEventListener('click', async () => {
        const status = $id('video-status');
        const title = $id('video-title').value.trim().replace(/[\[\]]/g, '') || 'Video';
        const file = $id('video-file').files[0];
        let url = $id('video-link').value.trim();
        try {
            if (file) {
                status.textContent = 'Uploading…';
                url = await upload(@json(route('admin.pages.videos')), 'video', file);
            } else if (!/^https?:\/\/(www\.|m\.)?(youtube\.com|youtu\.be)\/\S+$/.test(url)) {
                status.textContent = 'Paste a YouTube link, or choose a video file.';
                return;
            }
        } catch (error) {
            status.textContent = 'The video was not added. ' + error.message;
            return;
        }
        // A video needs a line of its own: where the cursor is, or at the end if nothing was clicked yet.
        const marker = 'videogoeshere', line = '\n\n[' + title + '](' + url + ')\n\n';
        if (active.touched) active.insertText(marker);
        const written = active.getMarkdown();
        active.setMarkdown(written.includes(marker) ? written.replace(/[*_~]*videogoeshere[*_~]*/, () => line) : written.replace(/\s+$/, '') + line, false);
        $id('video-dialog').close();
        ['video-title', 'video-link', 'video-file'].forEach((id) => { $id(id).value = ''; });
    });
});
</script>
