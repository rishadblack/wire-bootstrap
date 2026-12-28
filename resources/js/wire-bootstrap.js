/**
 * wire-bootstrap browser layer.
 *
 * Alpine component registrations (the package rule: Bootstrap data-bs-*
 * attributes + Alpine only — no jQuery), plus one listener that removes
 * broken thumb images. Livewire bundles Alpine, so we register on
 * alpine:init, or at once when this script arrives after Alpine.
 *
 * Every component reads its settings as JSON from data-wb-config on its root
 * element: that works under Livewire's CSP-safe build, and Livewire's morph
 * updates the attribute, so re-rendered props arrive here.
 */

const THEME_KEY = 'wb-theme';

/**
 * Table buttons an editor toolbar may name (EditorOptions `document` preset): the Quill table module's commands, with
 * the label each button shows (Quill draws no icon for them).
 */
const EDITOR_TABLE_BUTTONS = {
    table: { label: '⊞', title: 'Insert table', run: (table) => table.insertTable(3, 3) },
    'table-row-add': { label: '+row', title: 'Add row below', run: (table) => table.insertRowBelow() },
    'table-column-add': { label: '+col', title: 'Add column right', run: (table) => table.insertColumnRight() },
    'table-row-delete': { label: '−row', title: 'Delete row', run: (table) => table.deleteRow() },
    'table-column-delete': { label: '−col', title: 'Delete column', run: (table) => table.deleteColumn() },
    'table-delete': { label: '✕⊞', title: 'Delete table', run: (table) => table.deleteTable() },
};

const toolbarNames = (toolbar) => (Array.isArray(toolbar) ? toolbar.flat(Infinity) : []).filter((item) => typeof item === 'string');

let editorFormatsRegistered = false;

const escapeHtml = (text) => String(text ?? '').replace(/[&<>"']/g, (character) => `&#${character.charCodeAt(0)};`);

/**
 * What a copy from the editor holds for a video or a formula. Quill 2.0.3 puts their value in the HTML unescaped, so a
 * crafted video address brought its own HTML to the clipboard (CVE-2025-15056, no fixed Quill release yet).
 */
const EDITOR_COPIED_HTML = {
    video: (address) => `<a href="${escapeHtml(address)}">${escapeHtml(address)}</a>`,
    formula: (formula) => `<span>${escapeHtml(formula)}</span>`,
};

/**
 * Alignment is written as an inline `text-align` style instead of Quill's `ql-align-*` class, so it survives HTML
 * sanitizers that drop classes and shows wherever the HTML is printed (a web page, an email) without Quill's CSS.
 * Videos and formulas are copied with their value escaped.
 */
const registerEditorFormats = (Quill) => {
    if (editorFormatsRegistered) {
        return;
    }

    Quill.register(Quill.import('attributors/style/align'), true);

    Object.entries(EDITOR_COPIED_HTML).forEach(([name, html]) => {
        const format = Quill.imports[`formats/${name}`];

        if (format) {
            format.prototype.html = function () {
                return html(this.value()[name]);
            };
        }
    });

    editorFormatsRegistered = true;
};

/** The toolbar's image button: the visitor picks files on purpose, so embed them (Quill's own way). */
const embedChosenImages = (Quill, quill) => {
    const { mimetypes, handler } = Quill.import('modules/uploader').DEFAULTS;
    const chooser = document.createElement('input');

    chooser.type = 'file';
    chooser.accept = mimetypes.join(', ');
    chooser.addEventListener('change', () => {
        const files = [...chooser.files].filter((file) => mimetypes.includes(file.type));

        handler.call({ quill }, quill.getSelection(true), files);
    });
    chooser.click();
};

const readStoredTheme = () => {
    try {
        return window.localStorage.getItem(THEME_KEY);
    } catch {
        return null;
    }
};

const storeTheme = (theme) => {
    try {
        window.localStorage.setItem(THEME_KEY, theme);
    } catch {
        // Storage may be unavailable (private mode); the toggle still works for the page.
    }
};

const applyTheme = (theme) => {
    const resolved =
        theme === 'auto'
            ? window.matchMedia('(prefers-color-scheme: dark)').matches
                ? 'dark'
                : 'light'
            : theme;

    document.documentElement.setAttribute('data-bs-theme', resolved);
};

const readConfig = (root) => JSON.parse(root.dataset.wbConfig || '{}');

/**
 * The libraries only some pages need. They are imported when the first field asks for them; one the application has
 * put on window is used instead.
 */
const LIBRARIES = {
    flatpickr: { global: 'flatpickr', load: () => import('flatpickr') },
    quill: { global: 'Quill', load: () => import('quill') },
};

const loading = {};

const loadLibrary = (name) => {
    const { global, load } = LIBRARIES[name];

    if (typeof window[global] === 'function') {
        return Promise.resolve(window[global]);
    }

    loading[name] ??= load()
        .then((module) => module.default ?? module)
        .catch((error) => {
            // Forget the failure, so the next field tries again.
            delete loading[name];
            console.warn(`[wire-bootstrap] ${name} could not be loaded; its fields fall back to plain inputs.`, error);

            throw error;
        });

    return loading[name];
};

/** Run `callback` whenever Livewire updates the root element of a field whose inside sits behind wire:ignore. */
const observeRoot = (root, callback) => {
    const observer = new MutationObserver(callback);

    observer.observe(root, { attributes: true, attributeFilter: ['class', 'data-wb-config', 'data-wb-describedby'] });

    return observer;
};

/** Copy the invalid state and description of a field's root onto the element the visitor uses. */
const describeControl = (root, control) => {
    const describedBy = root.dataset.wbDescribedby;

    if (root.classList.contains('is-invalid')) {
        control.setAttribute('aria-invalid', 'true');
    } else {
        control.removeAttribute('aria-invalid');
    }

    if (describedBy) {
        control.setAttribute('aria-describedby', describedBy);
    } else if (describedBy !== undefined) {
        control.removeAttribute('aria-describedby');
    }
};

/**
 * An ISO date, with or without a time, as a local Date with the same wall-clock reading. A zone is ignored on
 * purpose: "2026-10-08T00:00:00Z" means the 8th, also west of Greenwich.
 */
const isoToDate = (text) => {
    const match = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2})(?:\.\d+)?)?(?:Z|[+-]\d{2}:?\d{2})?)?$/.exec(text);

    if (! match) {
        return null;
    }

    const [year, month, day, hours = 0, minutes = 0, seconds = 0] = match.slice(1).map((part) => part && Number(part));
    const date = new Date(year, month - 1, day, hours, minutes, seconds);

    return date.getMonth() === month - 1 ? date : null;
};

const timeToDate = (text) => {
    const match = /^(\d{1,2}):(\d{2})(?::(\d{2}))?$/.exec(text);

    return match ? new Date(new Date().setHours(Number(match[1]), Number(match[2]), Number(match[3] ?? 0), 0)) : null;
};

/** Separates the two dates of a range in the bound value, whatever separator the visitor's language shows. */
const RANGE_SEPARATOR = ' to ';

/** The options of a date field that may change without mounting the picker again. */
const DATE_LIMITS = ['minDate', 'maxDate', 'minTime', 'maxTime'];

const register = () => {
    /**
     * Date field. Mounts flatpickr on $refs.input, which holds the bound
     * value in the wire format, next to an input that shows the display
     * format. flatpickr dispatches input and change on $refs.input, so
     * wire:model works unchanged. Runtime option updates arrive via the
     * Livewire-dispatched `wire-bootstrap:date-options` event ({ model,
     * enable, disable }).
     *
     * The picker lives in a closure variable, not on the component, to keep
     * it out of Alpine's reactive proxies.
     */
    window.Alpine.data('wbDatepicker', () => {
        let picker = null;
        let flatpickr = null;
        let config = {};
        let observer = null;
        let removed = false;
        let stopListening = null;
        let earlyDates = null;

        return {
            init() {
                config = readConfig(this.$root);
                observer = observeRoot(this.$root, () => this.refresh());
                this.syncInvalid();

                if (config.model) {
                    this.$wire.$watch(config.model, () => this.$nextTick(() => this.syncValue(this.currentValue(), true)));
                }

                const component = this.$root.closest('[wire\\:id]');
                const onDateOptions = (event) => {
                    const payload = Array.isArray(event.detail) ? event.detail[0] : event.detail;

                    if (payload && payload.model === config.model) {
                        this.updateDates(payload.enable ?? [], payload.disable ?? []);
                    }
                };

                component?.addEventListener('wire-bootstrap:date-options', onDateOptions);
                stopListening = () => component?.removeEventListener('wire-bootstrap:date-options', onDateOptions);

                loadLibrary('flatpickr').then((library) => {
                    if (! removed) {
                        flatpickr = library;
                        this.mount();
                    }
                }, () => {});
            },

            mount() {
                const input = this.$refs.input;
                const value = this.currentValue();
                const hadFocus = document.activeElement === input;

                const options = {
                    altInputClass: `${input.className} flatpickr-input`,
                    // Values are tried in several formats; the ones that match none are shown as they are.
                    errorHandler: () => {},
                    ...config.options,
                    onChange: (dates, text, instance) => {
                        input.value = this.format(dates, instance);
                    },
                    // The bound input is hidden and never blurs by itself (wire:model.blur).
                    onClose: () => input.dispatchEvent(new Event('blur')),
                };

                ['minDate', 'maxDate', 'defaultDate'].forEach((key) => {
                    if (options[key] !== undefined) {
                        options[key] = isoToDate(options[key]) ?? options[key];
                    }
                });

                if (config.disableAll) {
                    options.disable = [() => true];
                } else {
                    if (config.enable.length > 0) {
                        options.enable = config.enable.map((date) => isoToDate(date) ?? date);
                    }

                    if (config.disable.length > 0) {
                        options.disable = config.disable.map((date) => isoToDate(date) ?? date);
                    }
                }

                // flatpickr would read the value with a single format; syncValue() does it below.
                input.value = '';

                if (! this.isEmpty(value)) {
                    delete options.defaultDate;
                }

                picker = flatpickr(input, options);
                this.adoptAttributes();
                this.syncMobileLimits();
                this.syncInvalid();

                if (! this.isEmpty(value)) {
                    this.syncValue(value);
                } else if (config.model) {
                    // The default date is where the calendar opens; the bound property is still empty.
                    input.value = '';
                    this.show('');
                }

                if (earlyDates) {
                    this.updateDates(...earlyDates);
                    earlyDates = null;
                }

                if (hadFocus) {
                    this.control().focus();
                }
            },

            unmount() {
                const id = this.control().id;

                picker?.destroy();
                picker = null;

                if (id) {
                    this.$refs.input.id = id;
                }
            },

            /** The input the visitor sees: flatpickr's native mobile input, its formatted input, or the plain one. */
            control() {
                return picker?.mobileInput ?? picker?.altInput ?? this.$refs.input;
            },

            /** Give the visible input the id the label points to, and the attributes flatpickr does not copy. */
            adoptAttributes() {
                const input = this.$refs.input;
                const control = this.control();

                if (control === input) {
                    return;
                }

                input.getAttributeNames()
                    .filter((name) => name.startsWith('aria-') || ['title', 'style', 'autocomplete'].includes(name))
                    .forEach((name) => control.setAttribute(name, input.getAttribute(name)));

                control.id = input.id;
                control.tabIndex = input.tabIndex;
                control._flatpickr = picker;
                input.removeAttribute('id');
            },

            syncInvalid() {
                const invalid = this.$root.classList.contains('is-invalid');

                [this.$refs.input, picker?.altInput, picker?.mobileInput].forEach((input) => {
                    input?.classList.toggle('is-invalid', invalid);
                });

                describeControl(this.$root, this.control());
            },

            /** flatpickr sets the native input's limits once, and without their time. */
            syncMobileLimits() {
                const input = picker.mobileInput;

                if (! input) {
                    return;
                }

                const format = picker.mobileFormatStr.replace(':S', '');
                const { minTime, maxTime, minDate, maxDate, noCalendar } = picker.config;

                Object.entries({ min: noCalendar ? minTime : minDate, max: noCalendar ? maxTime : maxDate }).forEach(([name, date]) => {
                    if (date) {
                        input.setAttribute(name, picker.formatDate(date, format));
                    } else {
                        input.removeAttribute(name);
                    }
                });
            },

            /** Livewire updated the root element: take over the invalid state and any changed settings. */
            refresh() {
                const previous = config;

                config = readConfig(this.$root);
                this.syncInvalid();

                if (! picker || JSON.stringify(previous) === JSON.stringify(config)) {
                    return;
                }

                const others = ({ options }) => JSON.stringify({
                    ...options,
                    ...Object.fromEntries([...DATE_LIMITS, 'defaultDate'].map((key) => [key, null])),
                });

                if (others(previous) !== others(config)) {
                    this.unmount();
                    this.mount();

                    return;
                }

                const value = this.currentValue();

                DATE_LIMITS.filter((key) => previous.options[key] !== config.options[key]).forEach((key) => {
                    const limit = config.options[key];

                    picker.set(key, limit === undefined ? undefined : isoToDate(limit) ?? limit);
                });

                const rules = ({ enable, disable, disableAll }) => JSON.stringify([enable, disable, disableAll]);

                if (rules(previous) !== rules(config)) {
                    this.setRules(config.enable, config.disableAll ? [() => true] : config.disable);
                }

                this.syncMobileLimits();
                // Setting an option writes the selected dates again, which drops a saved date outside the limits.
                this.syncValue(value);
            },

            currentValue() {
                return config.model ? this.$wire.$get(config.model) : this.$refs.input.value;
            },

            isEmpty(value) {
                return value === null || value === undefined || value === '';
            },

            /** The bound value for the given dates. */
            format(dates, instance = picker) {
                const separator = instance.config.mode === 'range' ? RANGE_SEPARATOR : instance.config.conjunction;

                return dates.map((date) => instance.formatDate(date, instance.config.dateFormat)).join(separator);
            },

            /** Read one date in the wire format, the display format or ISO; null when it is none of them. */
            parse(value) {
                const text = String(value).trim();
                const comparable = (date) => date.toLowerCase().replace(/\b0+(?=\d)/g, '');

                // flatpickr accepts almost any text, so only trust a date that formats back to the same text.
                for (const format of [picker.config.dateFormat, picker.config.altFormat]) {
                    const date = picker.parseDate(text, format);

                    if (date && comparable(picker.formatDate(date, format)) === comparable(text)) {
                        return date;
                    }
                }

                return isoToDate(text) ?? timeToDate(text);
            },

            parseAll(value) {
                const text = String(value);
                const { mode, conjunction } = picker.config;

                if (mode === 'range') {
                    return text.split(text.includes(RANGE_SEPARATOR) ? RANGE_SEPARATOR : picker.l10n.rangeSeparator)
                        .map((part) => this.parse(part));
                }

                return (mode === 'multiple' ? text.split(conjunction) : [text]).map((part) => this.parse(part));
            },

            /** Put text into the visible input only. */
            show(text, date = null) {
                if (picker.altInput) {
                    picker.altInput.value = text;
                }

                if (picker.mobileInput) {
                    picker.mobileInput.value = date ? picker.formatDate(date, picker.mobileFormatStr) : '';
                }
            },

            /** Select the bound value in the picker without reporting it back as a change. */
            syncValue(value, clearWhenEmpty = false) {
                if (! picker) {
                    return;
                }

                if (this.isEmpty(value)) {
                    if (clearWhenEmpty) {
                        picker.clear(false);
                    }

                    return;
                }

                // The picker's own change coming back.
                if (String(value) === this.format(picker.selectedDates)) {
                    return;
                }

                const dates = this.parseAll(value);
                const known = dates.every(Boolean);

                picker.setDate(known ? dates : [], false);

                // A saved date outside the allowed range cannot be selected; keep showing it.
                if (! known || picker.selectedDates.length < dates.length) {
                    picker.clear(false);
                    this.show(
                        known
                            ? dates.map((date) => picker.formatDate(date, picker.config.altFormat)).join(picker.l10n.rangeSeparator)
                            : String(value),
                        dates[0],
                    );
                }

                this.$refs.input.value = String(value);
            },

            /** Allow only `enable`, or everything except `disable`. */
            setRules(enable, disable) {
                const rule = (date) => {
                    if (typeof date === 'string') {
                        return this.parse(date) ?? date;
                    }

                    return date?.from && date?.to ? { from: rule(date.from), to: rule(date.to) } : date;
                };

                picker.set('disable', disable.map(rule));

                if (enable.length > 0) {
                    picker.set('enable', enable.map(rule));
                } else {
                    // An empty "enable" list means "nothing is allowed" to flatpickr, so remove the rule itself.
                    picker.config._enable = undefined;
                    picker.redraw();
                }
            },

            updateDates(enable, disable) {
                if (! picker) {
                    earlyDates = [enable, disable];

                    return;
                }

                const value = this.currentValue();

                if (enable.length === 1 && enable[0] === 'disable_all') {
                    this.setRules([], [() => true]);
                } else {
                    this.setRules(enable, enable.length === 0 && disable.length === 0 ? [() => true] : disable);
                }

                if (picker.selectedDates.every((date) => picker.isEnabled(date))) {
                    this.syncValue(value);
                } else {
                    picker.clear();
                }
            },

            destroy() {
                removed = true;
                observer?.disconnect();
                stopListening?.();
                this.unmount();
            },
        };
    });

    /**
     * Rich text editor (Quill). The wire:model binding lives on a hidden
     * input; every edit writes the HTML there and re-dispatches an input
     * event, so Livewire sees an ordinary field.
     *
     * The Quill instance lives in a closure variable, never on the component:
     * Alpine wraps component properties in a reactive proxy, and Quill called
     * through that proxy loses track of its own nodes (pasting the saved text
     * throws and typing never reaches the hidden input).
     */
    window.Alpine.data('wbEditor', () => {
        let quill = null;
        let removeEditor = null;
        let observer = null;
        let removed = false;

        return {
            init() {
                observer = observeRoot(this.$root, () => this.refresh());

                // Keep the box in place while Quill loads.
                this.$refs.editor.classList.remove('d-none');

                loadLibrary('quill').then(
                    (Quill) => removed || this.mount(Quill),
                    () => removed || this.mountPlain(),
                );
            },

            /** Quill is not available: a textarea with the HTML. */
            mountPlain() {
                const fallback = this.$refs.fallback;
                const showPlain = (html) => {
                    fallback.value = html;
                };

                this.$refs.editor.classList.add('d-none');
                fallback.classList.remove('d-none');
                this.refresh();
                this.whenLoaded(showPlain);
                this.watchModel(showPlain);
            },

            typedPlain() {
                this.$refs.input.value = this.$refs.fallback.value;
                this.$refs.input.dispatchEvent(new Event('input', { bubbles: true }));
            },

            /** Livewire updated the root element: take over read-only and the invalid state. */
            refresh() {
                const { readOnly } = readConfig(this.$root);

                quill?.enable(! readOnly);
                this.$refs.fallback.readOnly = Boolean(readOnly);
                this.$refs.fallback.classList.toggle('is-invalid', this.$root.classList.contains('is-invalid'));
                describeControl(this.$root, quill?.root ?? this.$refs.fallback);

                if (this.$root.dataset.wbLabelledby) {
                    (quill?.root ?? this.$refs.fallback).setAttribute('aria-labelledby', this.$root.dataset.wbLabelledby);
                }
            },

            mount(Quill) {
                const config = readConfig(this.$root);

                // Quill has no destroy(): keep an untouched copy of its element to put back. A page restored by
                // wire:navigate would otherwise show the old toolbar next to a new one.
                const host = this.$refs.editor;
                const pristine = host.cloneNode(false);

                pristine.classList.add('d-none');
                registerEditorFormats(Quill);

                const tableButtons = toolbarNames(config.toolbar).filter((name) => name in EDITOR_TABLE_BUTTONS);
                const handlers = Object.fromEntries(tableButtons.map((name) => [
                    name,
                    () => EDITOR_TABLE_BUTTONS[name].run(quill.getModule('table')),
                ]));

                if (toolbarNames(config.toolbar).includes('image')) {
                    handlers.image = () => embedChosenImages(Quill, quill);
                }

                quill = new Quill(host, {
                    theme: 'snow',
                    placeholder: config.placeholder ?? '',
                    readOnly: Boolean(config.readOnly),
                    // Pasted content keeps only these. A button of the application's own is not a format.
                    formats: config.formats.filter((name) => `formats/${name}` in Quill.imports),
                    modules: {
                        toolbar: { container: config.toolbar, handlers },
                        // Quill embeds dropped and pasted image files as base64 text.
                        uploader: { handler: () => {} },
                        ...(tableButtons.length > 0 ? { table: true } : {}),
                    },
                });

                const toolbarElement = quill.getModule('toolbar')?.container;

                removeEditor = () => {
                    toolbarElement?.remove();
                    host.replaceWith(pristine);
                };

                tableButtons.forEach((name) => {
                    toolbarElement?.querySelectorAll(`button.ql-${name}`).forEach((button) => {
                        button.textContent = EDITOR_TABLE_BUTTONS[name].label;
                        button.title = EDITOR_TABLE_BUTTONS[name].title;
                        button.setAttribute('aria-label', EDITOR_TABLE_BUTTONS[name].title);
                        button.style.width = 'auto';
                    });
                });

                this.whenLoaded((html) => {
                    if (quill && html) {
                        quill.clipboard.dangerouslyPasteHTML(html, 'silent');
                    }
                });

                this.watchModel((html) => {
                    if (! quill || html === this.shown) {
                        return;
                    }

                    this.shown = html;
                    this.$refs.input.value = html;

                    if (html === '') {
                        quill.setText('', 'silent');
                    } else {
                        quill.clipboard.dangerouslyPasteHTML(html, 'silent');
                    }
                });

                quill.on('text-change', (delta, oldDelta, source) => {
                    if (source !== 'user') {
                        return;
                    }

                    this.$refs.input.value = quill.getLength() <= 1 ? '' : quill.root.innerHTML;
                    this.shown = this.$refs.input.value;
                    this.$refs.input.dispatchEvent(new Event('input', { bubbles: true }));
                });

                this.refresh();
            },

            /**
             * Hand the saved HTML to `show`. Alpine runs init() before Livewire's
             * wire:model has filled the hidden input, so the input is still empty
             * here: read the bound Livewire property instead, and without Livewire
             * read the input once the binding has run.
             */
            whenLoaded(show) {
                const model = this.modelName();
                const bound = model && typeof this.$wire !== 'undefined' ? this.$wire.$get(model) : undefined;

                if (typeof bound === 'string') {
                    this.shown = bound;
                    this.$refs.input.value = bound;
                    show(bound);

                    return;
                }

                this.$nextTick(() => show(this.$refs.input.value ?? ''));
            },

            /** The value the editor shows: the last one loaded or typed. */
            shown: '',

            /** Follow later changes the server makes to the bound property. */
            watchModel(show) {
                const model = this.modelName();

                if (model && typeof this.$wire !== 'undefined') {
                    this.$wire.$watch(model, (value) => show(typeof value === 'string' ? value : ''));
                }
            },

            /** The property named by the hidden input's wire:model (with any modifiers). */
            modelName() {
                const attribute = this.$refs.input
                    .getAttributeNames()
                    .find((name) => name === 'wire:model' || name.startsWith('wire:model.'));

                return attribute ? this.$refs.input.getAttribute(attribute) : null;
            },

            destroy() {
                removed = true;
                observer?.disconnect();
                quill = null;
                removeEditor?.();
                removeEditor = null;
            },
        };
    });

    /**
     * The number next to a range field. The browser sets the input after this
     * component starts, and a change made by the server fires no input event.
     */
    window.Alpine.data('wbRange', () => ({
        value: '',

        init() {
            const { model } = readConfig(this.$root);

            this.$nextTick(() => this.read());

            if (model) {
                this.$wire.$watch(model, () => this.$nextTick(() => this.read()));
            }
        },

        read() {
            this.value = this.$refs.range.value;
        },
    }));

    /** Progress of a Livewire upload, from the events Livewire dispatches on the file input. */
    window.Alpine.data('wbUpload', () => ({
        uploading: false,
        progress: 0,

        start() {
            this.uploading = true;
            this.progress = 0;
        },

        advance(event) {
            this.progress = event.detail.progress;
        },

        stop() {
            this.uploading = false;
            this.progress = 0;
        },

        width() {
            return { width: `${this.progress}%` };
        },
    }));

    /**
     * Tabs. Pure Alpine state driving Bootstrap's nav-tabs markup; optionally
     * resets to the default tab when the surrounding wire-modals modal reopens.
     * Buttons and panes name their tab in data-wb-tab.
     */
    window.Alpine.data('wbTabs', () => ({
        activeTab: null,
        modalId: null,

        init() {
            this.activeTab = readConfig(this.$root).default ?? null;
            this.modalId = this.$root.closest('.modal')?.id ?? null;
        },

        select(key) {
            this.activeTab = key;
        },

        isActive(key) {
            return this.activeTab !== null && String(this.activeTab) === String(key);
        },

        selectTab(button) {
            this.select(button.dataset.wbTab);
        },

        tabClass(button) {
            return { active: this.isActive(button.dataset.wbTab) };
        },

        tabSelected(button) {
            return this.isActive(button.dataset.wbTab) ? 'true' : 'false';
        },

        /** Only the active tab is in the page's tab order; the arrow keys reach the others. */
        tabIndex(button) {
            return this.isActive(button.dataset.wbTab) ? '0' : '-1';
        },

        paneClass(pane) {
            return { 'active show': this.isActive(pane.dataset.wbTab) };
        },

        onTabKeydown(event) {
            const tabs = [...event.currentTarget.querySelectorAll('[role="tab"]:not(:disabled)')];
            const current = tabs.indexOf(event.target.closest('[role="tab"]'));
            const forward = getComputedStyle(event.currentTarget).direction === 'rtl' ? -1 : 1;
            const target = {
                ArrowRight: current + forward,
                ArrowLeft: current - forward,
                Home: 0,
                End: tabs.length - 1,
            }[event.key];

            if (current === -1 || target === undefined || event.ctrlKey || event.metaKey || event.altKey) {
                return;
            }

            const next = tabs[(target + tabs.length) % tabs.length];

            event.preventDefault();
            next.click();
            next.focus();
        },

        onModalOpened(event) {
            const config = readConfig(this.$root);

            if (config.resetOnModalOpen && this.modalId && event.detail?.modal === this.modalId) {
                this.activeTab = config.default ?? null;
            }
        },
    }));

    /** Password field: the button that shows and hides the text. */
    window.Alpine.data('wbPassword', () => ({
        visible: false,

        toggle() {
            this.visible = ! this.visible;
        },

        isHidden() {
            return ! this.visible;
        },

        inputType() {
            return this.visible ? 'text' : 'password';
        },

        pressed() {
            return this.visible ? 'true' : 'false';
        },
    }));

    /**
     * Grouped code field (input.code). One box per group; `value` is the
     * x-modelable value wire:model binds to: the plain characters, or the
     * separator-joined groups when config.formatted is on. Typing past the end
     * of a box carries over into the next one, Backspace in an empty box goes
     * back, arrows move between boxes and a paste fills every box.
     */
    window.Alpine.data('wbCode', () => ({
        value: '',
        emitted: null,

        get config() {
            return readConfig(this.$root);
        },

        init() {
            this.fill(this.value);

            this.$watch('value', (value) => {
                if (value !== this.emitted) {
                    this.fill(value);
                }
            });
        },

        box(index) {
            return this.$refs['group' + index] ?? null;
        },

        total() {
            return this.config.groups.reduce((sum, length) => sum + length, 0);
        },

        selectBox(event) {
            event.target.select();
        },

        clean(text) {
            const value = String(text ?? '');

            return this.config.alphanumeric
                ? value.toUpperCase().replace(/[^A-Z0-9]/g, '')
                : value.replace(/\D/g, '');
        },

        /** Spread a value (plain or separated) over the boxes. */
        fill(value) {
            const chars = this.clean(value).slice(0, this.total());
            let offset = 0;

            this.config.groups.forEach((length, index) => {
                const box = this.box(index);

                if (box) {
                    box.value = chars.slice(offset, offset + length);
                }

                offset += length;
            });
        },

        emit() {
            const parts = this.config.groups.map((length, index) => this.clean(this.box(index)?.value).slice(0, length));
            let result = parts.join('');

            if (this.config.formatted) {
                let last = parts.length - 1;

                while (last >= 0 && parts[last] === '') {
                    last--;
                }

                result = parts.slice(0, last + 1).join(this.config.separator);
            }

            this.emitted = result;
            this.value = result;
        },

        focusBox(index, caret = null) {
            const box = this.box(index);

            if (! box) {
                return;
            }

            box.focus();

            if (caret !== null) {
                const position = caret === 'end' ? box.value.length : Math.min(caret, box.value.length);

                box.setSelectionRange(position, position);
            }
        },

        typed(index, event) {
            const box = event.target;
            const length = this.config.groups[index];
            const chars = this.clean(box.value);
            const typedAtEnd = box.selectionStart === null || box.selectionStart >= box.value.length;

            box.value = chars.slice(0, length);

            // Carry anything past the end of this box into the following boxes.
            let carry = chars.slice(length);
            let next = index + 1;
            let landed = null;

            while (carry !== '' && next < this.config.groups.length) {
                const target = this.box(next);
                const merged = carry + this.clean(target.value);

                target.value = merged.slice(0, this.config.groups[next]);
                landed = landed ?? { index: next, caret: Math.min(carry.length, this.config.groups[next]) };
                carry = merged.slice(this.config.groups[next]);
                next++;
            }

            if (landed) {
                this.focusBox(landed.index, landed.caret);
            } else if (chars.length >= length && typedAtEnd && index < this.config.groups.length - 1) {
                this.focusBox(index + 1);
            }

            this.emit();
        },

        pasted(index, event) {
            const chars = this.clean(event.clipboardData?.getData('text') ?? '');

            if (chars === '') {
                return;
            }

            // A whole code always starts at the first box; a part fills from here on.
            let current = chars.length >= this.total() ? 0 : index;
            let rest = chars;

            while (true) {
                this.box(current).value = rest.slice(0, this.config.groups[current]);
                rest = rest.slice(this.config.groups[current]);

                if (rest === '' || current === this.config.groups.length - 1) {
                    break;
                }

                current++;
            }

            const full = this.box(current).value.length >= this.config.groups[current];

            this.focusBox(full && current < this.config.groups.length - 1 ? current + 1 : current, 'end');
            this.emit();
        },

        keydown(index, event) {
            const box = event.target;
            const atStart = box.selectionStart === 0 && box.selectionEnd === 0;
            const atEnd = box.selectionStart === box.value.length && box.selectionEnd === box.value.length;

            if (event.key === 'Backspace' && index > 0 && atStart) {
                event.preventDefault();

                const previous = this.box(index - 1);

                previous.value = previous.value.slice(0, -1);
                this.focusBox(index - 1, 'end');
                this.emit();
            } else if (event.key === 'ArrowLeft' && index > 0 && atStart) {
                event.preventDefault();
                this.focusBox(index - 1, 'end');
            } else if (event.key === 'ArrowRight' && index < this.config.groups.length - 1 && atEnd) {
                event.preventDefault();
                this.focusBox(index + 1, 0);
            }
        },
    }));

    /**
     * PIN pad. `value` is the x-modelable digits. Submitting (OK, Enter, or
     * reaching config.max with autoSubmit) dispatches `wb-pin-submit` and, when
     * config.submit names a Livewire method, calls it once the bound value has
     * reached Livewire. Keys are ignored while disabled or a submit runs.
     */
    window.Alpine.data('wbPinPad', () => ({
        value: '',
        busy: false,

        get config() {
            return readConfig(this.$root);
        },

        init() {
            this.$watch('value', (value) => {
                const digits = String(value ?? '').replace(/\D/g, '').slice(0, this.config.max);

                if (value !== null && value !== digits) {
                    this.value = digits;
                }
            });

            if (this.config.autofocus && ! this.config.disabled) {
                this.$nextTick(() => this.$root.focus());
            }
        },

        digits() {
            return String(this.value ?? '');
        },

        length() {
            return this.digits().length;
        },

        shown() {
            return Math.min(this.config.max, Math.max(this.config.min, this.length()));
        },

        dotVisible(position) {
            return position <= this.shown();
        },

        dotClass(position) {
            return { 'is-filled': this.length() >= position };
        },

        busyState() {
            return this.busy ? 'true' : 'false';
        },

        submitDisabled() {
            return this.length() < this.config.min ? 'true' : 'false';
        },

        status() {
            return this.config.status.replace(':count', this.length()).replace(':max', this.config.max);
        },

        locked() {
            return this.config.disabled || this.busy;
        },

        press(digit) {
            if (this.locked() || this.length() >= this.config.max) {
                return;
            }

            this.value = this.digits() + String(digit);

            if (this.config.autoSubmit && this.length() === this.config.max) {
                this.done();
            }
        },

        erase() {
            if (! this.locked()) {
                this.value = this.digits().slice(0, -1);
            }
        },

        clear() {
            if (! this.locked()) {
                this.value = '';
            }
        },

        done() {
            if (this.locked() || this.length() < this.config.min) {
                return;
            }

            const value = this.digits();

            // Wait a tick so x-modelable has handed the value to wire:model first.
            this.$nextTick(() => {
                this.$dispatch('wb-pin-submit', { value });

                if (this.config.submit && typeof this.$wire !== 'undefined') {
                    this.busy = true;

                    Promise.resolve(this.$wire.$call(this.config.submit)).finally(() => {
                        this.busy = false;
                    });
                }
            });
        },

        keydown(event) {
            if (this.config.disabled || event.ctrlKey || event.metaKey || event.altKey) {
                return;
            }

            const target = event.target;
            const insidePad = this.$root.contains(target);
            const typing = target instanceof HTMLElement
                && (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName));

            // With global keys: leave other fields alone and stay quiet while hidden (e.g. a closed modal).
            if ((typing && ! insidePad) || this.$root.getClientRects().length === 0) {
                return;
            }

            // Enter / Space on a focused key button press that button natively.
            if ((event.key === 'Enter' || event.key === ' ') && target instanceof HTMLButtonElement && insidePad) {
                return;
            }

            if (/^\d$/.test(event.key)) {
                event.preventDefault();
                this.press(event.key);
            } else if (event.key === 'Backspace' || event.key === 'Delete') {
                event.preventDefault();
                this.erase();
            } else if (event.key === 'Escape' && this.length() > 0) {
                event.preventDefault();
                this.clear();
            } else if (event.key === 'Enter') {
                event.preventDefault();
                this.done();
            }
        },
    }));

    /**
     * Theme toggle. Cycles light -> dark (-> auto when enabled), persists the
     * choice and applies data-bs-theme on <html>. The layout's pre-paint
     * snippet applies the stored theme before first paint.
     */
    window.Alpine.data('wbThemeToggle', () => {
        const system = window.matchMedia('(prefers-color-scheme: dark)');
        let onSystemChange = null;

        return {
            theme: 'light',
            systemDark: system.matches,

            init() {
                this.theme = readStoredTheme() ?? readConfig(this.$root).default ?? 'light';
                applyTheme(this.theme);

                onSystemChange = () => {
                    this.systemDark = system.matches;

                    if (this.theme === 'auto') {
                        applyTheme('auto');
                    }
                };
                system.addEventListener('change', onSystemChange);
            },

            toggle() {
                const order = readConfig(this.$root).withAuto ? ['light', 'dark', 'auto'] : ['light', 'dark'];
                const next = order[(order.indexOf(this.theme) + 1) % order.length];

                this.theme = next;
                storeTheme(next);
                applyTheme(next);
            },

            isDark() {
                return this.theme === 'dark' || (this.theme === 'auto' && this.systemDark);
            },

            isLight() {
                return ! this.isDark();
            },

            destroy() {
                system.removeEventListener('change', onSystemChange);
            },
        };
    });
};

document.addEventListener('alpine:init', register);

if (window.Alpine) {
    register();

    // The script arrived after Livewire started: set up the components that were skipped (their data is empty).
    // Setting up an outer one sets up what is inside it, so look at each element when its turn comes.
    document.querySelectorAll('[x-data^="wb"]').forEach((el) => {
        if (el._x_dataStack && Object.keys(el._x_dataStack[0]).length === 0) {
            window.Alpine.destroyTree(el);
            window.Alpine.initTree(el);
        }
    });
}

/** A thumb whose image fails to load shows its initials or icon instead (an onerror attribute needs an unsafe CSP). */
const THUMB_IMAGE = '.wb-thumb > img';

document.addEventListener('error', (event) => {
    if (event.target instanceof HTMLImageElement && event.target.matches(THUMB_IMAGE)) {
        event.target.remove();
    }
}, true);

// Images that failed before this script ran. An SVG without a size also reports no width, so ask decode().
document.querySelectorAll(THUMB_IMAGE).forEach((image) => {
    if (image.complete && image.naturalWidth === 0) {
        image.decode().catch(() => image.remove());
    }
});
