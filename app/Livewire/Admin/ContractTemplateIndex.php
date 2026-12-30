<?php

namespace App\Livewire\Admin;

use App\Services\ContractTemplateService;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('تخصيص عقد الاشتراك')]
class ContractTemplateIndex extends Component
{
    public bool $show_bismillah = true;

    public string $bismillah_text = '';

    public string $contract_title = '';

    public string $intro_bullet = '';

    public string $intro_subtitle = '';

    public string $country_name = '';

    public string $lead_text = '';

    public string $first_party_title = '';

    public string $first_party_rep_role = '';

    public string $second_party_title = '';

    public string $second_party_role = '';

    public bool $show_identity_issued_by = true;

    public string $preamble_title = '';

    public string $preamble_text = '';

    public string $page2_header_prefix = '';

    public bool $show_financial_summary = false;

    /** @var array<int, array{id: string, title: string, items: array<int, array{label: string, text: string}>}> */
    public array $clauses = [];

    public string $first_party_sig_title = '';

    public string $first_party_sig_sub = '';

    public string $first_party_sig_label = '';

    public string $second_party_sig_title = '';

    public string $second_party_sig_sub = '';

    public string $second_party_sig_label = '';

    public string $footer_text = '';

    public bool $show_page_numbers = true;

    public function mount(ContractTemplateService $contracts): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);
        $this->fillFromTemplate($contracts->resolve());
    }

    public function addClause(): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);

        if (count($this->clauses) >= ContractTemplateService::MAX_CLAUSES) {
            $this->addError('clauses', 'الحد الأقصى لعدد البنود هو '.ContractTemplateService::MAX_CLAUSES.' بنداً.');

            return;
        }

        $nextNumber = count($this->clauses) + 1;
        $this->clauses[] = [
            'id' => 'clause-'.$nextNumber.'-'.Str::lower(Str::random(4)),
            'title' => $nextNumber.'- بند جديد',
            'items' => [
                ['label' => '', 'text' => ''],
            ],
        ];
    }

    public function removeClause(int $index): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);

        if (count($this->clauses) <= 1) {
            $this->addError('clauses', 'يجب الإبقاء على بند واحد على الأقل داخل العقد.');

            return;
        }

        if (! isset($this->clauses[$index])) {
            return;
        }

        unset($this->clauses[$index]);
        $this->clauses = array_values($this->clauses);
    }

    public function moveClauseUp(int $index): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);

        if ($index <= 0 || ! isset($this->clauses[$index], $this->clauses[$index - 1])) {
            return;
        }

        [$this->clauses[$index - 1], $this->clauses[$index]] = [$this->clauses[$index], $this->clauses[$index - 1]];
        $this->clauses = array_values($this->clauses);
    }

    public function moveClauseDown(int $index): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);

        if (! isset($this->clauses[$index], $this->clauses[$index + 1])) {
            return;
        }

        [$this->clauses[$index], $this->clauses[$index + 1]] = [$this->clauses[$index + 1], $this->clauses[$index]];
        $this->clauses = array_values($this->clauses);
    }

    public function addItem(int $clauseIndex): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);

        if (! isset($this->clauses[$clauseIndex])) {
            return;
        }

        if (count($this->clauses[$clauseIndex]['items']) >= ContractTemplateService::MAX_ITEMS_PER_CLAUSE) {
            $this->addError("clauses.{$clauseIndex}.items", 'الحد الأقصى للفقرات داخل البند هو '.ContractTemplateService::MAX_ITEMS_PER_CLAUSE.' فقرات.');

            return;
        }

        $this->clauses[$clauseIndex]['items'][] = ['label' => '', 'text' => ''];
    }

    public function removeItem(int $clauseIndex, int $itemIndex): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);

        if (! isset($this->clauses[$clauseIndex]['items'][$itemIndex])) {
            return;
        }

        if (count($this->clauses[$clauseIndex]['items']) <= 1) {
            $this->addError("clauses.{$clauseIndex}.items", 'يجب الإبقاء على فقرة واحدة على الأقل داخل البند.');

            return;
        }

        unset($this->clauses[$clauseIndex]['items'][$itemIndex]);
        $this->clauses[$clauseIndex]['items'] = array_values($this->clauses[$clauseIndex]['items']);
    }

    /**
     * Save template directly from the interactive visual editor (single network round-trip).
     *
     * @param  array<string, mixed>  $draft
     * @return array{ok: bool, message?: string, errors?: list<string>, draft?: array<string, mixed>}
     */
    #[Renderless]
    public function saveTemplate(array $draft, ContractTemplateService $contracts): array
    {
        $user = auth()->user();
        abort_unless($user && $user->role === 'owner', 403);

        $canonical = $contracts->fromEditorDraft($draft);
        $showBismillah = (bool) ($canonical['show_bismillah'] ?? true);

        $validator = Validator::make($canonical, $this->validationRules($showBismillah), $this->validationMessages());
        if ($validator->fails()) {
            return [
                'ok' => false,
                'errors' => array_values($validator->errors()->all()),
            ];
        }

        try {
            $saved = $contracts->save($canonical, $user);
            $this->fillFromTemplate($saved);

            return [
                'ok' => true,
                'message' => 'تم حفظ وتعميم عقد الاشتراك بنجاح على جميع العقود.',
                'draft' => $contracts->toEditorDraft($saved),
            ];
        } catch (ValidationException $e) {
            /** @var list<string> $messages */
            $messages = collect($e->errors())->flatten()->map(static fn ($m): string => (string) $m)->values()->all();

            return [
                'ok' => false,
                'errors' => $messages !== [] ? $messages : ['بيانات العقد غير صالحة.'],
            ];
        }
    }

    /**
     * Parse plain text pasted from Word or WhatsApp into structured editor clauses.
     *
     * @return array{ok: bool, clauses?: array<int, array{id: string, title: string, body: string}>, truncated?: bool, error?: string}
     */
    #[Renderless]
    public function importClausesFromText(string $rawText, ContractTemplateService $contracts): array
    {
        $user = auth()->user();
        abort_unless($user && $user->role === 'owner', 403);

        try {
            $parsed = $contracts->parseImportedClauses($rawText);
            $editorClauses = [];
            foreach ($parsed['clauses'] as $clause) {
                $editorClauses[] = [
                    'id' => $clause['id'],
                    'title' => $contracts->toDisplayTokens($clause['title']),
                    'body' => $contracts->itemsToBody($clause['items']),
                ];
            }

            if ($editorClauses === []) {
                return [
                    'ok' => false,
                    'error' => 'لم يتم العثور على بنود صالحة في النص الملصوق.',
                ];
            }

            return [
                'ok' => true,
                'clauses' => $editorClauses,
                'truncated' => $parsed['truncated'],
            ];
        } catch (ValidationException $e) {
            $first = collect($e->errors())->flatten()->first();

            return [
                'ok' => false,
                'error' => is_string($first) ? $first : 'تعذر تحليل النص الملصوق.',
            ];
        }
    }

    public function save(ContractTemplateService $contracts): void
    {
        $user = auth()->user();
        abort_unless($user && $user->role === 'owner', 403);

        $this->validate($this->validationRules($this->show_bismillah), $this->validationMessages());

        try {
            $saved = $contracts->save($this->currentPayload(), $user);
            $this->fillFromTemplate($saved);
            session()->flash('success', 'تم حفظ وتعميم قالب عقد الاشتراك بنجاح على جميع العقود.');
            $this->dispatch('contract-template-synced', draft: $contracts->toEditorDraft($saved), message: 'تم حفظ وتعميم قالب عقد الاشتراك بنجاح.');
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0] ?? 'بيانات غير صالحة.');
            }
        }
    }

    public function resetDefaults(ContractTemplateService $contracts): void
    {
        $user = auth()->user();
        abort_unless($user && $user->role === 'owner', 403);

        $defaults = $contracts->resetToDefaults($user);
        $this->fillFromTemplate($defaults);
        $this->resetValidation();
        session()->flash('success', 'تمت استعادة النص الرسمي الافتراضي لعقد الاشتراك بنجاح.');
        $this->dispatch('contract-template-synced', draft: $contracts->toEditorDraft($defaults), message: 'تمت استعادة النص الرسمي الافتراضي لعقد الاشتراك.');
    }

    /** @return array<string, array<int, mixed>> */
    private function validationRules(bool $showBismillah): array
    {
        return [
            'show_bismillah' => ['boolean'],
            'bismillah_text' => [Rule::requiredIf($showBismillah), 'nullable', 'string', 'max:160'],
            'contract_title' => ['required', 'string', 'max:200'],
            'intro_bullet' => ['nullable', 'string', 'max:120'],
            'intro_subtitle' => ['nullable', 'string', 'max:255'],
            'country_name' => ['required', 'string', 'max:120'],
            'lead_text' => ['required', 'string', 'max:2000'],
            'first_party_title' => ['required', 'string', 'max:200'],
            'first_party_rep_role' => ['required', 'string', 'max:120'],
            'second_party_title' => ['required', 'string', 'max:200'],
            'second_party_role' => ['required', 'string', 'max:120'],
            'show_identity_issued_by' => ['boolean'],
            'preamble_title' => ['nullable', 'string', 'max:160'],
            'preamble_text' => ['nullable', 'string', 'max:3000'],
            'page2_header_prefix' => ['required', 'string', 'max:200'],
            'show_financial_summary' => ['boolean'],
            'clauses' => ['required', 'array', 'min:1', 'max:'.ContractTemplateService::MAX_CLAUSES],
            'clauses.*.title' => ['required', 'string', 'max:255'],
            'clauses.*.items' => ['required', 'array', 'min:1', 'max:'.ContractTemplateService::MAX_ITEMS_PER_CLAUSE],
            'clauses.*.items.*.label' => ['nullable', 'string', 'max:120'],
            'clauses.*.items.*.text' => ['required', 'string', 'max:3000'],
            'first_party_sig_title' => ['required', 'string', 'max:160'],
            'first_party_sig_sub' => ['nullable', 'string', 'max:200'],
            'first_party_sig_label' => ['required', 'string', 'max:160'],
            'second_party_sig_title' => ['required', 'string', 'max:160'],
            'second_party_sig_sub' => ['nullable', 'string', 'max:200'],
            'second_party_sig_label' => ['required', 'string', 'max:160'],
            'footer_text' => ['nullable', 'string', 'max:255'],
            'show_page_numbers' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    private function validationMessages(): array
    {
        return [
            'bismillah_text.required' => 'نص البسملة مطلوب عند تفعيل خيار إظهار البسملة.',
            'contract_title.required' => 'عنوان العقد الرئيسي مطلوب.',
            'country_name.required' => 'اسم الدولة مطلوب.',
            'lead_text.required' => 'النص الافتتاحي للعقد مطلوب.',
            'first_party_title.required' => 'عنوان الطرف الأول مطلوب.',
            'first_party_rep_role.required' => 'صفة ممثل الطرف الأول مطلوبة.',
            'second_party_title.required' => 'عنوان الطرف الثاني مطلوب.',
            'second_party_role.required' => 'صفة الطرف الثاني مطلوبة.',
            'page2_header_prefix.required' => 'بادئة ترويسة الصفحة الثانية مطلوبة.',
            'clauses.required' => 'يجب إضافة بند واحد على الأقل.',
            'clauses.min' => 'يجب إضافة بند واحد على الأقل.',
            'clauses.*.title.required' => 'عنوان كل بند مطلوب.',
            'clauses.*.items.required' => 'يجب كتابة نص داخل كل بند.',
            'clauses.*.items.min' => 'يجب كتابة نص داخل كل بند.',
            'clauses.*.items.*.text.required' => 'نص كل فقرة داخل البند مطلوب.',
            'first_party_sig_title.required' => 'عنوان توقيع الطرف الأول مطلوب.',
            'first_party_sig_label.required' => 'تسمية أسفل خط توقيع الطرف الأول مطلوبة.',
            'second_party_sig_title.required' => 'عنوان توقيع الطرف الثاني مطلوب.',
            'second_party_sig_label.required' => 'تسمية أسفل خط توقيع الطرف الثاني مطلوبة.',
        ];
    }

    /** @param array<string, mixed> $template */
    private function fillFromTemplate(array $template): void
    {
        $this->show_bismillah = (bool) ($template['show_bismillah'] ?? true);
        $this->bismillah_text = (string) ($template['bismillah_text'] ?? '');
        $this->contract_title = (string) ($template['contract_title'] ?? '');
        $this->intro_bullet = (string) ($template['intro_bullet'] ?? '');
        $this->intro_subtitle = (string) ($template['intro_subtitle'] ?? '');
        $this->country_name = (string) ($template['country_name'] ?? '');
        $this->lead_text = (string) ($template['lead_text'] ?? '');
        $this->first_party_title = (string) ($template['first_party_title'] ?? '');
        $this->first_party_rep_role = (string) ($template['first_party_rep_role'] ?? '');
        $this->second_party_title = (string) ($template['second_party_title'] ?? '');
        $this->second_party_role = (string) ($template['second_party_role'] ?? '');
        $this->show_identity_issued_by = (bool) ($template['show_identity_issued_by'] ?? true);
        $this->preamble_title = (string) ($template['preamble_title'] ?? '');
        $this->preamble_text = (string) ($template['preamble_text'] ?? '');
        $this->page2_header_prefix = (string) ($template['page2_header_prefix'] ?? '');
        $this->show_financial_summary = (bool) ($template['show_financial_summary'] ?? false);
        $this->clauses = array_values(is_array($template['clauses'] ?? null) ? $template['clauses'] : []);
        $this->first_party_sig_title = (string) ($template['first_party_sig_title'] ?? '');
        $this->first_party_sig_sub = (string) ($template['first_party_sig_sub'] ?? '');
        $this->first_party_sig_label = (string) ($template['first_party_sig_label'] ?? '');
        $this->second_party_sig_title = (string) ($template['second_party_sig_title'] ?? '');
        $this->second_party_sig_sub = (string) ($template['second_party_sig_sub'] ?? '');
        $this->second_party_sig_label = (string) ($template['second_party_sig_label'] ?? '');
        $this->footer_text = (string) ($template['footer_text'] ?? '');
        $this->show_page_numbers = (bool) ($template['show_page_numbers'] ?? true);
    }

    /** @return array<string, mixed> */
    private function currentPayload(): array
    {
        return [
            'show_bismillah' => $this->show_bismillah,
            'bismillah_text' => $this->bismillah_text,
            'contract_title' => $this->contract_title,
            'intro_bullet' => $this->intro_bullet,
            'intro_subtitle' => $this->intro_subtitle,
            'country_name' => $this->country_name,
            'lead_text' => $this->lead_text,
            'first_party_title' => $this->first_party_title,
            'first_party_rep_role' => $this->first_party_rep_role,
            'second_party_title' => $this->second_party_title,
            'second_party_role' => $this->second_party_role,
            'show_identity_issued_by' => $this->show_identity_issued_by,
            'preamble_title' => $this->preamble_title,
            'preamble_text' => $this->preamble_text,
            'page2_header_prefix' => $this->page2_header_prefix,
            'show_financial_summary' => $this->show_financial_summary,
            'clauses' => array_values($this->clauses),
            'first_party_sig_title' => $this->first_party_sig_title,
            'first_party_sig_sub' => $this->first_party_sig_sub,
            'first_party_sig_label' => $this->first_party_sig_label,
            'second_party_sig_title' => $this->second_party_sig_title,
            'second_party_sig_sub' => $this->second_party_sig_sub,
            'second_party_sig_label' => $this->second_party_sig_label,
            'footer_text' => $this->footer_text,
            'show_page_numbers' => $this->show_page_numbers,
        ];
    }

    public function render(ContractTemplateService $contracts, SettingsService $settings): View
    {
        $logoSetting = trim((string) $settings->get('report.logo_path', ''));
        if ($logoSetting !== '' && (file_exists(storage_path('app/public/'.$logoSetting)) || file_exists(public_path('storage/'.$logoSetting)))) {
            $gymLogo = asset('storage/'.$logoSetting);
        } else {
            $gymLogo = asset('winner-gym/logo-light.png');
        }

        $gymMeta = [
            'gym_name' => (string) $settings->get('gym.name', 'WINNER GYM — صالة وينر الرياضية'),
            'gym_tagline' => trim((string) $settings->get('report.tagline', '')) ?: 'صالة وينر الرياضية للياقة وبناء الأجسام',
            'gym_location' => trim((string) $settings->get('gym.location', '')) ?: 'المكلا، اليمن',
            'gym_phone' => trim((string) $settings->get('gym.phone', '')) ?: '—',
            'manager_name' => trim((string) $settings->get('gym.manager_name', '')) ?: 'إدارة النادي',
            'commercial_register' => trim((string) $settings->get('gym.commercial_register', '')) ?: '—',
            'gym_logo' => $gymLogo,
        ];

        $previewTemplate = $contracts->normalize($this->currentPayload());
        $previewContext = $contracts->samplePreviewContext($gymMeta, $previewTemplate);
        /** @var array<string, string> $previewVars */
        $previewVars = $previewContext['vars'];

        return view('livewire.admin.contract-template-index', [
            'initialDraft' => $contracts->toEditorDraft($previewTemplate),
            'presets' => $contracts->presets(),
            'clauseLibrary' => $contracts->clauseLibrary(),
            'placeholderGroups' => $contracts->placeholderGroups(),
            'placeholders' => $contracts->placeholders(),
            'previewContext' => [
                'dayNumber' => $previewContext['dayNumber'],
                'monthNumber' => $previewContext['monthNumber'],
                'yearNumber' => $previewContext['yearNumber'],
                'vars' => $previewVars,
            ],
            'gymMeta' => $gymMeta,
            'maxClauses' => ContractTemplateService::MAX_CLAUSES,
            'maxItemsPerClause' => ContractTemplateService::MAX_ITEMS_PER_CLAUSE,
            'maxImportChars' => ContractTemplateService::MAX_IMPORT_CHARS,
        ]);
    }
}
