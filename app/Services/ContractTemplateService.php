<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Support\NumberFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContractTemplateService
{
    public const SETTINGS_KEY = 'contract.template';

    public const CACHE_KEY = 'winner-gym:contract-template:v1';

    public const TEMPLATE_VERSION = 1;

    public const MAX_CLAUSES = 20;

    public const MAX_ITEMS_PER_CLAUSE = 10;

    public const MAX_IMPORT_CHARS = 20000;

    public function __construct(private AuditService $audit) {}

    /**
     * Whitelist of dynamic placeholders allowed inside contract text.
     *
     * @return array<string, string>
     */
    public function placeholders(): array
    {
        return [
            'member_name' => 'اسم المتدرب',
            'membership_code' => 'كود العضوية',
            'member_phone' => 'هاتف المتدرب',
            'member_identity' => 'رقم الهوية',
            'member_address' => 'عنوان المتدرب',
            'package_name' => 'اسم الباقة',
            'final_price' => 'المبلغ النهائي',
            'currency' => 'العملة',
            'paid_amount' => 'المبلغ المدفوع',
            'remaining_amount' => 'المبلغ المتبقي',
            'payment_plan' => 'خطة الدفع',
            'start_date' => 'تاريخ البدء',
            'end_date' => 'تاريخ الانتهاء',
            'duration_text' => 'وصف المدة',
            'duration_unit' => 'وحدة التجديد',
            'period_label' => 'فترة التدريب',
            'gym_name' => 'اسم النادي',
            'gym_location' => 'موقع النادي',
            'gym_phone' => 'هاتف النادي',
            'manager_name' => 'مدير النادي',
            'commercial_register' => 'السجل التجاري',
            'day_name' => 'اسم اليوم',
            'contract_date' => 'تاريخ العقد',
            'country_name' => 'اسم الدولة',
        ];
    }

    /**
     * Categorized placeholders for user-friendly Arabic picker menus.
     *
     * @return array<int, array{key: string, title: string, items: array<int, array{key: string, label: string, token: string}>}>
     */
    public function placeholderGroups(): array
    {
        $all = $this->placeholders();
        $groups = [
            'member' => [
                'title' => 'بيانات المتدرب',
                'keys' => ['member_name', 'membership_code', 'member_phone', 'member_identity', 'member_address'],
            ],
            'subscription' => [
                'title' => 'الباقة والمبالغ والتواريخ',
                'keys' => ['package_name', 'final_price', 'currency', 'paid_amount', 'remaining_amount', 'payment_plan', 'start_date', 'end_date', 'duration_text', 'duration_unit', 'period_label'],
            ],
            'club' => [
                'title' => 'النادي والتاريخ',
                'keys' => ['gym_name', 'gym_location', 'gym_phone', 'manager_name', 'commercial_register', 'day_name', 'contract_date', 'country_name'],
            ],
        ];

        $result = [];
        foreach ($groups as $groupKey => $group) {
            $items = [];
            foreach ($group['keys'] as $key) {
                $label = $all[$key];
                $items[] = [
                    'key' => $key,
                    'label' => $label,
                    'token' => '«'.$label.'»',
                ];
            }
            $result[] = [
                'key' => $groupKey,
                'title' => $group['title'],
                'items' => $items,
            ];
        }

        return $result;
    }

    /**
     * Convert canonical `{member_name}` tokens into readable Arabic `«اسم المتدرب»` tokens.
     */
    public function toDisplayTokens(string $text): string
    {
        $allowed = $this->placeholders();

        return (string) preg_replace_callback('/\{([a-z0-9_]+)\}/', static function (array $matches) use ($allowed): string {
            $key = $matches[1];
            if (! array_key_exists($key, $allowed)) {
                return $matches[0];
            }

            return '«'.$allowed[$key].'»';
        }, $text);
    }

    /**
     * Convert Arabic `«اسم المتدرب»` tokens back into canonical `{member_name}` tokens.
     * Existing canonical `{member_name}` tokens are preserved as-is.
     */
    public function toCanonicalTokens(string $text): string
    {
        /** @var array<string, string> $labelToKey */
        $labelToKey = [];
        foreach ($this->placeholders() as $key => $label) {
            $labelToKey[$label] = $key;
        }

        return (string) preg_replace_callback('/«\s*([^«»]+?)\s*»/u', static function (array $matches) use ($labelToKey): string {
            $label = trim($matches[1]);
            if (! array_key_exists($label, $labelToKey)) {
                return $matches[0];
            }

            return '{'.$labelToKey[$label].'}';
        }, $text);
    }

    /**
     * Flatten structured clause items into a clean plain-text body for single-textarea editing.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function itemsToBody(array $items): string
    {
        $lines = [];
        foreach ($items as $item) {
            $label = trim((string) ($item['label'] ?? ''));
            $text = trim(str_replace(["\r\n", "\r"], "\n", (string) ($item['text'] ?? '')));
            if ($text === '') {
                continue;
            }
            if ($label !== '') {
                $prefix = str_ends_with($label, ':') ? $label : $label.':';
                $lines[] = $this->toDisplayTokens($prefix.' '.$text);
            } else {
                $lines[] = $this->toDisplayTokens($text);
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Parse a single plain-text clause body into structured `{label, text}` items.
     * Lines starting with a short Arabic/text label followed by `:` are bolded automatically.
     *
     * @return array<int, array{label: string, text: string}>
     */
    public function bodyToItems(string $body): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $this->toCanonicalTokens($body));
        $rawLines = explode("\n", $normalized);
        $cleanLines = [];
        foreach ($rawLines as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                $cleanLines[] = $trimmed;
            }
        }

        if ($cleanLines === []) {
            return [];
        }

        // If the user pasted more lines than MAX_ITEMS_PER_CLAUSE, merge excess lines cleanly into the last item.
        if (count($cleanLines) > self::MAX_ITEMS_PER_CLAUSE) {
            $head = array_slice($cleanLines, 0, self::MAX_ITEMS_PER_CLAUSE - 1);
            $tail = implode("\n", array_slice($cleanLines, self::MAX_ITEMS_PER_CLAUSE - 1));
            $head[] = $tail;
            $cleanLines = $head;
        }

        $items = [];
        foreach ($cleanLines as $line) {
            [$label, $text] = $this->splitOptionalLabel($line);
            $items[] = [
                'label' => mb_substr($label, 0, 120),
                'text' => mb_substr($text, 0, 3000),
            ];
        }

        return $items;
    }

    /**
     * Extract an optional short bold label from the start of a line (e.g. `سياسة التجميد: نص`).
     *
     * @return array{0: string, 1: string}
     */
    private function splitOptionalLabel(string $line): array
    {
        $colonPos = mb_strpos($line, ':');
        if ($colonPos === false || $colonPos < 2 || $colonPos > 52) {
            return ['', $line];
        }

        $candidate = trim(mb_substr($line, 0, $colonPos));
        $rest = mb_substr($line, $colonPos + 1);

        // Must be followed by whitespace (avoids splitting times like 08:00 or URLs like https://)
        if ($rest === '' || ! preg_match('/^\s+/u', $rest)) {
            return ['', $line];
        }

        $restTrimmed = trim($rest);
        if ($restTrimmed === '') {
            return ['', $line];
        }

        // Ignore sentence-like prefixes, placeholders, or long phrases
        if (preg_match('/[،.؟!{}«»]/u', $candidate)) {
            return ['', $line];
        }

        $wordCount = count(preg_split('/\s+/u', $candidate) ?: []);
        if ($wordCount > 5) {
            return ['', $line];
        }

        return [$candidate.':', $restTrimmed];
    }

    /**
     * Strip leading numeric prefixes (Arabic-Indic or Western) and prepend sequential numbering.
     */
    public function renumberClauseTitle(string $title, int $number): string
    {
        $clean = trim((string) preg_replace('/^\s*[0-9٠-٩]+\s*[-–—\.\)]\s*/u', '', $title));
        if ($clean === '') {
            $clean = 'بند جديد';
        }

        return $number.'- '.$clean;
    }

    /**
     * Convert a canonical template into an editor-friendly draft (Arabic tokens + single textarea per clause).
     *
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>
     */
    public function toEditorDraft(array $template): array
    {
        $normalized = $this->normalize($template);
        $clauses = [];
        /** @var array<int, array<string, mixed>> $rawClauses */
        $rawClauses = is_array($normalized['clauses'] ?? null) ? $normalized['clauses'] : [];
        foreach ($rawClauses as $idx => $clause) {
            /** @var array<int, array<string, mixed>> $items */
            $items = is_array($clause['items'] ?? null) ? $clause['items'] : [];
            $clauses[] = [
                'id' => (string) ($clause['id'] ?? 'clause-'.($idx + 1)),
                'title' => $this->toDisplayTokens((string) ($clause['title'] ?? '')),
                'body' => $this->itemsToBody($items),
            ];
        }

        return [
            'show_bismillah' => (bool) $normalized['show_bismillah'],
            'bismillah_text' => (string) $normalized['bismillah_text'],
            'contract_title' => $this->toDisplayTokens((string) $normalized['contract_title']),
            'intro_bullet' => (string) $normalized['intro_bullet'],
            'intro_subtitle' => (string) $normalized['intro_subtitle'],
            'country_name' => (string) $normalized['country_name'],
            'lead_text' => $this->toDisplayTokens((string) $normalized['lead_text']),
            'first_party_title' => (string) $normalized['first_party_title'],
            'first_party_rep_role' => (string) $normalized['first_party_rep_role'],
            'second_party_title' => (string) $normalized['second_party_title'],
            'second_party_role' => (string) $normalized['second_party_role'],
            'show_identity_issued_by' => (bool) $normalized['show_identity_issued_by'],
            'preamble_title' => (string) $normalized['preamble_title'],
            'preamble_text' => $this->toDisplayTokens((string) $normalized['preamble_text']),
            'page2_header_prefix' => $this->toDisplayTokens((string) $normalized['page2_header_prefix']),
            'show_financial_summary' => (bool) $normalized['show_financial_summary'],
            'clauses' => $clauses,
            'first_party_sig_title' => (string) $normalized['first_party_sig_title'],
            'first_party_sig_sub' => $this->toDisplayTokens((string) $normalized['first_party_sig_sub']),
            'first_party_sig_label' => (string) $normalized['first_party_sig_label'],
            'second_party_sig_title' => (string) $normalized['second_party_sig_title'],
            'second_party_sig_sub' => $this->toDisplayTokens((string) $normalized['second_party_sig_sub']),
            'second_party_sig_label' => (string) $normalized['second_party_sig_label'],
            'footer_text' => $this->toDisplayTokens((string) $normalized['footer_text']),
            'show_page_numbers' => (bool) $normalized['show_page_numbers'],
        ];
    }

    /**
     * Convert an incoming editor draft back into canonical template structure.
     *
     * @param  array<string, mixed>  $draft
     * @return array<string, mixed>
     */
    public function fromEditorDraft(array $draft): array
    {
        $rawClauses = is_array($draft['clauses'] ?? null) ? array_values($draft['clauses']) : [];
        $clauses = [];
        foreach ($rawClauses as $idx => $clause) {
            if (! is_array($clause)) {
                continue;
            }

            $title = $this->toCanonicalTokens(trim((string) ($clause['title'] ?? '')));
            $items = [];
            if (array_key_exists('body', $clause) && is_string($clause['body'])) {
                $items = $this->bodyToItems($clause['body']);
            } elseif (isset($clause['items']) && is_array($clause['items'])) {
                foreach (array_values($clause['items']) as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $items[] = [
                        'label' => $this->toCanonicalTokens(trim((string) ($item['label'] ?? ''))),
                        'text' => $this->toCanonicalTokens(trim((string) ($item['text'] ?? ''))),
                    ];
                }
            }

            $clauseId = trim((string) ($clause['id'] ?? ''));
            $clauses[] = [
                'id' => $clauseId !== '' ? mb_substr($clauseId, 0, 60) : 'clause-'.($idx + 1).'-'.Str::lower(Str::random(4)),
                'title' => $title,
                'items' => $items,
            ];
        }

        return [
            'show_bismillah' => (bool) ($draft['show_bismillah'] ?? true),
            'bismillah_text' => (string) ($draft['bismillah_text'] ?? ''),
            'contract_title' => $this->toCanonicalTokens((string) ($draft['contract_title'] ?? '')),
            'intro_bullet' => (string) ($draft['intro_bullet'] ?? ''),
            'intro_subtitle' => (string) ($draft['intro_subtitle'] ?? ''),
            'country_name' => (string) ($draft['country_name'] ?? ''),
            'lead_text' => $this->toCanonicalTokens((string) ($draft['lead_text'] ?? '')),
            'first_party_title' => (string) ($draft['first_party_title'] ?? ''),
            'first_party_rep_role' => (string) ($draft['first_party_rep_role'] ?? ''),
            'second_party_title' => (string) ($draft['second_party_title'] ?? ''),
            'second_party_role' => (string) ($draft['second_party_role'] ?? ''),
            'show_identity_issued_by' => (bool) ($draft['show_identity_issued_by'] ?? true),
            'preamble_title' => (string) ($draft['preamble_title'] ?? ''),
            'preamble_text' => $this->toCanonicalTokens((string) ($draft['preamble_text'] ?? '')),
            'page2_header_prefix' => $this->toCanonicalTokens((string) ($draft['page2_header_prefix'] ?? '')),
            'show_financial_summary' => (bool) ($draft['show_financial_summary'] ?? false),
            'clauses' => $clauses,
            'first_party_sig_title' => (string) ($draft['first_party_sig_title'] ?? ''),
            'first_party_sig_sub' => $this->toCanonicalTokens((string) ($draft['first_party_sig_sub'] ?? '')),
            'first_party_sig_label' => (string) ($draft['first_party_sig_label'] ?? ''),
            'second_party_sig_title' => (string) ($draft['second_party_sig_title'] ?? ''),
            'second_party_sig_sub' => $this->toCanonicalTokens((string) ($draft['second_party_sig_sub'] ?? '')),
            'second_party_sig_label' => (string) ($draft['second_party_sig_label'] ?? ''),
            'footer_text' => $this->toCanonicalTokens((string) ($draft['footer_text'] ?? '')),
            'show_page_numbers' => (bool) ($draft['show_page_numbers'] ?? true),
        ];
    }

    /**
     * Ready-to-use complete contract presets (1-click apply in editor).
     *
     * @return array<int, array{key: string, name: string, badge: string, description: string, draft: array<string, mixed>}>
     */
    public function presets(): array
    {
        $official = $this->defaults();

        $concise = [
            ...$official,
            'contract_title' => 'اتفاقية اشتراك متدرب',
            'intro_bullet' => '',
            'intro_subtitle' => 'اشتراك تدريبي رياضي',
            'lead_text' => 'تم تحرير هذه الاتفاقية يوم {day_name} الموافق {contract_date} بين {gym_name} والطرف الثاني {member_name}.',
            'preamble_text' => 'اتفق الطرفان على اشتراك المتدرب {member_name} في باقة {package_name} اعتباراً من {start_date} وحتى {end_date} وفق الشروط المختصرة أدناه:',
            'show_financial_summary' => false,
            'clauses' => [
                [
                    'id' => 'clause-1',
                    'title' => '1- مدة الاشتراك والتدريب',
                    'items' => [
                        ['label' => '', 'text' => 'يسري هذا الاشتراك {duration_text} في {period_label} من تاريخ {start_date} إلى {end_date}.'],
                    ],
                ],
                [
                    'id' => 'clause-2',
                    'title' => '2- الرسوم وسياسة الاسترداد',
                    'items' => [
                        ['label' => '', 'text' => 'قيمة الباقة المختارة ({package_name}) هي {final_price} {currency}، ولا تُسترد الرسوم بعد بدء الاشتراك إلا وفق لائحة الإدارة.'],
                    ],
                ],
                [
                    'id' => 'clause-3',
                    'title' => '3- الالتزام بقواعد النادي',
                    'items' => [
                        ['label' => '', 'text' => 'يلتزم المتدرب بالحضور في مواعيد الفترة المخصصة والزي الرياضي والمحافظة على الأجهزة والآداب العامة داخل النادي.'],
                    ],
                ],
                [
                    'id' => 'clause-4',
                    'title' => '4- السلامة والمسؤولية',
                    'items' => [
                        ['label' => '', 'text' => 'يقر المتدرب بسلامته الصحية لممارسة التمارين الرياضية ويتحمل مسؤولية مقتنياته الشخصية ما لم تُسلَّم لإدارة الأمانات.'],
                    ],
                ],
            ],
        ];

        $installments = [
            ...$official,
            'contract_title' => 'عقد اشتراك متدرب (شامل شروط التقسيط)',
            'show_financial_summary' => true,
            'clauses' => [
                [
                    'id' => 'clause-1',
                    'title' => '1- البند الأول: الباقة وفترة التدريب',
                    'items' => [
                        ['label' => 'المدة:', 'text' => 'يُعتبر هذا الاشتراك {duration_text} ويبدأ في {start_date} وينتهي في {end_date} ضمن {period_label}.'],
                        ['label' => 'المواعيد:', 'text' => 'يلتزم المتدرب بأوقات الدخول المحددة للفترة المخصصة له دون تجاوز.'],
                    ],
                ],
                [
                    'id' => 'clause-2',
                    'title' => '2- البند الثاني: القيمة المالية وخطة التقسيط',
                    'items' => [
                        ['label' => 'قيمة الاشتراك:', 'text' => 'إجمالي قيمة باقة {package_name} هو {final_price} {currency} بخطة دفع ({payment_plan})، والمدفوع عند التعاقد {paid_amount} {currency}، والمتبقي {remaining_amount} {currency}.'],
                        ['label' => 'الالتزام بالسداد:', 'text' => 'يلتزم المتدرب بسداد الأقساط المتبقية في مواعيد استحقاقها المحددة في النظام، ويحق للإدارة تعليق الدخول مؤقتاً عند التأخر عن السداد حتى تسوية المبلغ المستحق.'],
                    ],
                ],
                [
                    'id' => 'clause-3',
                    'title' => '3- البند الثالث: سياسة التجميد والإلغاء والاسترداد',
                    'items' => [
                        ['label' => 'التجميد:', 'text' => 'يُسمح بطلب تجميد الاشتراك لعذر مقبول وموثّق وبموافقة الإدارة المسبقة وفق المدة المعتمدة في النادي.'],
                        ['label' => 'الاسترداد:', 'text' => 'تخضع أي طلبات استرداد أو إلغاء لموافقة الإدارة ولا يتجاوز المبلغ المسترد الحد الأقصى المعتمد في لائحة النادي.'],
                    ],
                ],
                [
                    'id' => 'clause-4',
                    'title' => '4- البند الرابع: الإقرار الصحي وإخلاء المسؤولية',
                    'items' => [
                        ['label' => '', 'text' => 'يقر الطرف الثاني بأنه لائق صحياً لممارسة الأنشطة الرياضية ولا يعاني من أمراض تمنعه من التمرين، ويتعهد بإبلاغ الإدارة والمدرب فوراً بأي حالة صحية طارئة.'],
                    ],
                ],
                [
                    'id' => 'clause-5',
                    'title' => '5- البند الخامس: الخزائن والمقتنيات والآداب العامة',
                    'items' => [
                        ['label' => 'الأمانات:', 'text' => 'النادي غير مسؤول عن فقدان المقتنيات الشخصية أو المبالغ النقدية المتروكة خارج الخزائن المخصصة للأمانات.'],
                        ['label' => 'السلوك والزي:', 'text' => 'يلتزم المتدرب بالزي الرياضي المحتشم، واستخدام المنشفة، والمحافظة على الأجهزة، ويُمنع منعاً باتاً التصوير داخل الصالة دون إذن الإدارة.'],
                    ],
                ],
                [
                    'id' => 'clause-6',
                    'title' => '6- البند السادس: الأحكام العامة',
                    'items' => [
                        ['label' => '', 'text' => 'تسري أحكام القوانين النافذة واللوائح الداخلية في {country_name} فيما لم يرد به نص في هذا العقد، ويُعد التوقيع أدناه إقراراً كاملاً بالاطلاع والموافقة.'],
                    ],
                ],
            ],
        ];

        return [
            [
                'key' => 'official',
                'name' => 'العقد الرسمي القياسي',
                'badge' => 'موصى به',
                'description' => 'النص الرسمي المعتمد حالياً — صفحتان A4 جاهزتان للطباعة.',
                'draft' => $this->toEditorDraft($official),
            ],
            [
                'key' => 'concise',
                'name' => 'عقد مختصر وسريع',
                'badge' => 'بسيط',
                'description' => 'صياغة قصيرة ومباشرة من 4 بنود واضحة للصالات اليومية.',
                'draft' => $this->toEditorDraft($concise),
            ],
            [
                'key' => 'installments_strict',
                'name' => 'شامل للتقسيط والشروط',
                'badge' => 'تفصيلي',
                'description' => 'يُفعّل جدول المبالغ والمتبقي مع بنود التقسيط والتجميد والإقرار الصحي.',
                'draft' => $this->toEditorDraft($installments),
            ],
        ];
    }

    /**
     * Ready-made clause library for 1-click insertion inside the editor.
     *
     * @return array<int, array{key: string, title: string, summary: string, body: string}>
     */
    public function clauseLibrary(): array
    {
        return [
            [
                'key' => 'freeze',
                'title' => 'سياسة تجميد الاشتراك (الإيقاف المؤقت)',
                'summary' => 'ضوابط إيقاف الاشتراك مؤقتاً بعذر مقبول.',
                'body' => "طلب التجميد: يحق للمتدرب التقدم بطلب تجميد الاشتراك لفترة محددة بعذر طبي أو سفر موثق وبموافقة مسبقة من الإدارة.\nاحتساب المدة: لا يُحتسب التجميد بأثر رجعي، وتُمدد مدة الاشتراك بما يعادل أيام التجميد المعتمدة فقط.",
            ],
            [
                'key' => 'medical',
                'title' => 'الإقرار الصحي وإخلاء المسؤولية الطبية',
                'summary' => 'إقرار المتدرب بسلامته الصحية قبل التمرين.',
                'body' => "اللياقة الصحية: يقر الطرف الثاني بأنه لائق صحياً لممارسة التمارين الرياضية ولا يعاني من أي مرض مزمن أو إصابة تمنعه من التدريب دون استشارة طبية.\nالإبلاغ الفوري: يلتزم المتدرب بإبلاغ الإدارة والمدرب عن أي حالة صحية أو إصابة قبل بدء التمرين.",
            ],
            [
                'key' => 'lockers',
                'title' => 'الخزائن والأمانات والمقتنيات الشخصية',
                'summary' => 'حدود مسؤولية النادي عن المقتنيات المفقودة.',
                'body' => "مسؤولية الحفظ: يلتزم المتدرب بالمحافظة على مقتنياته الشخصية وعدم ترك الأشياء الثمينة أو المبالغ النقدية مكشوفة داخل الصالة.\nإخلاء المسؤولية: لا يتحمل «اسم النادي» مسؤولية فقدان أو تلف أي مقتنيات غير مسلَّمة رسمياً لإدارة الأمانات.",
            ],
            [
                'key' => 'conduct',
                'title' => 'الآداب العامة والزي الرياضي ومنع التصوير',
                'summary' => 'قواعد السلوك والحفاظ على خصوصية المتدربين.',
                'body' => "الزي الرياضي: يلتزم المتدرب بارتداء الزي الرياضي المناسب والحذاء النظيف المخصص للصالة مع استخدام منشفة شخصية.\nمنع التصوير: يُمنع منعاً باتاً تصوير المتدربين أو المرافق داخل الصالة حفاظاً على خصوصية الجميع.\nالاحترام المتبادل: يحق للإدارة إنهاء الاشتراك دون تعويض في حال تكرار المخالفات أو الإساءة للموظفين أو الأعضاء.",
            ],
            [
                'key' => 'installments',
                'title' => 'أحكام التقسيط والالتزام بمواعيد السداد',
                'summary' => 'شروط دفع الأقساط وتعليق الدخول عند التأخر.',
                'body' => "خطة السداد: إجمالي باقة «اسم الباقة» هو «المبلغ النهائي» «العملة» بنظام («خطة الدفع»)، المدفوع «المبلغ المدفوع» «العملة» والمتبقي «المبلغ المتبقي» «العملة».\nالتأخر عن السداد: يلتزم المتدرب بسداد كل قسط في تاريخ استحقاقه، ويتوقف الدخول تلقائياً عند وجود قسط متأخر حتى إتمام السداد.",
            ],
            [
                'key' => 'transfer_cancel',
                'title' => 'سياسة نقل الاشتراك أو الإلغاء المبكر',
                'summary' => 'تنظيم التنازل للغير أو إنهاء الاشتراك قبل موعده.',
                'body' => "شخصية العضوية: العضوية شخصية ومرتبطة بالمتدرب «اسم المتدرب» ولا يجوز التنازل عنها أو استخدامها من قِبل شخص آخر إلا بموافقة خطية من الإدارة.\nالإلغاء المبكر: تخضع طلبات الإلغاء والاسترداد للوائح النادي المعتمدة ولا تتجاوز الحد الأقصى المسموح به للاسترداد.",
            ],
            [
                'key' => 'period_hours',
                'title' => 'الالتزام بأوقات الفترة المخصصة',
                'summary' => 'التقيد بمواعيد فترة الرجال أو النساء وساعات العمل.',
                'body' => 'مواعيد الحضور: يلتزم المتدرب بالحضور ضمن أوقات «فترة التدريب» المعتمدة في جدول عمل النادي فقط، وتحتفظ الإدارة بحق تعديل أوقات العمل عند الضرورة مع إشعار الأعضاء.',
            ],
            [
                'key' => 'equipment',
                'title' => 'المحافظة على الأجهزة والمرافق الرياضية',
                'summary' => 'الاستخدام السليم للأجهزة وتحمّل تكلفة الإتلاف العمد.',
                'body' => "الاستخدام الآمن: يلتزم المتدرب بإعادة الأوزان إلى أماكنها بعد التمرين وعدم إساءة استخدام الأجهزة الرياضية.\nالتلفيات: يتحمل المتدرب تكلفة إصلاح أو استبدال أي جهاز أو مرفق يتعرض للتلف بسبب سوء الاستخدام المتعمد أو الإهمال الجسيم.",
            ],
        ];
    }

    /**
     * Parse plain text pasted from Word or WhatsApp into safe, structured contract clauses.
     * Input is treated strictly as plain text (no HTML rendering allowed).
     *
     * @return array{clauses: array<int, array{id: string, title: string, items: array<int, array{label: string, text: string}>}>, truncated: bool}
     */
    public function parseImportedClauses(string $rawText): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $rawText);
        // Remove invisible control characters except newline and tab
        $normalized = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $normalized);
        $normalized = trim($normalized);

        if ($normalized === '') {
            throw ValidationException::withMessages([
                'import_text' => 'الرجاء لصق نص البنود أولاً قبل الاستخراج.',
            ]);
        }

        if (mb_strlen($normalized) > self::MAX_IMPORT_CHARS) {
            throw ValidationException::withMessages([
                'import_text' => 'النص الملصوق طويل جداً. الحد الأقصى هو '.number_format(self::MAX_IMPORT_CHARS).' حرف.',
            ]);
        }

        $normalized = $this->toCanonicalTokens($normalized);
        $lines = explode("\n", $normalized);
        /** @var array<int, array{title: string, lines: list<string>}> $parsedSections */
        $parsedSections = [];
        $currentTitle = '';
        /** @var list<string> $currentLines */
        $currentLines = [];
        $lastNumber = 0;
        $prevWasBlank = true;

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                $prevWasBlank = true;

                continue;
            }

            $headingCheck = $this->detectHeadingLine($line, $lastNumber, $prevWasBlank, $currentTitle !== '');
            if ($headingCheck['is_heading']) {
                $parsedSections = $this->appendImportedSection($parsedSections, $currentTitle, $currentLines);
                $currentTitle = $headingCheck['title'];
                $currentLines = $headingCheck['inline_body'] !== '' ? [$headingCheck['inline_body']] : [];
                if ($headingCheck['number'] > 0) {
                    $lastNumber = $headingCheck['number'];
                }
                $prevWasBlank = false;

                continue;
            }

            $currentLines[] = $line;
            $prevWasBlank = false;
        }
        $parsedSections = $this->appendImportedSection($parsedSections, $currentTitle, $currentLines);

        // Fallback: if everything landed in a single generic section separated by blank lines, split by blank lines.
        if (count($parsedSections) === 1 && $parsedSections[0]['title'] === 'بند مستورد') {
            $blocks = preg_split('/\n{2,}/', $normalized) ?: [];
            $blocks = array_values(array_filter(array_map('trim', $blocks), static fn (string $b): bool => $b !== ''));
            if (count($blocks) > 1) {
                $parsedSections = [];
                foreach ($blocks as $idx => $block) {
                    $bLines = array_values(array_filter(array_map('trim', explode("\n", $block)), static fn (string $l): bool => $l !== ''));
                    if (count($bLines) >= 2 && mb_strlen($bLines[0]) <= 120) {
                        $parsedSections[] = [
                            'title' => array_shift($bLines),
                            'lines' => $bLines,
                        ];
                    } else {
                        $parsedSections[] = [
                            'title' => 'بند '.($idx + 1),
                            'lines' => $bLines,
                        ];
                    }
                }
            }
        }

        $truncated = count($parsedSections) > self::MAX_CLAUSES;
        $clauses = [];
        foreach (array_slice($parsedSections, 0, self::MAX_CLAUSES) as $idx => $section) {
            $items = $this->bodyToItems(implode("\n", $section['lines']));
            if ($items === []) {
                continue;
            }
            $clauses[] = [
                'id' => 'clause-'.($idx + 1).'-'.Str::lower(Str::random(4)),
                'title' => mb_substr($this->renumberClauseTitle($section['title'], $idx + 1), 0, 255),
                'items' => $items,
            ];
        }

        return [
            'clauses' => $clauses,
            'truncated' => $truncated,
        ];
    }

    /**
     * Append a completed imported clause section cleanly without closure side-effects.
     *
     * @param  array<int, array{title: string, lines: list<string>}>  $sections
     * @param  list<string>  $lines
     * @return array<int, array{title: string, lines: list<string>}>
     */
    private function appendImportedSection(array $sections, string $title, array $lines): array
    {
        $bodyLines = array_values(array_filter(array_map('trim', $lines), static fn (string $l): bool => $l !== ''));
        if ($title === '' && $bodyLines === []) {
            return $sections;
        }

        if ($title === '') {
            $title = 'بند مستورد';
        }

        if ($bodyLines === []) {
            $bodyLines = [$title];
        }

        $sections[] = [
            'title' => $title,
            'lines' => $bodyLines,
        ];

        return $sections;
    }

    /**
     * Detect whether a line looks like a contract clause heading (e.g. `1- ...`, `البند الأول:`, `أولاً:`).
     *
     * @return array{is_heading: bool, title: string, inline_body: string, number: int}
     */
    private function detectHeadingLine(string $line, int $lastNumber, bool $prevWasBlank, bool $hasCurrentClause): array
    {
        $arabicDigits = ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'];

        // Explicit Arabic clause keywords
        if (preg_match('/^(البند|المادة|مادة|بند)\s+[^:\n]{1,120}(?::\s*(.*))?$/u', $line, $m) === 1 && mb_strlen($line) <= 180) {
            $parts = explode(':', $line, 2);
            $title = trim($parts[0]);
            $inlineBody = isset($parts[1]) ? trim($parts[1]) : '';
            if (mb_strlen($inlineBody) <= 50 && ! str_contains($inlineBody, '.')) {
                // Likely `البند الأول: نظام التدريب` (short subtitle belongs in heading)
                return ['is_heading' => true, 'title' => $line, 'inline_body' => '', 'number' => $lastNumber];
            }

            return ['is_heading' => true, 'title' => $title, 'inline_body' => $inlineBody, 'number' => $lastNumber];
        }

        // Ordinal Arabic headings (أولاً:, ثانياً:, ...)
        if (preg_match('/^(أولا|أولاً|ثانيا|ثانياً|ثالثا|ثالثاً|رابعا|رابعاً|خامسا|خامساً|سادسا|سادساً|سابعا|سابعاً|ثامنا|ثامناً|تاسعا|تاسعاً|عاشرا|عاشراً)\s*[:\-–—]/u', $line) === 1 && mb_strlen($line) <= 180) {
            $parts = preg_split('/[:\-–—]/u', $line, 2) ?: [$line];
            $title = trim($parts[0]);
            $rest = isset($parts[1]) ? trim($parts[1]) : '';
            if ($rest !== '' && mb_strlen($rest) <= 50 && ! str_contains($rest, '.')) {
                return ['is_heading' => true, 'title' => $line, 'inline_body' => '', 'number' => $lastNumber];
            }

            return ['is_heading' => true, 'title' => $title, 'inline_body' => $rest, 'number' => $lastNumber];
        }

        // Numbered heading: `1- ...`, `1. ...`, `١- ...`, `1) ...`
        if (preg_match('/^([0-9٠-٩]{1,2})\s*([-–—\.\)])\s*(.+)$/u', $line, $m) === 1) {
            $num = (int) strtr($m[1], $arabicDigits);
            $rest = trim($m[3]);
            $looksSequential = $num > 0 && ($num === $lastNumber + 1 || (! $hasCurrentClause && $num === 1));
            $shortTitle = mb_strlen($rest) <= 120 && ! str_ends_with($rest, '.');

            if ($looksSequential || ($prevWasBlank && $shortTitle)) {
                return ['is_heading' => true, 'title' => $line, 'inline_body' => '', 'number' => $num];
            }
        }

        return ['is_heading' => false, 'title' => '', 'inline_body' => '', 'number' => 0];
    }

    /**
     * Default official contract template matching the legacy printed agreement verbatim.
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'version' => self::TEMPLATE_VERSION,
            'show_bismillah' => true,
            'bismillah_text' => 'بسم الله الرحمن الرحيم',
            'contract_title' => '(عـقــد اشـتــراك مـتــدرب)',
            'intro_bullet' => '• المقدمة:',
            'intro_subtitle' => 'عقد عمل / تقديم خدمات تدريبية رياضية',
            'country_name' => 'الجمهورية اليمنية',
            'lead_text' => 'إنه في يوم: {day_name} الموافق: {contract_date}، بمدينة: {gym_location} - {country_name}، تم الاتفاق بالتراضي والايجاب والقبول بين كلٍّ من:',
            'first_party_title' => '* الطرف الأول (صاحب العمل / المركز):',
            'first_party_rep_role' => 'مدير المركز',
            'second_party_title' => '* الطرف الثاني:',
            'second_party_role' => 'متدرب / مشترك',
            'show_identity_issued_by' => true,
            'preamble_title' => 'تمهيد العقد:',
            'preamble_text' => 'حيث إن الطرف الأول يمارس نشاطه وفقاً للأنظمة واللوائح النافذة في {country_name}، بحيث تم الاتفاق بين المنشأة/المركز (طرف أول) والمتدرب/ة: {member_name} (طرف ثاني) على التحاق الطرف الثاني بالتدريب وفقاً للشروط والبنود التالية:',
            'page2_header_prefix' => 'تابع: عقد اشتراك المتدرب',
            'show_financial_summary' => false,
            'clauses' => [
                [
                    'id' => 'clause-1',
                    'title' => '1- البند الأول: نظام التدريب والساعات',
                    'items' => [
                        [
                            'label' => 'نظام الاشتراك:',
                            'text' => 'يُعتبر هذا الاشتراك {duration_text} ويُجدد بنهاية كل {duration_unit}.',
                        ],
                        [
                            'label' => 'ساعات التدريب:',
                            'text' => 'يلتزم المتدرب بالدورة/الجلسات التدريبية بمعدل ساعتين (2) في اليوم وفق الجدول المحدد من قِبل إدارة المركز والمدرب (الفترة المخصصة: {period_label} — سريان الاشتراك من تاريخ: {start_date} إلى: {end_date}).',
                        ],
                    ],
                ],
                [
                    'id' => 'clause-2',
                    'title' => '2- البند الثاني: الرسوم والباقة المختارة',
                    'items' => [
                        [
                            'label' => 'رسوم الاشتراك:',
                            'text' => 'يدفع المتدرب مبلغ الاشتراك المحدد بحسب الباقة المختارة (باقة: {package_name}) قبل بدء التدريب، بمبلغ إجمالي قدره: {final_price} {currency}.',
                        ],
                        [
                            'label' => 'سياسة استرداد الرسوم:',
                            'text' => 'الرسوم مدفوعة مقابل الباقة المحددة ولا تُسترد بعد بدء التدريب إلا في الحالات التي تقرها إدارة المركز.',
                        ],
                    ],
                ],
                [
                    'id' => 'clause-3',
                    'title' => '3- البند الثالث: التزامات المتدرب',
                    'items' => [
                        [
                            'label' => 'الحضور والانتظام:',
                            'text' => 'يلتزم المتدرب بالحضور في المواعيد المحددة لساعتَي التدريب، ولا يُعوض المركز أي ساعات يتم تفويتها من قِبل المتدرب دون عذر مقبول.',
                        ],
                        [
                            'label' => 'التعليمات العامة:',
                            'text' => 'يلتزم المتدرب بالتعليمات الداخلية للمركز والاطلاع على التحديثات الخاصة بالدورة.',
                        ],
                    ],
                ],
                [
                    'id' => 'clause-4',
                    'title' => '4- البند الرابع: الأحكام العامة',
                    'items' => [
                        [
                            'label' => '',
                            'text' => '- تسري أحكام القوانين النافذة واللوائح الداخلية المنظمة في {country_name} فيما لم يرد به نص في هذا العقد.',
                        ],
                    ],
                ],
            ],
            'first_party_sig_title' => 'الطرف الأول عنهم /',
            'first_party_sig_sub' => '{gym_name} (الإدارة)',
            'first_party_sig_label' => 'التوقيع والختم',
            'second_party_sig_title' => 'الطرف الثاني /',
            'second_party_sig_sub' => 'المتدرب: {member_name}',
            'second_party_sig_label' => 'توقيع المتدرب بالموافقة والإقرار',
            'footer_text' => 'عقد اشتراك متدرب: {member_name}',
            'show_page_numbers' => true,
        ];
    }

    /**
     * Resolve the active contract template merged safely with defaults.
     *
     * @return array<string, mixed>
     */
    public function resolve(): array
    {
        /** @var array<string, mixed> */
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(60), function (): array {
            $raw = Setting::query()->where('key', self::SETTINGS_KEY)->value('value');

            return $this->normalize(is_array($raw) ? $raw : []);
        });
    }

    /**
     * Defensively merge and normalize any incoming or stored template array.
     * Automatically canonicalizes Arabic `«...»` tokens into `{...}` format.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public function normalize(array $raw): array
    {
        $defaults = $this->defaults();

        $str = function (array $source, string $key, string $fallback, int $maxLength = 4000, bool $allowEmpty = false, bool $canonicalize = false): string {
            if (! array_key_exists($key, $source) || ! is_string($source[$key])) {
                return $fallback;
            }
            $value = trim(str_replace(["\r\n", "\r"], "\n", $source[$key]));
            if ($canonicalize) {
                $value = $this->toCanonicalTokens($value);
            }
            if ($value === '' && ! $allowEmpty) {
                return $fallback;
            }

            return mb_substr($value, 0, $maxLength);
        };

        $clauses = $defaults['clauses'];
        if (array_key_exists('clauses', $raw) && is_array($raw['clauses'])) {
            $normalizedClauses = [];
            foreach (array_slice($raw['clauses'], 0, self::MAX_CLAUSES) as $idx => $clause) {
                if (! is_array($clause)) {
                    continue;
                }
                $title = $this->toCanonicalTokens(trim((string) ($clause['title'] ?? '')));
                if ($title === '') {
                    continue;
                }
                $items = [];
                if (isset($clause['items']) && is_array($clause['items'])) {
                    foreach (array_slice($clause['items'], 0, self::MAX_ITEMS_PER_CLAUSE) as $item) {
                        if (! is_array($item)) {
                            continue;
                        }
                        $text = $this->toCanonicalTokens(trim(str_replace(["\r\n", "\r"], "\n", (string) ($item['text'] ?? ''))));
                        if ($text === '') {
                            continue;
                        }
                        $items[] = [
                            'label' => mb_substr($this->toCanonicalTokens(trim((string) ($item['label'] ?? ''))), 0, 120),
                            'text' => mb_substr($text, 0, 3000),
                        ];
                    }
                }
                if ($items === []) {
                    continue;
                }
                $clauseId = trim((string) ($clause['id'] ?? ''));
                $normalizedClauses[] = [
                    'id' => $clauseId !== '' ? mb_substr($clauseId, 0, 60) : 'clause-'.($idx + 1).'-'.Str::lower(Str::random(4)),
                    'title' => mb_substr($title, 0, 255),
                    'items' => $items,
                ];
            }

            if ($normalizedClauses !== []) {
                $clauses = $normalizedClauses;
            }
        }

        $showBismillah = array_key_exists('show_bismillah', $raw) ? (bool) $raw['show_bismillah'] : (bool) $defaults['show_bismillah'];

        return [
            'version' => self::TEMPLATE_VERSION,
            'show_bismillah' => $showBismillah,
            'bismillah_text' => $str($raw, 'bismillah_text', (string) $defaults['bismillah_text'], 160, ! $showBismillah),
            'contract_title' => $str($raw, 'contract_title', (string) $defaults['contract_title'], 200, false, true),
            'intro_bullet' => $str($raw, 'intro_bullet', (string) $defaults['intro_bullet'], 120, true),
            'intro_subtitle' => $str($raw, 'intro_subtitle', (string) $defaults['intro_subtitle'], 255, true),
            'country_name' => $str($raw, 'country_name', (string) $defaults['country_name'], 120),
            'lead_text' => $str($raw, 'lead_text', (string) $defaults['lead_text'], 2000, false, true),
            'first_party_title' => $str($raw, 'first_party_title', (string) $defaults['first_party_title'], 200),
            'first_party_rep_role' => $str($raw, 'first_party_rep_role', (string) $defaults['first_party_rep_role'], 120),
            'second_party_title' => $str($raw, 'second_party_title', (string) $defaults['second_party_title'], 200),
            'second_party_role' => $str($raw, 'second_party_role', (string) $defaults['second_party_role'], 120),
            'show_identity_issued_by' => array_key_exists('show_identity_issued_by', $raw) ? (bool) $raw['show_identity_issued_by'] : (bool) $defaults['show_identity_issued_by'],
            'preamble_title' => $str($raw, 'preamble_title', (string) $defaults['preamble_title'], 160, true),
            'preamble_text' => $str($raw, 'preamble_text', (string) $defaults['preamble_text'], 3000, true, true),
            'page2_header_prefix' => $str($raw, 'page2_header_prefix', (string) $defaults['page2_header_prefix'], 200, false, true),
            'show_financial_summary' => array_key_exists('show_financial_summary', $raw) ? (bool) $raw['show_financial_summary'] : (bool) $defaults['show_financial_summary'],
            'clauses' => $clauses,
            'first_party_sig_title' => $str($raw, 'first_party_sig_title', (string) $defaults['first_party_sig_title'], 160),
            'first_party_sig_sub' => $str($raw, 'first_party_sig_sub', (string) $defaults['first_party_sig_sub'], 200, true, true),
            'first_party_sig_label' => $str($raw, 'first_party_sig_label', (string) $defaults['first_party_sig_label'], 160),
            'second_party_sig_title' => $str($raw, 'second_party_sig_title', (string) $defaults['second_party_sig_title'], 160),
            'second_party_sig_sub' => $str($raw, 'second_party_sig_sub', (string) $defaults['second_party_sig_sub'], 200, true, true),
            'second_party_sig_label' => $str($raw, 'second_party_sig_label', (string) $defaults['second_party_sig_label'], 160),
            'footer_text' => $str($raw, 'footer_text', (string) $defaults['footer_text'], 255, true, true),
            'show_page_numbers' => array_key_exists('show_page_numbers', $raw) ? (bool) $raw['show_page_numbers'] : (bool) $defaults['show_page_numbers'],
        ];
    }

    /**
     * Save a customized contract template atomically with audit trail.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function save(array $input, User $actor): array
    {
        abort_unless($actor->role === 'owner', 403);

        $clauses = $input['clauses'] ?? null;
        if (! is_array($clauses) || count($clauses) === 0) {
            throw ValidationException::withMessages([
                'clauses' => 'يجب إضافة بند واحد على الأقل داخل العقد.',
            ]);
        }

        if (count($clauses) > self::MAX_CLAUSES) {
            throw ValidationException::withMessages([
                'clauses' => 'الحد الأقصى لعدد البنود هو '.self::MAX_CLAUSES.' بنداً.',
            ]);
        }

        $cleanClauses = [];
        foreach (array_values($clauses) as $cIdx => $clause) {
            if (! is_array($clause)) {
                continue;
            }
            $title = $this->toCanonicalTokens(trim((string) ($clause['title'] ?? '')));
            if ($title === '') {
                throw ValidationException::withMessages([
                    "clauses.{$cIdx}.title" => 'عنوان البند رقم '.($cIdx + 1).' مطلوب.',
                ]);
            }
            $items = $clause['items'] ?? [];
            if (! is_array($items) || count($items) === 0) {
                throw ValidationException::withMessages([
                    "clauses.{$cIdx}.items" => 'يجب إضافة فقرة واحدة على الأقل داخل البند رقم '.($cIdx + 1).'.',
                ]);
            }
            if (count($items) > self::MAX_ITEMS_PER_CLAUSE) {
                throw ValidationException::withMessages([
                    "clauses.{$cIdx}.items" => 'الحد الأقصى للفقرات داخل البند هو '.self::MAX_ITEMS_PER_CLAUSE.' فقرات.',
                ]);
            }

            $cleanItems = [];
            foreach (array_values($items) as $iIdx => $item) {
                if (! is_array($item)) {
                    continue;
                }
                $text = $this->toCanonicalTokens(trim(str_replace(["\r\n", "\r"], "\n", (string) ($item['text'] ?? ''))));
                if ($text === '') {
                    throw ValidationException::withMessages([
                        "clauses.{$cIdx}.items.{$iIdx}.text" => 'نص الفقرة رقم '.($iIdx + 1).' في البند رقم '.($cIdx + 1).' مطلوب.',
                    ]);
                }
                $cleanItems[] = [
                    'label' => mb_substr($this->toCanonicalTokens(trim((string) ($item['label'] ?? ''))), 0, 120),
                    'text' => mb_substr($text, 0, 3000),
                ];
            }

            if ($cleanItems === []) {
                throw ValidationException::withMessages([
                    "clauses.{$cIdx}.items" => 'يجب إدخال نص لفقرة واحدة على الأقل داخل البند رقم '.($cIdx + 1).'.',
                ]);
            }

            $existingId = trim((string) ($clause['id'] ?? ''));
            $cleanClauses[] = [
                'id' => $existingId !== '' ? mb_substr($existingId, 0, 60) : 'clause-'.($cIdx + 1).'-'.Str::lower(Str::random(4)),
                'title' => mb_substr($title, 0, 255),
                'items' => $cleanItems,
            ];
        }

        $payload = $this->normalize([
            ...$input,
            'clauses' => $cleanClauses,
        ]);

        DB::transaction(function () use ($payload, $actor): void {
            $existing = Setting::query()->where('key', self::SETTINGS_KEY)->lockForUpdate()->first();
            $rawOld = $existing?->getAttribute('value');
            $oldValue = is_array($rawOld) ? $rawOld : null;

            $setting = Setting::updateOrCreate(
                ['key' => self::SETTINGS_KEY],
                ['group' => 'contract', 'value' => $payload, 'updated_by' => $actor->id],
            );

            $this->audit->log($actor, 'administration', 'contract.template.updated', $setting, $oldValue, $payload);
        });

        Cache::forget(self::CACHE_KEY);
        Cache::forget('winner-gym:setting:'.self::SETTINGS_KEY);

        return $payload;
    }

    /**
     * Reset the contract template back to the official default agreement.
     *
     * @return array<string, mixed>
     */
    public function resetToDefaults(User $actor): array
    {
        abort_unless($actor->role === 'owner', 403);

        $defaults = $this->defaults();

        DB::transaction(function () use ($defaults, $actor): void {
            $existing = Setting::query()->where('key', self::SETTINGS_KEY)->lockForUpdate()->first();
            $rawOld = $existing?->getAttribute('value');
            $oldValue = is_array($rawOld) ? $rawOld : null;

            $setting = Setting::updateOrCreate(
                ['key' => self::SETTINGS_KEY],
                ['group' => 'contract', 'value' => $defaults, 'updated_by' => $actor->id],
            );

            $this->audit->log($actor, 'administration', 'contract.template.reset', $setting, $oldValue, $defaults);
        });

        Cache::forget(self::CACHE_KEY);
        Cache::forget('winner-gym:setting:'.self::SETTINGS_KEY);

        return $defaults;
    }

    /**
     * Safely render template text by escaping ALL user text first, then substituting
     * whitelisted `{placeholder}` tokens with escaped values.
     *
     * @param  array<string, string>  $vars
     */
    public function renderText(string $template, array $vars, string $style = 'strong'): string
    {
        $allowedKeys = $this->placeholders();
        $escaped = e($this->toCanonicalTokens($template));

        $rendered = (string) preg_replace_callback('/\{([a-z0-9_]+)\}/', static function (array $matches) use ($vars, $allowedKeys, $style): string {
            $key = $matches[1];
            if (! array_key_exists($key, $allowedKeys) || ! array_key_exists($key, $vars)) {
                return $matches[0];
            }

            $value = e((string) $vars[$key]);

            return match ($style) {
                'value' => '<span class="data-value">'.$value.'</span>',
                'plain' => $value,
                default => '<strong>'.$value.'</strong>',
            };
        }, $escaped);

        return nl2br($rendered, false);
    }

    /**
     * Build whitelisted placeholder values from a real Subscription model.
     *
     * @param  array<string, string>  $gymMeta
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>
     */
    public function buildContextFromSubscription(Subscription $subscription, array $gymMeta, array $template): array
    {
        $subscription->loadMissing(['member', 'package', 'payments']);

        $tz = (string) config('app.timezone', 'Asia/Aden');
        $date = CarbonImmutable::parse($subscription->start_date ?? now($tz), $tz);
        $date->locale('ar');
        $endDate = CarbonImmutable::parse($subscription->end_date ?? now($tz), $tz);

        $durationUnit = (string) ($subscription->duration_unit_snapshot ?: 'month');
        $durationValue = (int) ($subscription->duration_value_snapshot ?: 1);

        $durationUnitText = match ($durationUnit) {
            'day' => 'يوم',
            'week' => 'أسبوع',
            'month' => 'شهر',
            'year' => 'سنة',
            default => 'شهر',
        };

        $durationText = match ($durationUnit) {
            'day' => $durationValue === 1 ? 'يوميًا' : "لمدة {$durationValue} أيام",
            'week' => $durationValue === 1 ? 'أسبوعيًا' : "لمدة {$durationValue} أسابيع",
            'month' => $durationValue === 1 ? 'شهريًا' : "لمدة {$durationValue} أشهر",
            'year' => $durationValue === 1 ? 'سنويًا' : "لمدة {$durationValue} سنوات",
            default => 'شهريًا',
        };

        $periodLabel = $subscription->period === 'women' ? 'فترة النساء' : 'فترة الرجال';
        $paymentPlanLabel = $subscription->payment_plan === 'installments' ? 'تقسيط' : 'دفع كامل';

        $finalPrice = round((float) $subscription->final_price, 2);
        $paidAmount = round((float) $subscription->payments
            ->where('status', 'completed')
            ->where('currency', $subscription->currency)
            ->sum('amount'), 2);
        $remainingAmount = max(0.0, round($finalPrice - $paidAmount, 2));

        $member = $subscription->member;
        $contractDateFormatted = $date->format('d').' / '.$date->format('m').' / '.$date->format('Y').' م';

        $vars = [
            'member_name' => (string) $member->full_name,
            'membership_code' => (string) $member->membership_code,
            'member_phone' => (string) $member->phone,
            'member_identity' => trim((string) ($member->identity_number ?? '')) ?: '........................................',
            'member_address' => trim((string) ($member->address ?? '')) ?: '........................................................................',
            'package_name' => (string) ($subscription->package_name_snapshot ?: '—'),
            'final_price' => NumberFormatter::money($finalPrice),
            'currency' => (string) $subscription->currency,
            'paid_amount' => NumberFormatter::money($paidAmount),
            'remaining_amount' => NumberFormatter::money($remainingAmount),
            'payment_plan' => $paymentPlanLabel,
            'start_date' => $date->format('Y/m/d'),
            'end_date' => $endDate->format('Y/m/d'),
            'duration_text' => $durationText,
            'duration_unit' => $durationUnitText,
            'period_label' => $periodLabel,
            'gym_name' => (string) ($gymMeta['gym_name'] ?? 'MONAZ GYM'),
            'gym_location' => (string) ($gymMeta['gym_location'] ?? 'المكلا، اليمن'),
            'gym_phone' => (string) ($gymMeta['gym_phone'] ?? '—'),
            'manager_name' => (string) ($gymMeta['manager_name'] ?? 'إدارة النادي'),
            'commercial_register' => (string) ($gymMeta['commercial_register'] ?? '—'),
            'day_name' => (string) $date->translatedFormat('l'),
            'contract_date' => $contractDateFormatted,
            'country_name' => (string) ($template['country_name'] ?? 'الجمهورية اليمنية'),
        ];

        return [
            'dayName' => $vars['day_name'],
            'dayNumber' => $date->format('d'),
            'monthNumber' => $date->format('m'),
            'yearNumber' => $date->format('Y'),
            'durationText' => $durationText,
            'durationUnitText' => $durationUnitText,
            'periodLabel' => $periodLabel,
            'paymentPlanLabel' => $paymentPlanLabel,
            'finalPrice' => $finalPrice,
            'paidAmount' => $paidAmount,
            'remainingAmount' => $remainingAmount,
            'currency' => (string) $subscription->currency,
            'vars' => $vars,
        ];
    }

    /**
     * Build realistic sample contract data for live previews without touching the database.
     *
     * @param  array<string, string>  $gymMeta
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>
     */
    public function samplePreviewContext(array $gymMeta, array $template): array
    {
        $tz = (string) config('app.timezone', 'Asia/Aden');
        $date = CarbonImmutable::now($tz);
        $date->locale('ar');
        $endDate = $date->addMonth();

        $vars = [
            'member_name' => 'أحمد سالم باوزير',
            'membership_code' => 'WG-DEMO01',
            'member_phone' => '777123456',
            'member_identity' => '01010012345',
            'member_address' => 'المكلا - فوة',
            'package_name' => 'باقة اللياقة الشهرية',
            'final_price' => NumberFormatter::money(30000),
            'currency' => 'YER',
            'paid_amount' => NumberFormatter::money(20000),
            'remaining_amount' => NumberFormatter::money(10000),
            'payment_plan' => 'تقسيط',
            'start_date' => $date->format('Y/m/d'),
            'end_date' => $endDate->format('Y/m/d'),
            'duration_text' => 'شهريًا',
            'duration_unit' => 'شهر',
            'period_label' => 'فترة الرجال',
            'gym_name' => (string) ($gymMeta['gym_name'] ?? 'MONAZ GYM'),
            'gym_location' => (string) ($gymMeta['gym_location'] ?? 'المكلا، اليمن'),
            'gym_phone' => (string) ($gymMeta['gym_phone'] ?? '—'),
            'manager_name' => (string) ($gymMeta['manager_name'] ?? 'إدارة النادي'),
            'commercial_register' => (string) ($gymMeta['commercial_register'] ?? '—'),
            'day_name' => (string) $date->translatedFormat('l'),
            'contract_date' => $date->format('d').' / '.$date->format('m').' / '.$date->format('Y').' م',
            'country_name' => (string) ($template['country_name'] ?? 'الجمهورية اليمنية'),
        ];

        return [
            'dayName' => $vars['day_name'],
            'dayNumber' => $date->format('d'),
            'monthNumber' => $date->format('m'),
            'yearNumber' => $date->format('Y'),
            'durationText' => $vars['duration_text'],
            'durationUnitText' => $vars['duration_unit'],
            'periodLabel' => $vars['period_label'],
            'paymentPlanLabel' => $vars['payment_plan'],
            'finalPrice' => 30000.0,
            'paidAmount' => 20000.0,
            'remainingAmount' => 10000.0,
            'currency' => 'YER',
            'vars' => $vars,
        ];
    }

    /**
     * Pre-render all dynamic HTML segments safely (XSS-proof).
     *
     * @param  array<string, mixed>  $template
     * @param  array<string, string>  $vars
     * @return array<string, mixed>
     */
    public function renderSections(array $template, array $vars): array
    {
        $clauses = [];
        foreach (($template['clauses'] ?? []) as $clause) {
            if (! is_array($clause)) {
                continue;
            }
            $renderedItems = [];
            foreach (($clause['items'] ?? []) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $renderedItems[] = [
                    'label' => trim((string) ($item['label'] ?? '')),
                    'html' => $this->renderText((string) ($item['text'] ?? ''), $vars, 'strong'),
                ];
            }
            if ($renderedItems !== []) {
                $title = (string) ($clause['title'] ?? '');
                $clauses[] = [
                    'id' => (string) ($clause['id'] ?? ''),
                    'title' => $title,
                    'title_html' => $this->renderText($title, $vars, 'plain'),
                    'items' => $renderedItems,
                ];
            }
        }

        return [
            'contract_title_html' => $this->renderText((string) ($template['contract_title'] ?? ''), $vars, 'plain'),
            'page2_header_prefix_html' => $this->renderText((string) ($template['page2_header_prefix'] ?? ''), $vars, 'plain'),
            'lead_html' => $this->renderText((string) ($template['lead_text'] ?? ''), $vars, 'value'),
            'preamble_html' => $this->renderText((string) ($template['preamble_text'] ?? ''), $vars, 'value'),
            'clauses' => $clauses,
            'first_party_sig_sub_html' => $this->renderText((string) ($template['first_party_sig_sub'] ?? ''), $vars, 'plain'),
            'second_party_sig_sub_html' => $this->renderText((string) ($template['second_party_sig_sub'] ?? ''), $vars, 'plain'),
            'footer_text_html' => $this->renderText((string) ($template['footer_text'] ?? ''), $vars, 'plain'),
            'is_extended_flow' => $this->isExtendedFlow($template),
        ];
    }

    /**
     * Determine whether section 2 exceeds the standard single A4 sheet density.
     *
     * @param  array<string, mixed>  $template
     */
    public function isExtendedFlow(array $template): bool
    {
        $clauses = is_array($template['clauses'] ?? null) ? $template['clauses'] : [];
        $clauseCount = 0;
        $itemCount = 0;
        $totalChars = 0;

        foreach ($clauses as $clause) {
            if (! is_array($clause)) {
                continue;
            }
            $clauseCount++;
            $totalChars += mb_strlen((string) ($clause['title'] ?? ''));

            $items = is_array($clause['items'] ?? null) ? $clause['items'] : [];
            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $itemCount++;
                $totalChars += mb_strlen((string) ($item['label'] ?? ''));
                $totalChars += mb_strlen((string) ($item['text'] ?? ''));
            }
        }

        $showFinancialSummary = (bool) ($template['show_financial_summary'] ?? false);

        if ($clauseCount > 5 || $itemCount > 10 || $totalChars > 1750) {
            return true;
        }

        return $showFinancialSummary && ($clauseCount > 4 || $itemCount > 8 || $totalChars > 1400);
    }
}
