<div
    class="wg-page"
    dir="rtl"
    x-data="{
        lastField: null,
        copiedToken: '',
        insertToken(token) {
            const snippet = '{' + token + '}';
            if (this.lastField && document.body.contains(this.lastField)) {
                const el = this.lastField;
                const start = typeof el.selectionStart === 'number' ? el.selectionStart : el.value.length;
                const end = typeof el.selectionEnd === 'number' ? el.selectionEnd : el.value.length;
                el.value = el.value.slice(0, start) + snippet + el.value.slice(end);
                const nextPos = start + snippet.length;
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.focus();
                if (typeof el.setSelectionRange === 'function') {
                    el.setSelectionRange(nextPos, nextPos);
                }
                this.copiedToken = snippet + ' — أُدرج';
            } else {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(snippet).catch(() => {});
                }
                this.copiedToken = snippet + ' — تم النسخ';
            }
            setTimeout(() => { this.copiedToken = ''; }, 1800);
        }
    }"
    x-on:focusin="if ($event.target.matches('input[type=text], textarea')) lastField = $event.target"
>
    <div class="wg-page-head">
        <div>
            <h1 class="wg-title">تخصيص عقد اشتراك العضو</h1>
            <div class="wg-subtitle">عدّل نص العقد، البنود، المتغيرات الذكية، التوقيعات، وتنسيق الطباعة (A4) — يُطبّق على جميع العقود</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <a href="{{ route('admin.contract-template.preview') }}" target="_blank" rel="noopener" class="wg-btn">معاينة الطباعة المحفوظة (A4) ↗</a>
            <button
                type="button"
                wire:click="resetDefaults"
                wire:confirm="هل أنت متأكد من استعادة النص الرسمي الافتراضي للعقد؟ سيتم استبدال تعديلاتك الحالية."
                wire:loading.attr="disabled"
                wire:target="resetDefaults"
                class="wg-btn"
            >
                <span wire:loading.remove wire:target="resetDefaults">استعادة الافتراضي</span>
                <span wire:loading wire:target="resetDefaults">جارٍ الاستعادة...</span>
            </button>
            <button
                type="submit"
                form="contract-template-form"
                class="wg-btn wg-btn-primary"
                wire:loading.attr="disabled"
                wire:target="save"
            >
                <span wire:loading.remove wire:target="save">حفظ قالب العقد</span>
                <span wire:loading wire:target="save">جارٍ الحفظ...</span>
            </button>
        </div>
    </div>

    @include('livewire.admin._tabs')

    @if(session('success'))
        <div class="wg-flash">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="wg-errors">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{-- Smart Placeholder Palette --}}
    <div class="wg-card wg-card-pad" style="margin-bottom:14px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px">
            <div>
                <h2 class="wg-section-title" style="font-size:14px">المتغيرات الذكية المتاحة (Placeholders)</h2>
                <div class="wg-muted" style="font-size:11px;margin-top:2px">انقر داخل أي حقل نصي ثم اضغط على المتغير لإدراجه مباشرة في مكان المؤشر (أو نسخه تلقائياً).</div>
            </div>
            <span x-show="copiedToken" x-cloak class="wg-badge wg-badge-green" x-text="copiedToken" dir="ltr"></span>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:6px">
            @foreach($placeholders as $key => $label)
                <button
                    type="button"
                    class="wg-btn wg-btn-sm"
                    x-on:click="insertToken('{{ $key }}')"
                    title="إدراج {{ '{'.$key.'}' }}"
                    style="font-size:11px;padding:4px 9px;gap:5px;display:inline-flex;align-items:center"
                >
                    <span>{{ $label }}</span>
                    <code dir="ltr" style="font-size:10px;opacity:.75">{{ '{'.$key.'}' }}</code>
                </button>
            @endforeach
        </div>
    </div>

    <style>
        .wg-contract-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(320px, 0.85fr);
            gap: 14px;
            align-items: start;
        }
        .wg-contract-preview-pane {
            position: sticky;
            top: 14px;
            display: grid;
            gap: 10px;
        }
        @media (max-width: 1024px) {
            .wg-contract-layout {
                grid-template-columns: minmax(0, 1fr);
            }
            .wg-contract-preview-pane {
                position: static;
            }
        }
    </style>

    <div class="wg-contract-layout">
        <form id="contract-template-form" wire:submit="save" style="display:grid;gap:14px">
            {{-- 1. Header & Opening --}}
            <section class="wg-card wg-card-pad" style="display:grid;gap:12px">
                <h2 class="wg-section-title">1. الترويسة والعناوين والنص الافتتاحي</h2>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px">
                    <label class="wg-finance-box" style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                        <div>
                            <strong style="font-size:11.5px">إظهار البسملة</strong>
                            <div class="wg-muted" style="font-size:10px">أعلى يسار ترويسة الصفحة الأولى</div>
                        </div>
                        <input type="checkbox" wire:model.live="show_bismillah">
                    </label>
                    <label class="wg-finance-box" style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                        <div>
                            <strong style="font-size:11.5px">إظهار الملخص المالي / التقسيط</strong>
                            <div class="wg-muted" style="font-size:10px">جدول الإجمالي والمدفوع والمتبقي</div>
                        </div>
                        <input type="checkbox" wire:model.live="show_financial_summary">
                    </label>
                </div>

                <div class="wg-two">
                    <div>
                        <label class="wg-label">نص البسملة @if($show_bismillah)*@endif</label>
                        <input type="text" wire:model.live.debounce.300ms="bismillah_text" class="wg-field" maxlength="160" @disabled(!$show_bismillah)>
                    </div>
                    <div>
                        <label class="wg-label">عنوان العقد الرئيسي *</label>
                        <input type="text" wire:model.live.debounce.300ms="contract_title" class="wg-field" maxlength="200">
                    </div>
                    <div>
                        <label class="wg-label">عنوان المقدمة</label>
                        <input type="text" wire:model.live.debounce.300ms="intro_bullet" class="wg-field" maxlength="120">
                    </div>
                    <div>
                        <label class="wg-label">العنوان الفرعي</label>
                        <input type="text" wire:model.live.debounce.300ms="intro_subtitle" class="wg-field" maxlength="255">
                    </div>
                    <div>
                        <label class="wg-label">اسم الدولة *</label>
                        <input type="text" wire:model.live.debounce.300ms="country_name" class="wg-field" maxlength="120">
                    </div>
                    <div>
                        <label class="wg-label">بادئة ترويسة الصفحة الثانية *</label>
                        <input type="text" wire:model.live.debounce.300ms="page2_header_prefix" class="wg-field" maxlength="200">
                    </div>
                </div>

                <div>
                    <label class="wg-label">النص الافتتاحي *</label>
                    <textarea wire:model.live.debounce.300ms="lead_text" rows="2" class="wg-textarea" maxlength="2000"></textarea>
                </div>
            </section>

            {{-- 2. Parties & Preamble --}}
            <section class="wg-card wg-card-pad" style="display:grid;gap:12px">
                <h2 class="wg-section-title">2. بيانات الطرفين والتمهيد</h2>
                <div class="wg-two">
                    <div>
                        <label class="wg-label">عنوان الطرف الأول *</label>
                        <input type="text" wire:model.live.debounce.300ms="first_party_title" class="wg-field" maxlength="200">
                    </div>
                    <div>
                        <label class="wg-label">صفة ممثّل الطرف الأول *</label>
                        <input type="text" wire:model.live.debounce.300ms="first_party_rep_role" class="wg-field" maxlength="120">
                    </div>
                    <div>
                        <label class="wg-label">عنوان الطرف الثاني *</label>
                        <input type="text" wire:model.live.debounce.300ms="second_party_title" class="wg-field" maxlength="200">
                    </div>
                    <div>
                        <label class="wg-label">صفة الطرف الثاني *</label>
                        <input type="text" wire:model.live.debounce.300ms="second_party_role" class="wg-field" maxlength="120">
                    </div>
                </div>

                <label class="wg-finance-box" style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                    <div>
                        <strong style="font-size:11.5px">إظهار خانة «صادرة من» لرقم الهوية</strong>
                        <div class="wg-muted" style="font-size:10px">تظهر بجانب رقم البطاقة أو الجواز في الصفحة الأولى</div>
                    </div>
                    <input type="checkbox" wire:model.live="show_identity_issued_by">
                </label>

                <div>
                    <label class="wg-label">عنوان التمهيد</label>
                    <input type="text" wire:model.live.debounce.300ms="preamble_title" class="wg-field" maxlength="160">
                </div>
                <div>
                    <label class="wg-label">نص التمهيد</label>
                    <textarea wire:model.live.debounce.300ms="preamble_text" rows="3" class="wg-textarea" maxlength="3000"></textarea>
                </div>
            </section>

            {{-- 3. Dynamic Clauses --}}
            <section class="wg-card wg-card-pad" style="display:grid;gap:12px">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
                    <div>
                        <h2 class="wg-section-title">3. بنود العقد ({{ count($clauses) }} / {{ $maxClauses }})</h2>
                        <div class="wg-muted" style="font-size:11px;margin-top:2px">أضف أو عدّل أو أعد ترتيب البنود والفقرات. تتمدد الطباعة تلقائياً لصفحة إضافية دون قصّ أي نص.</div>
                    </div>
                    <button type="button" wire:click="addClause" wire:loading.attr="disabled" wire:target="addClause" class="wg-btn wg-btn-sm wg-btn-primary" @disabled(count($clauses) >= $maxClauses)>
                        ＋ إضافة بند جديد
                    </button>
                </div>

                <div style="display:grid;gap:12px">
                    @foreach($clauses as $cIdx => $clause)
                        <div class="wg-finance-box" wire:key="clause-{{ $clause['id'] ?? $cIdx }}" style="display:grid;gap:10px;padding:12px">
                            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                                <input
                                    type="text"
                                    wire:model.live.debounce.300ms="clauses.{{ $cIdx }}.title"
                                    class="wg-field"
                                    placeholder="عنوان البند (مثال: 1- البند الأول: ...)"
                                    style="flex:1;min-width:200px;font-weight:700"
                                    maxlength="255"
                                >
                                <div style="display:flex;gap:4px">
                                    <button type="button" wire:click="moveClauseUp({{ $cIdx }})" class="wg-btn wg-btn-sm" title="تحريك لأعلى" @disabled($cIdx === 0)>↑</button>
                                    <button type="button" wire:click="moveClauseDown({{ $cIdx }})" class="wg-btn wg-btn-sm" title="تحريك لأسفل" @disabled($cIdx === count($clauses) - 1)>↓</button>
                                    <button type="button" wire:click="addItem({{ $cIdx }})" class="wg-btn wg-btn-sm" title="إضافة فقرة" @disabled(count($clause['items'] ?? []) >= $maxItemsPerClause)>＋ فقرة</button>
                                    <button type="button" wire:click="removeClause({{ $cIdx }})" wire:confirm="حذف هذا البند بالكامل؟" class="wg-btn wg-btn-sm wg-btn-danger" title="حذف البند" @disabled(count($clauses) <= 1)>حذف</button>
                                </div>
                            </div>

                            <div style="display:grid;gap:8px;padding-right:10px;border-right:2px solid rgba(56,189,248,.35)">
                                @foreach(($clause['items'] ?? []) as $iIdx => $item)
                                    <div wire:key="clause-{{ $clause['id'] ?? $cIdx }}-item-{{ $iIdx }}" style="display:grid;gap:6px;padding:8px;border-radius:8px;background:rgba(148,163,184,.06);border:1px solid rgba(148,163,184,.14)">
                                        <div style="display:flex;gap:8px;align-items:center">
                                            <input
                                                type="text"
                                                wire:model.live.debounce.300ms="clauses.{{ $cIdx }}.items.{{ $iIdx }}.label"
                                                class="wg-field"
                                                placeholder="عنوان عريض اختياري (مثال: سياسة التجميد:)"
                                                style="flex:1"
                                                maxlength="120"
                                            >
                                            <button type="button" wire:click="removeItem({{ $cIdx }}, {{ $iIdx }})" class="wg-btn wg-btn-sm wg-btn-danger" title="حذف الفقرة" @disabled(count($clause['items'] ?? []) <= 1)>×</button>
                                        </div>
                                        <textarea
                                            wire:model.live.debounce.300ms="clauses.{{ $cIdx }}.items.{{ $iIdx }}.text"
                                            rows="2"
                                            class="wg-textarea"
                                            placeholder="اكتب نص الفقرة هنا..."
                                            maxlength="3000"
                                        ></textarea>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- 4. Signatures & Footer --}}
            <section class="wg-card wg-card-pad" style="display:grid;gap:12px">
                <h2 class="wg-section-title">4. التوقيعات والتذييل</h2>

                <div class="wg-two">
                    <div>
                        <label class="wg-label">عنوان توقيع الطرف الأول *</label>
                        <input type="text" wire:model.live.debounce.300ms="first_party_sig_title" class="wg-field" maxlength="160">
                    </div>
                    <div>
                        <label class="wg-label">عنوان توقيع الطرف الثاني *</label>
                        <input type="text" wire:model.live.debounce.300ms="second_party_sig_title" class="wg-field" maxlength="160">
                    </div>
                    <div>
                        <label class="wg-label">السطر التعريفي للطرف الأول</label>
                        <input type="text" wire:model.live.debounce.300ms="first_party_sig_sub" class="wg-field" maxlength="200">
                    </div>
                    <div>
                        <label class="wg-label">السطر التعريفي للطرف الثاني</label>
                        <input type="text" wire:model.live.debounce.300ms="second_party_sig_sub" class="wg-field" maxlength="200">
                    </div>
                    <div>
                        <label class="wg-label">تسمية أسفل خط توقيع الطرف الأول *</label>
                        <input type="text" wire:model.live.debounce.300ms="first_party_sig_label" class="wg-field" maxlength="160">
                    </div>
                    <div>
                        <label class="wg-label">تسمية أسفل خط توقيع الطرف الثاني *</label>
                        <input type="text" wire:model.live.debounce.300ms="second_party_sig_label" class="wg-field" maxlength="160">
                    </div>
                    <div>
                        <label class="wg-label">نص التذييل</label>
                        <input type="text" wire:model.live.debounce.300ms="footer_text" class="wg-field" maxlength="255">
                    </div>
                    <label class="wg-finance-box" style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                        <div>
                            <strong style="font-size:11.5px">إظهار ترقيم الصفحات</strong>
                            <div class="wg-muted" style="font-size:10px">مثال: (صفحة 1 من 2)</div>
                        </div>
                        <input type="checkbox" wire:model.live="show_page_numbers">
                    </label>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px">
                    <button type="submit" class="wg-btn wg-btn-primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">حفظ وتعميم قالب العقد</span>
                        <span wire:loading wire:target="save">جارٍ الحفظ...</span>
                    </button>
                </div>
            </section>
        </form>

        {{-- Live A4 Paper Preview --}}
        <aside class="wg-card wg-card-pad wg-contract-preview-pane">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
                <div>
                    <h2 class="wg-section-title" style="font-size:14px">معاينة حية (بيانات تجريبية)</h2>
                    <div class="wg-muted" style="font-size:10px">تعكس تعديلاتك الفورية قبل الحفظ</div>
                </div>
                <span class="wg-badge wg-badge-blue">A4 @if(!empty($previewRendered['is_extended_flow']))• ممتد@endif</span>
            </div>

            <div style="background:#ffffff;color:#0f172a;border:3px double #0f172a;border-radius:4px;padding:16px;font-size:11px;line-height:1.65;max-height:74vh;overflow:auto">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #0f172a;padding-bottom:8px;margin-bottom:10px;gap:8px">
                    <div>
                        <div style="font-weight:900;font-size:12px">{{ $gymMeta['gym_name'] }}</div>
                        <div style="font-size:9.5px;color:#475569">{{ $gymMeta['gym_location'] }}</div>
                    </div>
                    <div style="text-align:left;font-size:9px">
                        @if($previewTemplate['show_bismillah'])
                            <div style="font-weight:800;font-size:10px">{{ $previewTemplate['bismillah_text'] }}</div>
                        @endif
                        <div>كود: <strong dir="ltr">{{ $previewContext['vars']['membership_code'] }}</strong></div>
                        <div>{{ $previewContext['dayNumber'] }}/{{ $previewContext['monthNumber'] }}/{{ $previewContext['yearNumber'] }}م</div>
                    </div>
                </div>

                <div style="text-align:center;margin:8px 0 10px">
                    <span style="font-weight:900;font-size:13px;border-bottom:2px solid #0f172a;padding-bottom:2px">{!! $previewRendered['contract_title_html'] !!}</span>
                </div>

                @if($previewTemplate['intro_bullet'] !== '')
                    <div style="font-weight:800">{{ $previewTemplate['intro_bullet'] }}</div>
                @endif
                @if($previewTemplate['intro_subtitle'] !== '')
                    <div style="font-size:10px;color:#334155;margin-bottom:6px">{{ $previewTemplate['intro_subtitle'] }}</div>
                @endif

                <div style="margin-bottom:8px">{!! $previewRendered['lead_html'] !!}</div>

                <div style="margin-bottom:6px">
                    <div style="font-weight:800">{{ $previewTemplate['first_party_title'] }}</div>
                    <div style="font-size:10px">يمثله: <strong>{{ $gymMeta['manager_name'] }}</strong> بصفته: <strong>{{ $previewTemplate['first_party_rep_role'] }}</strong></div>
                </div>

                <div style="margin-bottom:8px">
                    <div style="font-weight:800">{{ $previewTemplate['second_party_title'] }}</div>
                    <div style="font-size:10px">الاسم: <strong>{{ $previewContext['vars']['member_name'] }}</strong> — الصفة: <strong>{{ $previewTemplate['second_party_role'] }}</strong></div>
                    @if($previewTemplate['show_identity_issued_by'])
                        <div style="font-size:10px">الهوية: <strong>{{ $previewContext['vars']['member_identity'] }}</strong> — صادرة من: ............</div>
                    @endif
                </div>

                @if($previewTemplate['preamble_text'] !== '')
                    <div style="border-top:1px dashed #64748b;padding-top:8px;margin-bottom:10px">
                        @if($previewTemplate['preamble_title'] !== '')
                            <div style="font-weight:800">{{ $previewTemplate['preamble_title'] }}</div>
                        @endif
                        <div>{!! $previewRendered['preamble_html'] !!}</div>
                    </div>
                @endif

                @if($previewTemplate['show_financial_summary'])
                    <div style="border:1px solid #cbd5e1;border-radius:4px;padding:7px;margin-bottom:10px;background:#f8fafc;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px;font-size:10px">
                        <div>الباقة: <strong>{{ $previewContext['vars']['package_name'] }}</strong></div>
                        <div>الخطة: <strong>{{ $previewContext['vars']['payment_plan'] }}</strong></div>
                        <div>الإجمالي: <strong>{{ $previewContext['vars']['final_price'] }} {{ $previewContext['vars']['currency'] }}</strong></div>
                        <div>المدفوع: <strong>{{ $previewContext['vars']['paid_amount'] }} {{ $previewContext['vars']['currency'] }}</strong></div>
                        <div>المتبقي: <strong>{{ $previewContext['vars']['remaining_amount'] }} {{ $previewContext['vars']['currency'] }}</strong></div>
                        <div>السريان: <strong>{{ $previewContext['vars']['start_date'] }} ← {{ $previewContext['vars']['end_date'] }}</strong></div>
                    </div>
                @endif

                <div style="border-top:1.5px solid #0f172a;padding-top:8px;margin-top:6px">
                    <div style="font-size:9.5px;color:#475569;margin-bottom:8px;font-weight:700">
                        {!! $previewRendered['page2_header_prefix_html'] !!} ({{ $previewContext['vars']['member_name'] }})
                    </div>

                    @foreach($previewRendered['clauses'] as $clause)
                        <div style="margin-bottom:8px">
                            <div style="font-weight:900;font-size:10.5px">{!! $clause['title_html'] !!}</div>
                            @foreach($clause['items'] as $item)
                                <div style="font-size:10px;padding-right:6px;margin-top:2px">
                                    @if($item['label'] !== '')
                                        <strong>{{ $item['label'] }}</strong>
                                    @endif
                                    {!! $item['html'] !!}
                                </div>
                            @endforeach
                        </div>
                    @endforeach

                    <div style="border-top:1px dashed #64748b;margin-top:12px;padding-top:10px;display:flex;justify-content:space-between;text-align:center;font-size:10px;font-weight:800">
                        <div style="width:46%">
                            <div>{{ $previewTemplate['first_party_sig_title'] }}</div>
                            <div style="font-size:9px;color:#475569;font-weight:600">{!! $previewRendered['first_party_sig_sub_html'] !!}</div>
                            <div style="margin-top:20px;border-bottom:1px dashed #0f172a"></div>
                            <div style="font-size:8.5px;color:#64748b;margin-top:3px">{{ $previewTemplate['first_party_sig_label'] }}</div>
                        </div>
                        <div style="width:46%">
                            <div>{{ $previewTemplate['second_party_sig_title'] }}</div>
                            <div style="font-size:9px;color:#475569;font-weight:600">{!! $previewRendered['second_party_sig_sub_html'] !!}</div>
                            <div style="margin-top:20px;border-bottom:1px dashed #0f172a"></div>
                            <div style="font-size:8.5px;color:#64748b;margin-top:3px">{{ $previewTemplate['second_party_sig_label'] }}</div>
                        </div>
                    </div>
                </div>

                <div style="text-align:center;font-size:8.5px;color:#64748b;border-top:1px solid #cbd5e1;margin-top:12px;padding-top:4px">
                    @if($previewTemplate['show_page_numbers'])
                        {{ !empty($previewRendered['is_extended_flow']) ? '(صفحة 1 — نهاية العقد)' : '(صفحة 1 / 2)' }} —
                    @endif
                    {!! $previewRendered['footer_text_html'] !!}
                </div>
            </div>
        </aside>
    </div>
</div>
