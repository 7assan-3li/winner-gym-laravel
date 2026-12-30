@php
    $ceConfig = [
        'initialDraft' => $initialDraft,
        'presets' => $presets,
        'clauseLibrary' => $clauseLibrary,
        'placeholderGroups' => $placeholderGroups,
        'placeholders' => $placeholders,
        'previewContext' => $previewContext,
        'gymMeta' => $gymMeta,
        'maxClauses' => $maxClauses,
        'maxItemsPerClause' => $maxItemsPerClause,
        'maxImportChars' => $maxImportChars,
    ];
    $ceConfigJson = json_encode($ceConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
@endphp

<div class="wg-page wg-ce-root" dir="rtl">
    <style>
        .wg-ce-root {
            --ce-surface: var(--wg-panel, #0f172a);
            --ce-surface-2: var(--wg-panel-2, #111c30);
            --ce-border: var(--wg-border, rgba(148, 163, 184, 0.22));
            --ce-text: var(--wg-text, #f1f5f9);
            --ce-muted: var(--wg-muted, #94a3b8);
            --ce-primary: var(--wg-primary, #167fff);
            --ce-success: var(--wg-success, #10b981);
            --ce-warning: var(--wg-warning, #f59e0b);
            --ce-danger: var(--wg-danger, #ef4444);
        }
        .wg-ce-quickbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
            padding: 12px 14px;
        }
        .wg-ce-presets {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .wg-ce-preset-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            border: 1px solid var(--ce-border);
            background: var(--ce-surface-2);
            color: var(--ce-text);
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: border-color .15s ease, background .15s ease, transform .12s ease;
        }
        .wg-ce-preset-btn:hover {
            border-color: var(--ce-primary);
            transform: translateY(-1px);
        }
        .wg-ce-preset-btn.is-active {
            border-color: var(--ce-primary);
            background: color-mix(in srgb, var(--ce-primary) 16%, transparent);
            color: var(--ce-primary);
        }
        .wg-ce-preset-tag {
            font-size: 10px;
            font-weight: 800;
            padding: 1px 6px;
            border-radius: 999px;
            background: color-mix(in srgb, var(--ce-primary) 15%, transparent);
            color: var(--ce-primary);
        }
        .wg-ce-mobile-switch {
            display: none;
            gap: 8px;
            margin-bottom: 12px;
            padding: 4px;
            border-radius: 10px;
            background: var(--ce-surface);
            border: 1px solid var(--ce-border);
        }
        .wg-ce-mobile-switch button {
            flex: 1;
            padding: 8px 12px;
            border-radius: 8px;
            border: 0;
            background: transparent;
            color: var(--ce-muted);
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }
        .wg-ce-mobile-switch button.is-active {
            background: var(--ce-primary);
            color: #fff;
        }
        .wg-ce-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.02fr) minmax(360px, 0.98fr);
            gap: 16px;
            align-items: start;
        }
        .wg-ce-tabs {
            display: flex;
            gap: 6px;
            padding: 6px;
            border-radius: 12px;
            background: var(--ce-surface-2);
            border: 1px solid var(--ce-border);
            margin-bottom: 12px;
        }
        .wg-ce-tab {
            flex: 1;
            padding: 8px 10px;
            border-radius: 8px;
            border: 0;
            background: transparent;
            color: var(--ce-muted);
            font-size: 12.5px;
            font-weight: 800;
            cursor: pointer;
            transition: background .15s ease, color .15s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .wg-ce-tab:hover {
            color: var(--ce-text);
        }
        .wg-ce-tab.is-active {
            background: var(--ce-primary);
            color: #ffffff;
            box-shadow: 0 2px 8px color-mix(in srgb, var(--ce-primary) 30%, transparent);
        }
        .wg-ce-accordion {
            display: grid;
            gap: 10px;
        }
        .wg-ce-clause-card {
            border: 1px solid var(--ce-border);
            border-radius: 12px;
            background: var(--ce-surface-2);
            overflow: visible;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .wg-ce-clause-card.is-open {
            border-color: var(--ce-primary);
            box-shadow: 0 0 0 2px color-mix(in srgb, var(--ce-primary) 16%, transparent);
        }
        .wg-ce-clause-head {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 11px 13px;
            background: transparent;
            border: 0;
            color: var(--ce-text);
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            text-align: right;
        }
        .wg-ce-clause-head-title {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
            flex: 1;
        }
        .wg-ce-clause-num {
            width: 24px;
            height: 24px;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 900;
            flex-shrink: 0;
            background: color-mix(in srgb, var(--ce-primary) 15%, transparent);
            color: var(--ce-primary);
        }
        .wg-ce-clause-preview {
            font-size: 11px;
            color: var(--ce-muted);
            font-weight: 500;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: block;
            margin-top: 2px;
        }
        .wg-ce-clause-body {
            padding: 0 13px 13px;
            display: grid;
            gap: 10px;
            border-top: 1px dashed var(--ce-border);
            padding-top: 12px;
        }
        .wg-ce-field-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 5px;
        }
        .wg-ce-field-head label {
            margin: 0 !important;
        }
        .wg-ce-token-wrap {
            position: relative;
            display: inline-block;
        }
        .wg-ce-token-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            border: 1px solid color-mix(in srgb, var(--ce-primary) 45%, transparent);
            background: color-mix(in srgb, var(--ce-primary) 11%, transparent);
            color: var(--ce-primary);
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            transition: background .15s ease;
        }
        .wg-ce-token-btn:hover {
            background: color-mix(in srgb, var(--ce-primary) 20%, transparent);
        }
        .wg-ce-token-menu {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            z-index: 60;
            width: 280px;
            max-width: calc(100vw - 44px);
            max-height: 310px;
            overflow-y: auto;
            border-radius: 12px;
            border: 1px solid var(--ce-border);
            background: var(--ce-surface);
            box-shadow: 0 18px 40px rgba(2, 6, 23, 0.35);
            padding: 10px;
            display: grid;
            gap: 10px;
        }
        .wg-ce-token-group-title {
            font-size: 11px;
            font-weight: 800;
            color: var(--ce-muted);
            margin-bottom: 5px;
        }
        .wg-ce-token-list {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }
        .wg-ce-token-chip {
            padding: 4px 9px;
            border-radius: 7px;
            border: 1px solid var(--ce-border);
            background: var(--ce-surface-2);
            color: var(--ce-text);
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            transition: border-color .12s ease, background .12s ease;
        }
        .wg-ce-token-chip:hover {
            border-color: var(--ce-primary);
            background: color-mix(in srgb, var(--ce-primary) 16%, transparent);
            color: var(--ce-primary);
        }
        .wg-ce-hint {
            font-size: 11px;
            color: var(--ce-muted);
            line-height: 1.55;
            background: color-mix(in srgb, var(--ce-primary) 7%, transparent);
            border: 1px dashed color-mix(in srgb, var(--ce-primary) 28%, transparent);
            border-radius: 8px;
            padding: 7px 10px;
        }
        .wg-ce-toggle-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px 12px;
            border-radius: 10px;
            border: 1px solid var(--ce-border);
            background: var(--ce-surface-2);
            cursor: pointer;
        }
        .wg-ce-toggle-card strong {
            display: block;
            font-size: 12.5px;
            color: var(--ce-text);
        }
        .wg-ce-toggle-card small {
            display: block;
            font-size: 10.5px;
            color: var(--ce-muted);
            margin-top: 2px;
        }
        .wg-ce-toggle-card input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--ce-primary);
            cursor: pointer;
            flex-shrink: 0;
        }
        .wg-ce-group-box {
            border: 1px solid var(--ce-border);
            border-radius: 12px;
            background: var(--ce-surface-2);
            padding: 12px;
            display: grid;
            gap: 10px;
        }
        .wg-ce-group-title {
            font-size: 13px;
            font-weight: 800;
            color: var(--ce-text);
            margin: 0;
        }
        .wg-ce-preview-pane {
            position: sticky;
            top: 14px;
            display: grid;
            gap: 10px;
        }
        .wg-ce-paper-scroll {
            max-height: 76vh;
            overflow-y: auto;
            padding: 4px;
            border-radius: 10px;
            background: rgba(148, 163, 184, 0.14);
        }
        .wg-ce-paper {
            background: #ffffff;
            color: #0f172a;
            border: 3.5px double #0f172a;
            border-radius: 4px;
            padding: 16px 18px;
            font-size: 10.8px;
            line-height: 1.65;
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.12);
        }
        .wg-ce-paper [data-clickable] {
            position: relative;
            border-radius: 6px;
            padding: 4px 6px;
            margin: -4px -6px;
            border: 1.5px solid transparent;
            cursor: pointer;
            transition: background .15s ease, border-color .15s ease;
        }
        .wg-ce-paper [data-clickable]:hover {
            background: rgba(22, 127, 255, 0.06);
            border-color: rgba(22, 127, 255, 0.45);
        }
        .wg-ce-paper [data-clickable].is-selected {
            background: rgba(22, 127, 255, 0.10);
            border-color: #167fff;
        }
        .wg-ce-paper [data-clickable]::after {
            content: 'اضغط للتعديل';
            position: absolute;
            top: -10px;
            left: 6px;
            font-size: 9px;
            font-weight: 800;
            padding: 1px 6px;
            border-radius: 999px;
            background: #167fff;
            color: #fff;
            opacity: 0;
            pointer-events: none;
            transition: opacity .15s ease;
        }
        .wg-ce-paper [data-clickable]:hover::after {
            opacity: 1;
        }
        .wg-ce-paper-clause {
            margin-bottom: 9px;
        }
        .wg-ce-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
        }
        .wg-ce-status-pill.is-clean {
            background: color-mix(in srgb, var(--ce-success) 16%, transparent);
            color: var(--ce-success);
        }
        .wg-ce-status-pill.is-dirty {
            background: color-mix(in srgb, var(--ce-warning) 18%, transparent);
            color: var(--ce-warning);
        }
        .wg-ce-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 1200;
            background: rgba(2, 6, 23, 0.72);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .wg-ce-modal {
            width: 100%;
            max-width: 720px;
            max-height: 88vh;
            overflow-y: auto;
            border-radius: 16px;
            border: 1px solid var(--ce-border);
            background: var(--ce-surface);
            color: var(--ce-text);
            padding: 20px;
            display: grid;
            gap: 14px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
        }
        .wg-ce-library-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 10px;
        }
        .wg-ce-library-card {
            border: 1px solid var(--ce-border);
            border-radius: 12px;
            background: var(--ce-surface-2);
            padding: 12px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 8px;
        }
        .wg-ce-toast {
            position: fixed;
            bottom: 20px;
            left: 20px;
            z-index: 1300;
            padding: 10px 16px;
            border-radius: 10px;
            background: #0f172a;
            color: #f8fafc;
            font-size: 12.5px;
            font-weight: 800;
            border: 1px solid rgba(56, 189, 248, 0.4);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
        }
        .wg-ce-paper .data-value {
            font-weight: 800;
            color: #000;
            border-bottom: 1px dotted #000;
            padding: 0 3px;
        }
        @media (max-width: 1024px) {
            .wg-ce-mobile-switch {
                display: flex;
            }
            .wg-ce-layout {
                grid-template-columns: minmax(0, 1fr);
            }
            .wg-ce-preview-pane {
                position: static;
            }
            .wg-ce-hide-mobile {
                display: none !important;
            }
        }
    </style>

    <div
        wire:ignore
        x-data="{
            draft: { clauses: [] },
            savedSnapshot: '',
            presets: [],
            clauseLibrary: [],
            placeholderGroups: [],
            placeholders: {},
            labelToKey: {},
            previewVars: {},
            previewDate: { day: '01', month: '01', year: '2026' },
            gymMeta: {},
            maxClauses: 20,
            maxItemsPerClause: 10,
            maxImportChars: 20000,
            activeTab: 'clauses',
            activeClause: 0,
            activeSection: 'clause-0',
            mobileView: 'editor',
            activePreset: '',
            openTokenMenu: null,
            showLibraryModal: false,
            showImportModal: false,
            importText: '',
            importPreview: [],
            importTruncated: false,
            importError: '',
            importing: false,
            saving: false,
            resetting: false,
            isDirty: false,
            flashMessage: '',
            errorMessages: [],
            toast: '',
            toastTimer: null,

            init() {
                try {
                    const cfg = JSON.parse(this.$refs.ceConfig.textContent);
                    this.presets = cfg.presets || [];
                    this.clauseLibrary = cfg.clauseLibrary || [];
                    this.placeholderGroups = cfg.placeholderGroups || [];
                    this.placeholders = cfg.placeholders || {};
                    Object.keys(this.placeholders).forEach((k) => {
                        this.labelToKey[this.placeholders[k]] = k;
                    });
                    const ctx = cfg.previewContext || {};
                    this.previewVars = Object.assign({}, ctx.vars || {});
                    this.previewDate = {
                        day: ctx.dayNumber || '01',
                        month: ctx.monthNumber || '01',
                        year: ctx.yearNumber || '2026',
                    };
                    this.gymMeta = cfg.gymMeta || {};
                    this.maxClauses = Number(cfg.maxClauses || 20);
                    this.maxItemsPerClause = Number(cfg.maxItemsPerClause || 10);
                    this.maxImportChars = Number(cfg.maxImportChars || 20000);
                    this.draft = this.clone(cfg.initialDraft || { clauses: [] });
                    this.savedSnapshot = JSON.stringify(this.draft);
                    this.detectActivePreset();
                } catch (e) {
                    this.errorMessages = ['تعذر تحميل بيانات المحرر. أعد تحميل الصفحة.'];
                }

                this.$watch('draft', () => {
                    this.previewVars.country_name = this.draft.country_name || 'الجمهورية اليمنية';
                    this.isDirty = JSON.stringify(this.draft) !== this.savedSnapshot;
                    this.detectActivePreset();
                }, { deep: true });
            },

            clone(obj) {
                return JSON.parse(JSON.stringify(obj));
            },

            showToast(msg) {
                this.toast = msg;
                if (this.toastTimer) clearTimeout(this.toastTimer);
                this.toastTimer = setTimeout(() => { this.toast = ''; }, 2400);
            },

            detectActivePreset() {
                const current = JSON.stringify(this.draft);
                const match = this.presets.find((p) => JSON.stringify(p.draft) === current);
                this.activePreset = match ? match.key : '';
            },

            applyPreset(preset) {
                if (!preset || !preset.draft) return;
                if (this.isDirty && !confirm('سيتم استبدال تعديلاتك غير المحفوظة بقالب «' + preset.name + '». هل تريد المتابعة؟')) {
                    return;
                }
                this.draft = this.clone(preset.draft);
                this.activeClause = 0;
                this.activeTab = 'clauses';
                this.activeSection = 'clause-0';
                this.errorMessages = [];
                this.showToast('تم تطبيق قالب: ' + preset.name + ' — اضغط حفظ العقد لاعتماده');
            },

            renumberClauseTitle(title, num) {
                const clean = String(title || '').replace(/^\s*[0-9٠-٩]+\s*[-–—\.\)]\s*/u, '').trim() || 'بند جديد';
                return num + '- ' + clean;
            },

            renumberAllClauses() {
                this.draft.clauses.forEach((c, idx) => {
                    c.title = this.renumberClauseTitle(c.title, idx + 1);
                });
            },

            makeClauseId() {
                return 'clause-' + Date.now() + '-' + Math.random().toString(36).slice(2, 6);
            },

            addBlankClause() {
                if (this.draft.clauses.length >= this.maxClauses) {
                    this.showToast('وصلت للحد الأقصى للبنود (' + this.maxClauses + ')');
                    return;
                }
                const num = this.draft.clauses.length + 1;
                this.draft.clauses.push({
                    id: this.makeClauseId(),
                    title: num + '- بند جديد',
                    body: '',
                });
                this.activeClause = this.draft.clauses.length - 1;
                this.activeTab = 'clauses';
                this.activeSection = 'clause-' + this.activeClause;
                this.$nextTick(() => {
                    const el = document.getElementById('ce-clause-body-' + this.activeClause);
                    if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); el.focus(); }
                });
            },

            addLibraryClause(item) {
                if (this.draft.clauses.length >= this.maxClauses) {
                    this.showToast('وصلت للحد الأقصى للبنود (' + this.maxClauses + ')');
                    return;
                }
                const num = this.draft.clauses.length + 1;
                this.draft.clauses.push({
                    id: this.makeClauseId(),
                    title: this.renumberClauseTitle(item.title, num),
                    body: item.body,
                });
                this.showLibraryModal = false;
                this.activeClause = this.draft.clauses.length - 1;
                this.activeTab = 'clauses';
                this.activeSection = 'clause-' + this.activeClause;
                this.showToast('أُضيف بند: ' + item.title);
                this.$nextTick(() => {
                    const el = document.getElementById('ce-clause-body-' + this.activeClause);
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                });
            },

            removeClause(idx) {
                if (this.draft.clauses.length <= 1) {
                    this.showToast('يجب الإبقاء على بند واحد على الأقل داخل العقد');
                    return;
                }
                if (!confirm('حذف هذا البند من العقد؟')) return;
                this.draft.clauses.splice(idx, 1);
                this.renumberAllClauses();
                this.activeClause = Math.max(0, Math.min(this.activeClause, this.draft.clauses.length - 1));
                this.activeSection = 'clause-' + this.activeClause;
            },

            moveClause(idx, delta) {
                const target = idx + delta;
                if (target < 0 || target >= this.draft.clauses.length) return;
                const copy = this.draft.clauses.slice();
                const moved = copy.splice(idx, 1)[0];
                copy.splice(target, 0, moved);
                this.draft.clauses = copy;
                this.renumberAllClauses();
                this.activeClause = target;
                this.activeSection = 'clause-' + target;
            },

            toggleTokenMenu(id) {
                this.openTokenMenu = this.openTokenMenu === id ? null : id;
            },

            insertTokenInto(inputId, token, clauseIdx, fieldKey) {
                const el = document.getElementById(inputId);
                if (el && typeof el.value === 'string') {
                    const start = typeof el.selectionStart === 'number' ? el.selectionStart : el.value.length;
                    const end = typeof el.selectionEnd === 'number' ? el.selectionEnd : el.value.length;
                    const nextVal = el.value.slice(0, start) + token + el.value.slice(end);
                    if (typeof clauseIdx === 'number' && this.draft.clauses[clauseIdx]) {
                        this.draft.clauses[clauseIdx][fieldKey || 'body'] = nextVal;
                    } else if (fieldKey) {
                        this.draft[fieldKey] = nextVal;
                    }
                    this.$nextTick(() => {
                        el.focus();
                        const pos = start + token.length;
                        if (typeof el.setSelectionRange === 'function') {
                            el.setSelectionRange(pos, pos);
                        }
                    });
                } else {
                    if (typeof clauseIdx === 'number' && this.draft.clauses[clauseIdx]) {
                        const k = fieldKey || 'body';
                        this.draft.clauses[clauseIdx][k] = (this.draft.clauses[clauseIdx][k] || '') + token;
                    } else if (fieldKey) {
                        this.draft[fieldKey] = (this.draft[fieldKey] || '') + token;
                    }
                }
                this.openTokenMenu = null;
                this.showToast('أُدرج البيان التلقائي: ' + token);
            },

            focusSection(tab, section, focusId, clauseIdx) {
                this.mobileView = 'editor';
                this.activeTab = tab;
                this.activeSection = section;
                if (typeof clauseIdx === 'number') {
                    this.activeClause = clauseIdx;
                }
                this.$nextTick(() => {
                    if (!focusId) return;
                    const el = document.getElementById(focusId);
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        if (typeof el.focus === 'function' && !el.disabled) {
                            el.focus();
                        }
                    }
                });
            },

            escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/\x22/g, '&quot;')
                    .replace(/\x27/g, '&#039;');
            },

            canonicalize(text) {
                return String(text ?? '').replace(/«\s*([^«»]+?)\s*»/gu, (match, label) => {
                    const key = this.labelToKey[String(label).trim()];
                    return key ? '{' + key + '}' : match;
                });
            },

            renderText(raw, style) {
                const escaped = this.escapeHtml(this.canonicalize(raw));
                const rendered = escaped.replace(/\{([a-z0-9_]+)\}/g, (match, key) => {
                    if (!Object.prototype.hasOwnProperty.call(this.placeholders, key)) return match;
                    if (!Object.prototype.hasOwnProperty.call(this.previewVars, key)) return match;
                    const val = this.escapeHtml(this.previewVars[key]);
                    if (style === 'value') return '<span class=\'data-value\'>' + val + '</span>';
                    if (style === 'plain') return val;
                    return '<strong>' + val + '</strong>';
                });
                return rendered.replace(/\r\n|\r|\n/g, '<br>');
            },

            splitOptionalLabel(line) {
                const idx = line.indexOf(':');
                if (idx < 2 || idx > 52) return ['', line];
                const candidate = line.slice(0, idx).trim();
                const rest = line.slice(idx + 1);
                if (!rest || !/^\s+/u.test(rest)) return ['', line];
                const restTrimmed = rest.trim();
                if (!restTrimmed) return ['', line];
                if (/[،.؟!{}«»]/u.test(candidate)) return ['', line];
                if (candidate.split(/\s+/u).length > 5) return ['', line];
                return [candidate + ':', restTrimmed];
            },

            parseBodyItems(body) {
                const lines = String(body || '').replace(/\r\n|\r/g, '\n').split('\n').map((l) => l.trim()).filter(Boolean);
                if (lines.length === 0) return [];
                let finalLines = lines;
                if (lines.length > this.maxItemsPerClause) {
                    finalLines = lines.slice(0, this.maxItemsPerClause - 1);
                    finalLines.push(lines.slice(this.maxItemsPerClause - 1).join('\n'));
                }
                return finalLines.map((line) => {
                    const pair = this.splitOptionalLabel(line);
                    return { label: pair[0], text: pair[1] };
                });
            },

            isExtendedFlow() {
                let clauseCount = 0;
                let itemCount = 0;
                let totalChars = 0;
                (this.draft.clauses || []).forEach((c) => {
                    clauseCount++;
                    totalChars += String(c.title || '').length;
                    const items = this.parseBodyItems(c.body);
                    items.forEach((it) => {
                        itemCount++;
                        totalChars += String(it.label || '').length + String(it.text || '').length;
                    });
                });
                if (clauseCount > 5 || itemCount > 10 || totalChars > 1750) return true;
                return Boolean(this.draft.show_financial_summary) && (clauseCount > 4 || itemCount > 8 || totalChars > 1400);
            },

            async runImportPreview() {
                this.importError = '';
                this.importPreview = [];
                this.importTruncated = false;
                if (!this.importText.trim()) {
                    this.importError = 'الرجاء لصق نص البنود أولاً.';
                    return;
                }
                this.importing = true;
                try {
                    const res = await this.$wire.importClausesFromText(this.importText);
                    if (!res || !res.ok) {
                        this.importError = (res && res.error) ? res.error : 'تعذر تحليل النص الملصوق.';
                        return;
                    }
                    this.importPreview = res.clauses || [];
                    this.importTruncated = Boolean(res.truncated);
                } catch (e) {
                    this.importError = 'حدث خطأ أثناء تحليل النص. حاول مرة أخرى.';
                } finally {
                    this.importing = false;
                }
            },

            applyImported(mode) {
                if (!this.importPreview.length) return;
                if (mode === 'replace') {
                    this.draft.clauses = this.clone(this.importPreview);
                } else {
                    const available = this.maxClauses - this.draft.clauses.length;
                    if (available <= 0) {
                        this.importError = 'وصلت للحد الأقصى للبنود (' + this.maxClauses + ').';
                        return;
                    }
                    this.draft.clauses = this.draft.clauses.concat(this.clone(this.importPreview.slice(0, available)));
                }
                this.renumberAllClauses();
                this.showImportModal = false;
                this.importText = '';
                this.importPreview = [];
                this.importTruncated = false;
                this.activeTab = 'clauses';
                this.activeClause = 0;
                this.showToast(mode === 'replace' ? 'تم استبدال البنود بالنص المستورد — اضغط حفظ العقد' : 'تمت إضافة البنود المستوردة — اضغط حفظ العقد');
            },

            async saveNow() {
                if (this.saving) return;
                this.saving = true;
                this.errorMessages = [];
                this.flashMessage = '';
                try {
                    const res = await this.$wire.saveTemplate(this.clone(this.draft));
                    if (!res || !res.ok) {
                        this.errorMessages = (res && res.errors && res.errors.length) ? res.errors : ['تعذر حفظ القالب. راجع الحقول المطلوبة.'];
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        return;
                    }
                    if (res.draft) {
                        this.draft = this.clone(res.draft);
                        this.savedSnapshot = JSON.stringify(this.draft);
                        this.isDirty = false;
                    }
                    this.flashMessage = res.message || 'تم حفظ العقد بنجاح.';
                    this.showToast('✓ تم حفظ وتعميم عقد الاشتراك');
                } catch (e) {
                    this.errorMessages = ['حدث خطأ غير متوقع أثناء الحفظ. تأكد من اتصالك وأعد المحاولة.'];
                } finally {
                    this.saving = false;
                }
            },

            async resetToOfficial() {
                if (this.resetting) return;
                if (!confirm('هل أنت متأكد من استعادة النص الرسمي الافتراضي للعقد؟ سيتم استبدال تعديلاتك الحالية.')) {
                    return;
                }
                this.resetting = true;
                this.errorMessages = [];
                try {
                    await this.$wire.resetDefaults();
                } catch (e) {
                    this.errorMessages = ['تعذر استعادة القالب الافتراضي.'];
                } finally {
                    this.resetting = false;
                }
            },

            handleSynced(detail) {
                if (detail && detail.draft) {
                    this.draft = this.clone(detail.draft);
                    this.savedSnapshot = JSON.stringify(this.draft);
                    this.isDirty = false;
                }
                if (detail && detail.message) {
                    this.flashMessage = detail.message;
                    this.showToast('✓ ' + detail.message);
                }
            },

            clausePreviewLine(body) {
                const line = String(body || '').split('\n').map((l) => l.trim()).find(Boolean) || 'فارغ — اضغط للكتابة';
                return line.length > 68 ? line.slice(0, 68) + '...' : line;
            }
        }"
        @contract-template-synced.window="handleSynced($event.detail)"
        @beforeunload.window="if (isDirty) { $event.preventDefault(); $event.returnValue = ''; }"
        @click.outside="openTokenMenu = null"
    >
        <script type="application/json" x-ref="ceConfig">{!! $ceConfigJson !!}</script>

        {{-- Page Header --}}
        <div class="wg-page-head">
            <div>
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                    <h1 class="wg-title">تخصيص عقد اشتراك العضو</h1>
                    <span class="wg-ce-status-pill" :class="isDirty ? 'is-dirty' : 'is-clean'">
                        <span x-text="isDirty ? '● تعديلات غير محفوظة' : '✓ محفوظ ومعمّم'"></span>
                    </span>
                </div>
                <div class="wg-subtitle">اضغط على أي جزء في ورقة العقد لتعديله فوراً، أو اختر قالباً/بنداً جاهزاً بضغطة زر — دون أي أكواد معقّدة.</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                <a href="{{ route('admin.contract-template.preview') }}" target="_blank" rel="noopener" class="wg-btn">معاينة الطباعة (A4) ↗</a>
                <button
                    type="button"
                    class="wg-btn"
                    @click="resetToOfficial()"
                    :disabled="resetting || saving"
                >
                    <span x-show="!resetting">استعادة الافتراضي</span>
                    <span x-show="resetting" x-cloak>جارٍ الاستعادة...</span>
                </button>
                <button
                    type="button"
                    class="wg-btn wg-btn-primary"
                    @click="saveNow()"
                    :disabled="saving || resetting"
                >
                    <span x-show="!saving">حفظ العقد</span>
                    <span x-show="saving" x-cloak>جارٍ الحفظ...</span>
                </button>
            </div>
        </div>

        @include('livewire.admin._tabs')

        <div x-show="flashMessage" x-cloak class="wg-flash" x-text="flashMessage"></div>

        <div x-show="errorMessages.length > 0" x-cloak class="wg-errors">
            <template x-for="(err, idx) in errorMessages" :key="'err-' + idx">
                <div x-text="err"></div>
            </template>
        </div>

        {{-- Quick Presets + Library + Smart Import Bar --}}
        <div class="wg-card wg-ce-quickbar">
            <div class="wg-ce-presets">
                <span class="wg-muted" style="font-size:12px;font-weight:800">قوالب جاهزة:</span>
                <template x-for="preset in presets" :key="preset.key">
                    <button
                        type="button"
                        class="wg-ce-preset-btn"
                        :class="{ 'is-active': activePreset === preset.key }"
                        @click="applyPreset(preset)"
                        :title="preset.description"
                    >
                        <span x-text="preset.name"></span>
                        <span class="wg-ce-preset-tag" x-text="preset.badge"></span>
                    </button>
                </template>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button
                    type="button"
                    class="wg-btn wg-btn-sm wg-btn-primary"
                    @click="showLibraryModal = true"
                    :disabled="draft.clauses.length >= maxClauses"
                >
                    ＋ إضافة بند جاهز
                </button>
                <button
                    type="button"
                    class="wg-btn wg-btn-sm"
                    @click="showImportModal = true; importError = '';"
                >
                    لصق بنود من Word / نص
                </button>
            </div>
        </div>

        {{-- Mobile/Tablet Switch --}}
        <div class="wg-ce-mobile-switch">
            <button type="button" :class="{ 'is-active': mobileView === 'editor' }" @click="mobileView = 'editor'">التعديل</button>
            <button type="button" :class="{ 'is-active': mobileView === 'preview' }" @click="mobileView = 'preview'">ورقة العقد (A4)</button>
        </div>

        <div class="wg-ce-layout">
            {{-- ================= EDITOR PANEL ================= --}}
            <section class="wg-card wg-card-pad" :class="{ 'wg-ce-hide-mobile': mobileView !== 'editor' }">
                <div class="wg-ce-tabs" role="tablist">
                    <button type="button" class="wg-ce-tab" :class="{ 'is-active': activeTab === 'clauses' }" @click="activeTab = 'clauses'">
                        <span>البنود</span>
                        <span style="opacity:.8;font-size:11px" x-text="'(' + draft.clauses.length + ')'"></span>
                    </button>
                    <button type="button" class="wg-ce-tab" :class="{ 'is-active': activeTab === 'basics' }" @click="activeTab = 'basics'">الأساسيات</button>
                    <button type="button" class="wg-ce-tab" :class="{ 'is-active': activeTab === 'advanced' }" @click="activeTab = 'advanced'">متقدم</button>
                </div>

                {{-- TAB 1: CLAUSES (DEFAULT) --}}
                <div x-show="activeTab === 'clauses'" style="display:grid;gap:12px">
                    <div class="wg-ce-hint">
                        كل <strong>سطر جديد</strong> يتحول تلقائياً إلى فقرة مرتبة في الطباعة. وإذا بدأت السطر بعنوان قصير ينتهي بنقطتين مثل <strong>سياسة التجميد:</strong> فسيظهر بالخط العريض تلقائياً.
                    </div>

                    <div class="wg-ce-accordion">
                        <template x-for="(clause, cIdx) in draft.clauses" :key="clause.id">
                            <div class="wg-ce-clause-card" :class="{ 'is-open': activeClause === cIdx }">
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:4px">
                                    <button type="button" class="wg-ce-clause-head" @click="activeClause = (activeClause === cIdx ? -1 : cIdx); activeSection = 'clause-' + cIdx">
                                        <span class="wg-ce-clause-head-title">
                                            <span class="wg-ce-clause-num" x-text="cIdx + 1"></span>
                                            <span style="min-width:0;flex:1">
                                                <span style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" x-text="clause.title || ('بند ' + (cIdx + 1))"></span>
                                                <span class="wg-ce-clause-preview" x-show="activeClause !== cIdx" x-text="clausePreviewLine(clause.body)"></span>
                                            </span>
                                        </span>
                                        <span style="font-size:12px;opacity:.65" x-text="activeClause === cIdx ? '▲' : '▼'"></span>
                                    </button>
                                </div>

                                <div class="wg-ce-clause-body" x-show="activeClause === cIdx" x-transition>
                                    <div>
                                        <div class="wg-ce-field-head">
                                            <label class="wg-label" :for="'ce-clause-title-' + cIdx">عنوان البند</label>
                                            <div style="display:flex;gap:4px">
                                                <button type="button" class="wg-btn wg-btn-sm" title="تحريك لأعلى" @click="moveClause(cIdx, -1)" :disabled="cIdx === 0">↑</button>
                                                <button type="button" class="wg-btn wg-btn-sm" title="تحريك لأسفل" @click="moveClause(cIdx, 1)" :disabled="cIdx === draft.clauses.length - 1">↓</button>
                                                <button type="button" class="wg-btn wg-btn-sm wg-btn-danger" title="حذف البند" @click="removeClause(cIdx)" :disabled="draft.clauses.length <= 1">حذف</button>
                                            </div>
                                        </div>
                                        <input
                                            type="text"
                                            class="wg-field"
                                            :id="'ce-clause-title-' + cIdx"
                                            x-model="clause.title"
                                            maxlength="255"
                                            placeholder="مثال: 1- سياسة الحضور والتدريب"
                                        >
                                    </div>

                                    <div>
                                        <div class="wg-ce-field-head">
                                            <label class="wg-label" :for="'ce-clause-body-' + cIdx">نص البند</label>
                                            <div class="wg-ce-token-wrap">
                                                <button type="button" class="wg-ce-token-btn" @click.stop="toggleTokenMenu('clause-' + cIdx)">
                                                    ＋ إدراج بيان تلقائي ▾
                                                </button>
                                                <div class="wg-ce-token-menu" x-show="openTokenMenu === 'clause-' + cIdx" x-cloak @click.stop>
                                                    <template x-for="group in placeholderGroups" :key="group.key">
                                                        <div>
                                                            <div class="wg-ce-token-group-title" x-text="group.title"></div>
                                                            <div class="wg-ce-token-list">
                                                                <template x-for="tok in group.items" :key="tok.key">
                                                                    <button
                                                                        type="button"
                                                                        class="wg-ce-token-chip"
                                                                        @click="insertTokenInto('ce-clause-body-' + cIdx, tok.token, cIdx, 'body')"
                                                                        x-text="tok.label"
                                                                    ></button>
                                                                </template>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                        <textarea
                                            class="wg-textarea"
                                            :id="'ce-clause-body-' + cIdx"
                                            x-model="clause.body"
                                            rows="5"
                                            maxlength="6000"
                                            placeholder="اكتب بنود هذه الفقرة بوضوح — اضغط «إدراج بيان تلقائي» لإضافة اسم المتدرب أو المبلغ أو التواريخ..."
                                        ></textarea>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div style="display:flex;gap:8px;flex-wrap:wrap">
                        <button type="button" class="wg-btn wg-btn-sm wg-btn-primary" @click="addBlankClause()" :disabled="draft.clauses.length >= maxClauses">
                            ＋ إضافة بند فارغ جديد
                        </button>
                        <button type="button" class="wg-btn wg-btn-sm" @click="showLibraryModal = true" :disabled="draft.clauses.length >= maxClauses">
                            ＋ اختيار من البنود الجاهزة
                        </button>
                    </div>
                </div>

                {{-- TAB 2: BASICS --}}
                <div x-show="activeTab === 'basics'" x-cloak style="display:grid;gap:12px">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px">
                        <label class="wg-ce-toggle-card">
                            <div>
                                <strong>إظهار البسملة</strong>
                                <small>أعلى يسار ترويسة الصفحة الأولى</small>
                            </div>
                            <input type="checkbox" x-model="draft.show_bismillah">
                        </label>
                        <label class="wg-ce-toggle-card">
                            <div>
                                <strong>جدول المبالغ والتقسيط</strong>
                                <small>الباقة، الإجمالي، المدفوع، المتبقي</small>
                            </div>
                            <input type="checkbox" x-model="draft.show_financial_summary">
                        </label>
                        <label class="wg-ce-toggle-card">
                            <div>
                                <strong>خانة «صادرة من» للهوية</strong>
                                <small>بجانب رقم البطاقة أو الجواز</small>
                            </div>
                            <input type="checkbox" x-model="draft.show_identity_issued_by">
                        </label>
                        <label class="wg-ce-toggle-card">
                            <div>
                                <strong>ترقيم الصفحات في التذييل</strong>
                                <small>مثال: (صفحة 1 من 2)</small>
                            </div>
                            <input type="checkbox" x-model="draft.show_page_numbers">
                        </label>
                    </div>

                    <div class="wg-ce-group-box">
                        <div>
                            <div class="wg-ce-field-head">
                                <label class="wg-label" for="ce-contract-title">عنوان العقد الرئيسي *</label>
                                <div class="wg-ce-token-wrap">
                                    <button type="button" class="wg-ce-token-btn" @click.stop="toggleTokenMenu('title')">＋ إدراج بيان ▾</button>
                                    <div class="wg-ce-token-menu" x-show="openTokenMenu === 'title'" x-cloak @click.stop>
                                        <template x-for="group in placeholderGroups" :key="'t-' + group.key">
                                            <div>
                                                <div class="wg-ce-token-group-title" x-text="group.title"></div>
                                                <div class="wg-ce-token-list">
                                                    <template x-for="tok in group.items" :key="'t-' + tok.key">
                                                        <button type="button" class="wg-ce-token-chip" @click="insertTokenInto('ce-contract-title', tok.token, null, 'contract_title')" x-text="tok.label"></button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <input type="text" id="ce-contract-title" class="wg-field" x-model="draft.contract_title" maxlength="200">
                        </div>

                        <div class="wg-two">
                            <div>
                                <label class="wg-label" for="ce-bismillah">نص البسملة <span x-show="draft.show_bismillah">*</span></label>
                                <input type="text" id="ce-bismillah" class="wg-field" x-model="draft.bismillah_text" :disabled="!draft.show_bismillah" maxlength="160">
                            </div>
                            <div>
                                <label class="wg-label" for="ce-country">اسم الدولة *</label>
                                <input type="text" id="ce-country" class="wg-field" x-model="draft.country_name" maxlength="120">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 3: ADVANCED (HEADER, PARTIES, SIGNATURES) --}}
                <div x-show="activeTab === 'advanced'" x-cloak style="display:grid;gap:12px">
                    <div class="wg-ce-group-box">
                        <h3 class="wg-ce-group-title">المقدمة والنص الافتتاحي</h3>
                        <div class="wg-two">
                            <div>
                                <label class="wg-label" for="ce-intro-bullet">عنوان المقدمة</label>
                                <input type="text" id="ce-intro-bullet" class="wg-field" x-model="draft.intro_bullet" maxlength="120">
                            </div>
                            <div>
                                <label class="wg-label" for="ce-intro-sub">العنوان الفرعي</label>
                                <input type="text" id="ce-intro-sub" class="wg-field" x-model="draft.intro_subtitle" maxlength="255">
                            </div>
                        </div>
                        <div>
                            <div class="wg-ce-field-head">
                                <label class="wg-label" for="ce-lead-text">النص الافتتاحي *</label>
                                <div class="wg-ce-token-wrap">
                                    <button type="button" class="wg-ce-token-btn" @click.stop="toggleTokenMenu('lead')">＋ إدراج بيان ▾</button>
                                    <div class="wg-ce-token-menu" x-show="openTokenMenu === 'lead'" x-cloak @click.stop>
                                        <template x-for="group in placeholderGroups" :key="'l-' + group.key">
                                            <div>
                                                <div class="wg-ce-token-group-title" x-text="group.title"></div>
                                                <div class="wg-ce-token-list">
                                                    <template x-for="tok in group.items" :key="'l-' + tok.key">
                                                        <button type="button" class="wg-ce-token-chip" @click="insertTokenInto('ce-lead-text', tok.token, null, 'lead_text')" x-text="tok.label"></button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <textarea id="ce-lead-text" class="wg-textarea" x-model="draft.lead_text" rows="2" maxlength="2000"></textarea>
                        </div>
                    </div>

                    <div class="wg-ce-group-box">
                        <h3 class="wg-ce-group-title">بيانات الطرفين والتمهيد</h3>
                        <div class="wg-two">
                            <div>
                                <label class="wg-label" for="ce-first-party">عنوان الطرف الأول *</label>
                                <input type="text" id="ce-first-party" class="wg-field" x-model="draft.first_party_title" maxlength="200">
                            </div>
                            <div>
                                <label class="wg-label" for="ce-first-role">صفة ممثّل الطرف الأول *</label>
                                <input type="text" id="ce-first-role" class="wg-field" x-model="draft.first_party_rep_role" maxlength="120">
                            </div>
                            <div>
                                <label class="wg-label" for="ce-second-party">عنوان الطرف الثاني *</label>
                                <input type="text" id="ce-second-party" class="wg-field" x-model="draft.second_party_title" maxlength="200">
                            </div>
                            <div>
                                <label class="wg-label" for="ce-second-role">صفة الطرف الثاني *</label>
                                <input type="text" id="ce-second-role" class="wg-field" x-model="draft.second_party_role" maxlength="120">
                            </div>
                        </div>
                        <div>
                            <label class="wg-label" for="ce-preamble-title">عنوان التمهيد</label>
                            <input type="text" id="ce-preamble-title" class="wg-field" x-model="draft.preamble_title" maxlength="160">
                        </div>
                        <div>
                            <div class="wg-ce-field-head">
                                <label class="wg-label" for="ce-preamble-text">نص التمهيد</label>
                                <div class="wg-ce-token-wrap">
                                    <button type="button" class="wg-ce-token-btn" @click.stop="toggleTokenMenu('preamble')">＋ إدراج بيان ▾</button>
                                    <div class="wg-ce-token-menu" x-show="openTokenMenu === 'preamble'" x-cloak @click.stop>
                                        <template x-for="group in placeholderGroups" :key="'p-' + group.key">
                                            <div>
                                                <div class="wg-ce-token-group-title" x-text="group.title"></div>
                                                <div class="wg-ce-token-list">
                                                    <template x-for="tok in group.items" :key="'p-' + tok.key">
                                                        <button type="button" class="wg-ce-token-chip" @click="insertTokenInto('ce-preamble-text', tok.token, null, 'preamble_text')" x-text="tok.label"></button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <textarea id="ce-preamble-text" class="wg-textarea" x-model="draft.preamble_text" rows="3" maxlength="3000"></textarea>
                        </div>
                        <div>
                            <label class="wg-label" for="ce-p2-prefix">بادئة ترويسة الصفحة الثانية *</label>
                            <input type="text" id="ce-p2-prefix" class="wg-field" x-model="draft.page2_header_prefix" maxlength="200">
                        </div>
                    </div>

                    <div class="wg-ce-group-box">
                        <h3 class="wg-ce-group-title">التوقيعات والتذييل</h3>
                        <div class="wg-two">
                            <div>
                                <label class="wg-label" for="ce-sig-first">عنوان توقيع الطرف الأول *</label>
                                <input type="text" id="ce-sig-first" class="wg-field" x-model="draft.first_party_sig_title" maxlength="160">
                            </div>
                            <div>
                                <label class="wg-label" for="ce-sig-second">عنوان توقيع الطرف الثاني *</label>
                                <input type="text" id="ce-sig-second" class="wg-field" x-model="draft.second_party_sig_title" maxlength="160">
                            </div>
                            <div>
                                <label class="wg-label" for="ce-sig-first-sub">السطر التعريفي للطرف الأول</label>
                                <input type="text" id="ce-sig-first-sub" class="wg-field" x-model="draft.first_party_sig_sub" maxlength="200">
                            </div>
                            <div>
                                <label class="wg-label" for="ce-sig-second-sub">السطر التعريفي للطرف الثاني</label>
                                <input type="text" id="ce-sig-second-sub" class="wg-field" x-model="draft.second_party_sig_sub" maxlength="200">
                            </div>
                            <div>
                                <label class="wg-label" for="ce-sig-first-lbl">تسمية أسفل خط الطرف الأول *</label>
                                <input type="text" id="ce-sig-first-lbl" class="wg-field" x-model="draft.first_party_sig_label" maxlength="160">
                            </div>
                            <div>
                                <label class="wg-label" for="ce-sig-second-lbl">تسمية أسفل خط الطرف الثاني *</label>
                                <input type="text" id="ce-sig-second-lbl" class="wg-field" x-model="draft.second_party_sig_label" maxlength="160">
                            </div>
                        </div>
                        <div>
                            <div class="wg-ce-field-head">
                                <label class="wg-label" for="ce-footer-text">نص التذييل</label>
                                <div class="wg-ce-token-wrap">
                                    <button type="button" class="wg-ce-token-btn" @click.stop="toggleTokenMenu('footer')">＋ إدراج بيان ▾</button>
                                    <div class="wg-ce-token-menu" x-show="openTokenMenu === 'footer'" x-cloak @click.stop>
                                        <template x-for="group in placeholderGroups" :key="'f-' + group.key">
                                            <div>
                                                <div class="wg-ce-token-group-title" x-text="group.title"></div>
                                                <div class="wg-ce-token-list">
                                                    <template x-for="tok in group.items" :key="'f-' + tok.key">
                                                        <button type="button" class="wg-ce-token-chip" @click="insertTokenInto('ce-footer-text', tok.token, null, 'footer_text')" x-text="tok.label"></button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <input type="text" id="ce-footer-text" class="wg-field" x-model="draft.footer_text" maxlength="255">
                        </div>
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:14px;border-top:1px solid var(--ce-border);margin-top:14px">
                    <button type="button" class="wg-btn wg-btn-primary" @click="saveNow()" :disabled="saving || resetting">
                        <span x-show="!saving">حفظ وتعميم العقد</span>
                        <span x-show="saving" x-cloak>جارٍ الحفظ...</span>
                    </button>
                </div>
            </section>

            {{-- ================= INTERACTIVE A4 PREVIEW ================= --}}
            <aside class="wg-card wg-card-pad wg-ce-preview-pane" :class="{ 'wg-ce-hide-mobile': mobileView !== 'preview' }">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
                    <div>
                        <h2 class="wg-section-title" style="font-size:14px">ورقة العقد التفاعلية (معاينة فورية)</h2>
                        <div class="wg-muted" style="font-size:10.5px">اضغط على أي جزء في الورقة لتعديله مباشرة</div>
                    </div>
                    <span class="wg-badge wg-badge-blue" x-text="isExtendedFlow() ? 'A4 • ممتد' : 'A4 • صفحتان'"></span>
                </div>

                <div class="wg-ce-paper-scroll">
                    <div class="wg-ce-paper">
                        {{-- Header --}}
                        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #0f172a;padding-bottom:8px;margin-bottom:10px;gap:8px">
                            <div style="width:38%">
                                <div style="font-weight:900;font-size:12px" x-text="gymMeta.gym_name"></div>
                                <div style="font-size:9.2px;color:#475569" x-text="gymMeta.gym_tagline"></div>
                                <div style="font-size:8.6px;color:#64748b" x-text="gymMeta.gym_location"></div>
                            </div>
                            <div style="width:20%;text-align:center">
                                <img :src="gymMeta.gym_logo" alt="شعار النادي" style="max-height:42px;max-width:80px;object-fit:contain;margin:0 auto;display:block">
                            </div>
                            <div style="width:42%;text-align:left;font-size:9px" data-clickable :class="{ 'is-selected': activeSection === 'bismillah' }" @click="focusSection('basics', 'bismillah', 'ce-bismillah')">
                                <div x-show="draft.show_bismillah" style="font-weight:800;font-size:10px" x-text="draft.bismillah_text"></div>
                                <div>كود: <strong dir="ltr" x-text="previewVars.membership_code"></strong></div>
                                <div x-text="previewDate.day + '/' + previewDate.month + '/' + previewDate.year + 'م'"></div>
                            </div>
                        </div>

                        {{-- Title --}}
                        <div style="text-align:center;margin:10px 0" data-clickable :class="{ 'is-selected': activeSection === 'title' }" @click="focusSection('basics', 'title', 'ce-contract-title')">
                            <span style="font-weight:900;font-size:13.5px;border-bottom:2px solid #0f172a;padding-bottom:2px" x-html="renderText(draft.contract_title, 'plain')"></span>
                        </div>

                        {{-- Intro & Lead --}}
                        <div style="margin-bottom:9px" data-clickable :class="{ 'is-selected': activeSection === 'intro' }" @click="focusSection('advanced', 'intro', 'ce-lead-text')">
                            <div x-show="draft.intro_bullet" style="font-weight:800" x-text="draft.intro_bullet"></div>
                            <div x-show="draft.intro_subtitle" style="font-size:10px;color:#334155;margin-bottom:4px" x-text="draft.intro_subtitle"></div>
                            <div x-html="renderText(draft.lead_text, 'value')"></div>
                        </div>

                        {{-- Parties --}}
                        <div style="margin-bottom:9px" data-clickable :class="{ 'is-selected': activeSection === 'parties' }" @click="focusSection('advanced', 'parties', 'ce-first-party')">
                            <div style="margin-bottom:5px">
                                <div style="font-weight:800" x-text="draft.first_party_title"></div>
                                <div style="font-size:10px">يمثله: <strong x-text="gymMeta.manager_name"></strong> بصفته: <strong x-text="draft.first_party_rep_role"></strong></div>
                            </div>
                            <div>
                                <div style="font-weight:800" x-text="draft.second_party_title"></div>
                                <div style="font-size:10px">الاسم: <strong x-text="previewVars.member_name"></strong> — الصفة: <strong x-text="draft.second_party_role"></strong></div>
                                <div x-show="draft.show_identity_issued_by" style="font-size:10px">الهوية: <strong x-text="previewVars.member_identity"></strong> — صادرة من: ............</div>
                            </div>
                        </div>

                        {{-- Preamble --}}
                        <div x-show="draft.preamble_text" style="border-top:1px dashed #64748b;padding-top:8px;margin-bottom:10px" data-clickable :class="{ 'is-selected': activeSection === 'preamble' }" @click="focusSection('advanced', 'preamble', 'ce-preamble-text')">
                            <div x-show="draft.preamble_title" style="font-weight:800" x-text="draft.preamble_title"></div>
                            <div x-html="renderText(draft.preamble_text, 'value')"></div>
                        </div>

                        {{-- Financial Summary --}}
                        <div x-show="draft.show_financial_summary" style="border:1.5px solid #0f172a;border-radius:4px;padding:7px 9px;margin-bottom:10px;background:#f8fafc;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:4px 8px;font-size:9.5px" data-clickable :class="{ 'is-selected': activeSection === 'display' }" @click="focusSection('basics', 'display', null)">
                            <div>الباقة: <strong x-text="previewVars.package_name"></strong></div>
                            <div>الخطة: <strong x-text="previewVars.payment_plan"></strong></div>
                            <div>الفترة: <strong x-text="previewVars.period_label"></strong></div>
                            <div>الإجمالي: <strong x-text="previewVars.final_price + ' ' + previewVars.currency"></strong></div>
                            <div>المدفوع: <strong x-text="previewVars.paid_amount + ' ' + previewVars.currency"></strong></div>
                            <div>المتبقي: <strong x-text="previewVars.remaining_amount + ' ' + previewVars.currency"></strong></div>
                        </div>

                        {{-- Clauses --}}
                        <div style="border-top:1.5px solid #0f172a;padding-top:8px;margin-top:6px">
                            <div style="font-size:9.5px;color:#475569;margin-bottom:8px;font-weight:700" data-clickable @click="focusSection('advanced', 'p2', 'ce-p2-prefix')">
                                <span x-html="renderText(draft.page2_header_prefix, 'plain')"></span> (<span x-text="previewVars.member_name"></span>)
                            </div>

                            <template x-for="(clause, cIdx) in draft.clauses" :key="'pv-' + clause.id">
                                <div class="wg-ce-paper-clause" data-clickable :class="{ 'is-selected': activeSection === 'clause-' + cIdx }" @click="focusSection('clauses', 'clause-' + cIdx, 'ce-clause-body-' + cIdx, cIdx)">
                                    <div style="font-weight:900;font-size:10.5px" x-html="renderText(clause.title, 'plain')"></div>
                                    <template x-for="(item, iIdx) in parseBodyItems(clause.body)" :key="'pvi-' + cIdx + '-' + iIdx">
                                        <div style="font-size:10px;padding-right:6px;margin-top:2px">
                                            <strong x-show="item.label" x-text="item.label + ' '"></strong>
                                            <span x-html="renderText(item.text, 'strong')"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            {{-- Signatures --}}
                            <div style="border-top:1px dashed #64748b;margin-top:12px;padding-top:10px;display:flex;justify-content:space-between;text-align:center;font-size:10px;font-weight:800" data-clickable :class="{ 'is-selected': activeSection === 'signatures' }" @click="focusSection('advanced', 'signatures', 'ce-sig-first')">
                                <div style="width:46%">
                                    <div x-text="draft.first_party_sig_title"></div>
                                    <div style="font-size:9px;color:#475569;font-weight:600" x-html="renderText(draft.first_party_sig_sub, 'plain')"></div>
                                    <div style="margin-top:22px;border-bottom:1px dashed #0f172a"></div>
                                    <div style="font-size:8.5px;color:#64748b;margin-top:3px" x-text="draft.first_party_sig_label"></div>
                                </div>
                                <div style="width:46%">
                                    <div x-text="draft.second_party_sig_title"></div>
                                    <div style="font-size:9px;color:#475569;font-weight:600" x-html="renderText(draft.second_party_sig_sub, 'plain')"></div>
                                    <div style="margin-top:22px;border-bottom:1px dashed #0f172a"></div>
                                    <div style="font-size:8.5px;color:#64748b;margin-top:3px" x-text="draft.second_party_sig_label"></div>
                                </div>
                            </div>
                        </div>

                        {{-- Footer --}}
                        <div style="text-align:center;font-size:8.5px;color:#64748b;border-top:1px solid #cbd5e1;margin-top:12px;padding-top:5px" data-clickable :class="{ 'is-selected': activeSection === 'footer' }" @click="focusSection('advanced', 'footer', 'ce-footer-text')">
                            <span x-show="draft.show_page_numbers" x-text="(isExtendedFlow() ? '(صفحة 1 — نهاية العقد)' : '(صفحة 1 / 2)') + ' — '"></span>
                            <span x-html="renderText(draft.footer_text, 'plain')"></span>
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        {{-- ================= CLAUSE LIBRARY MODAL ================= --}}
        <div class="wg-ce-modal-backdrop" x-show="showLibraryModal" x-cloak @click.self="showLibraryModal = false" @keydown.escape.window="showLibraryModal = false">
            <div class="wg-ce-modal">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px">
                    <div>
                        <h2 class="wg-section-title" style="font-size:16px">مكتبة البنود الجاهزة</h2>
                        <div class="wg-muted" style="font-size:11.5px">اضغط «إضافة للعقد» لإدراج البند فوراً بترقيم تلقائي ثم عدّله كما تحب</div>
                    </div>
                    <button type="button" class="wg-btn wg-btn-sm" @click="showLibraryModal = false">إغلاق ✕</button>
                </div>

                <div class="wg-ce-library-grid">
                    <template x-for="item in clauseLibrary" :key="item.key">
                        <div class="wg-ce-library-card">
                            <div>
                                <div style="font-weight:800;font-size:13px" x-text="item.title"></div>
                                <div class="wg-muted" style="font-size:11px;margin-top:3px" x-text="item.summary"></div>
                                <div class="wg-muted" style="font-size:10.5px;margin-top:6px;white-space:pre-line;opacity:.85" x-text="item.body.length > 130 ? item.body.slice(0, 130) + '...' : item.body"></div>
                            </div>
                            <button type="button" class="wg-btn wg-btn-sm wg-btn-primary" @click="addLibraryClause(item)">＋ إضافة للعقد</button>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- ================= SMART WORD / TEXT IMPORT MODAL ================= --}}
        <div class="wg-ce-modal-backdrop" x-show="showImportModal" x-cloak @click.self="showImportModal = false" @keydown.escape.window="showImportModal = false">
            <div class="wg-ce-modal">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px">
                    <div>
                        <h2 class="wg-section-title" style="font-size:16px">لصق بنود العقد من Word أو نص جاهز</h2>
                        <div class="wg-muted" style="font-size:11.5px">انسخ النص من ملف Word أو واتساب والصقه هنا — سيُنظف تلقائياً من أي تنسيقات ضارة ويُقسّم إلى بنود مرتبة.</div>
                    </div>
                    <button type="button" class="wg-btn wg-btn-sm" @click="showImportModal = false">إغلاق ✕</button>
                </div>

                <div>
                    <label class="wg-label" for="ce-import-textarea">النص المراد استخراج البنود منه</label>
                    <textarea
                        id="ce-import-textarea"
                        class="wg-textarea"
                        rows="7"
                        x-model="importText"
                        :maxlength="maxImportChars"
                        placeholder="مثال:&#10;1- نظام التدريب&#10;يلتزم المتدرب بالحضور في مواعيد الفترة المخصصة.&#10;&#10;2- الرسوم&#10;سياسة الاسترداد: لا تُسترد الرسوم بعد بدء التدريب."
                    ></textarea>
                    <div class="wg-muted" style="font-size:10.5px;margin-top:4px" x-text="importText.length + ' / ' + maxImportChars + ' حرف'"></div>
                </div>

                <div x-show="importError" x-cloak class="wg-errors" x-text="importError"></div>

                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <button type="button" class="wg-btn wg-btn-primary" @click="runImportPreview()" :disabled="importing">
                        <span x-show="!importing">تحليل ومعاينة البنود</span>
                        <span x-show="importing" x-cloak>جارٍ التحليل...</span>
                    </button>
                </div>

                <div x-show="importPreview.length > 0" x-cloak style="display:grid;gap:10px;border-top:1px solid var(--ce-border);padding-top:12px">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
                        <strong style="font-size:13px" x-text="'تم استخراج ' + importPreview.length + ' بند بنجاح:'"></strong>
                        <span x-show="importTruncated" class="wg-badge wg-badge-amber">تم الاكتفاء بأول 20 بنداً</span>
                    </div>

                    <div style="display:grid;gap:8px;max-height:220px;overflow-y:auto">
                        <template x-for="(pc, pIdx) in importPreview" :key="'imp-' + pIdx">
                            <div class="wg-ce-group-box" style="padding:9px 11px">
                                <div style="font-weight:800;font-size:12.5px" x-text="pc.title"></div>
                                <div class="wg-muted" style="font-size:11px;white-space:pre-line" x-text="pc.body"></div>
                            </div>
                        </template>
                    </div>

                    <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end">
                        <button type="button" class="wg-btn" @click="applyImported('append')">إضافة إلى البنود الحالية</button>
                        <button type="button" class="wg-btn wg-btn-primary" @click="applyImported('replace')">استبدال جميع البنود</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Toast Notification --}}
        <div class="wg-ce-toast" x-show="toast" x-cloak x-transition x-text="toast"></div>
    </div>
</div>
