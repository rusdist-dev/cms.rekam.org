/**
 * Minimal rich text editor built on contenteditable.
 *
 * The package baseline (context.md §8.9) contains no editor library, and adding
 * one needs a written justification — so this covers what the CMS body fields
 * actually need: headings, bold/italic, lists, links, quotes, and (when the
 * form passes an upload URL) images. If the editorial team turns out to need
 * tables or embeds, that is the moment to argue for TipTap rather than growing
 * this file.
 *
 * Paste is forced to plain text: content arriving from Word or another CMS
 * otherwise drags in inline styles that the compro cannot theme. A pasted or
 * dropped image file is the exception — it is uploaded like the toolbar button.
 */

const COMMANDS = {
    bold: () => document.execCommand('bold'),
    italic: () => document.execCommand('italic'),
    h2: () => document.execCommand('formatBlock', false, 'h2'),
    h3: () => document.execCommand('formatBlock', false, 'h3'),
    paragraph: () => document.execCommand('formatBlock', false, 'p'),
    quote: () => document.execCommand('formatBlock', false, 'blockquote'),
    ul: () => document.execCommand('insertUnorderedList'),
    ol: () => document.execCommand('insertOrderedList'),
    clear: () => document.execCommand('removeFormat'),
}

const escapeAttr = (value) =>
    String(value).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;')

const imageFile = (files) => Array.from(files ?? []).find((file) => file.type.startsWith('image/'))

export default (initial = '', uploadUrl = null) => {
    // Kept outside the reactive object: Alpine would wrap a Range in a Proxy,
    // and Selection.addRange() rejects anything that is not a real Range.
    let savedRange = null

    return {
        html: initial ?? '',
        uploadUrl,
        uploading: false,
        uploadError: '',

        init() {
            this.$refs.area.innerHTML = this.html ?? ''

            // The parent form owns the value; keep the DOM in sync when it is
            // replaced wholesale (loading an existing record into the form).
            this.$watch('html', (value) => {
                if (this.$refs.area.innerHTML !== value) {
                    this.$refs.area.innerHTML = value ?? ''
                }
            })
        },

        sync() {
            this.html = this.$refs.area.innerHTML
        },

        run(command) {
            this.$refs.area.focus()
            COMMANDS[command]?.()
            this.sync()
        },

        isActive(command) {
            try {
                return document.queryCommandState(command)
            } catch {
                return false
            }
        },

        link() {
            const url = window.prompt('Alamat tautan (URL):')
            if (!url) return

            this.$refs.area.focus()
            document.execCommand('createLink', false, url)
            this.sync()
        },

        unlink() {
            this.$refs.area.focus()
            document.execCommand('unlink')
            this.sync()
        },

        pastePlain(event) {
            event.preventDefault()
            const data = event.clipboardData ?? window.clipboardData

            const file = this.uploadUrl ? imageFile(data.files) : null
            if (file) {
                this.saveSelection()
                this.upload(file)
                return
            }

            document.execCommand('insertText', false, data.getData('text/plain'))
            this.sync()
        },

        /** Opens the file picker; the caret is remembered because the dialog steals focus. */
        pickImage() {
            this.saveSelection()
            this.$refs.file.click()
        },

        imagePicked(event) {
            const file = event.target.files?.[0]
            // Reset so picking the same file twice still fires `change`.
            event.target.value = ''
            if (file) this.upload(file)
        },

        dropImage(event) {
            const file = this.uploadUrl ? imageFile(event.dataTransfer?.files) : null
            if (!file) return

            // Without this the browser opens the dropped file instead.
            event.preventDefault()

            const range = document.caretRangeFromPoint?.(event.clientX, event.clientY)
            if (range) savedRange = range
            else this.saveSelection()

            this.upload(file)
        },

        async upload(file) {
            if (this.uploading) return

            this.uploading = true
            this.uploadError = ''

            const body = new FormData()
            body.append('image', file)

            try {
                const res = await window.api.post(this.uploadUrl, body)
                const alt = window.prompt('Teks alternatif gambar (untuk aksesibilitas & SEO):', '') ?? ''

                this.restoreSelection()
                document.execCommand(
                    'insertHTML',
                    false,
                    `<img src="${escapeAttr(res.data.url)}" alt="${escapeAttr(alt.trim())}">`
                )
                this.sync()
            } catch (e) {
                this.uploadError = e.errors?.image?.[0] ?? e.message ?? 'Gagal mengunggah gambar.'
            } finally {
                this.uploading = false
            }
        },

        saveSelection() {
            const selection = window.getSelection()

            savedRange =
                selection.rangeCount && this.$refs.area.contains(selection.anchorNode)
                    ? selection.getRangeAt(0).cloneRange()
                    : null
        },

        /** Puts the caret back where it was, or at the end when it was never inside the editor. */
        restoreSelection() {
            const area = this.$refs.area
            area.focus()

            let range = savedRange
            if (!range || !area.contains(range.startContainer)) {
                range = document.createRange()
                range.selectNodeContents(area)
                range.collapse(false)
            }

            const selection = window.getSelection()
            selection.removeAllRanges()
            selection.addRange(range)
            savedRange = null
        },

        /**
         * Reading `$refs.area` here (instead of just `this.html`) used to freeze
         * the placeholder forever: touching the live DOM node inside a getter
         * breaks Alpine/Vue's dependency tracking for the whole `x-show`, so it
         * never re-ran once the record's body arrived after the initial mount —
         * the editor showed the loaded content with the placeholder stuck on top
         * of it. Stripping tags from the tracked `html` string catches the same
         * "just an empty paragraph" case without ever touching the DOM. An image
         * on its own still counts as content.
         */
        get isEmpty() {
            return !/<img\b/i.test(this.html) && this.html.replace(/<[^>]*>/g, '').trim() === ''
        },
    }
}
