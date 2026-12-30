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
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public function normalize(array $raw): array
    {
        $defaults = $this->defaults();

        $str = static function (array $source, string $key, string $fallback, int $maxLength = 4000, bool $allowEmpty = false): string {
            if (! array_key_exists($key, $source) || ! is_string($source[$key])) {
                return $fallback;
            }
            $value = trim(str_replace(["\r\n", "\r"], "\n", $source[$key]));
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
                $title = trim((string) ($clause['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $items = [];
                if (isset($clause['items']) && is_array($clause['items'])) {
                    foreach (array_slice($clause['items'], 0, self::MAX_ITEMS_PER_CLAUSE) as $item) {
                        if (! is_array($item)) {
                            continue;
                        }
                        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) ($item['text'] ?? '')));
                        if ($text === '') {
                            continue;
                        }
                        $items[] = [
                            'label' => mb_substr(trim((string) ($item['label'] ?? '')), 0, 120),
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
            'contract_title' => $str($raw, 'contract_title', (string) $defaults['contract_title'], 200),
            'intro_bullet' => $str($raw, 'intro_bullet', (string) $defaults['intro_bullet'], 120, true),
            'intro_subtitle' => $str($raw, 'intro_subtitle', (string) $defaults['intro_subtitle'], 255, true),
            'country_name' => $str($raw, 'country_name', (string) $defaults['country_name'], 120),
            'lead_text' => $str($raw, 'lead_text', (string) $defaults['lead_text'], 2000),
            'first_party_title' => $str($raw, 'first_party_title', (string) $defaults['first_party_title'], 200),
            'first_party_rep_role' => $str($raw, 'first_party_rep_role', (string) $defaults['first_party_rep_role'], 120),
            'second_party_title' => $str($raw, 'second_party_title', (string) $defaults['second_party_title'], 200),
            'second_party_role' => $str($raw, 'second_party_role', (string) $defaults['second_party_role'], 120),
            'show_identity_issued_by' => array_key_exists('show_identity_issued_by', $raw) ? (bool) $raw['show_identity_issued_by'] : (bool) $defaults['show_identity_issued_by'],
            'preamble_title' => $str($raw, 'preamble_title', (string) $defaults['preamble_title'], 160, true),
            'preamble_text' => $str($raw, 'preamble_text', (string) $defaults['preamble_text'], 3000, true),
            'page2_header_prefix' => $str($raw, 'page2_header_prefix', (string) $defaults['page2_header_prefix'], 200),
            'show_financial_summary' => array_key_exists('show_financial_summary', $raw) ? (bool) $raw['show_financial_summary'] : (bool) $defaults['show_financial_summary'],
            'clauses' => $clauses,
            'first_party_sig_title' => $str($raw, 'first_party_sig_title', (string) $defaults['first_party_sig_title'], 160),
            'first_party_sig_sub' => $str($raw, 'first_party_sig_sub', (string) $defaults['first_party_sig_sub'], 200, true),
            'first_party_sig_label' => $str($raw, 'first_party_sig_label', (string) $defaults['first_party_sig_label'], 160),
            'second_party_sig_title' => $str($raw, 'second_party_sig_title', (string) $defaults['second_party_sig_title'], 160),
            'second_party_sig_sub' => $str($raw, 'second_party_sig_sub', (string) $defaults['second_party_sig_sub'], 200, true),
            'second_party_sig_label' => $str($raw, 'second_party_sig_label', (string) $defaults['second_party_sig_label'], 160),
            'footer_text' => $str($raw, 'footer_text', (string) $defaults['footer_text'], 255, true),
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
            $title = trim((string) ($clause['title'] ?? ''));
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
                $text = trim(str_replace(["\r\n", "\r"], "\n", (string) ($item['text'] ?? '')));
                if ($text === '') {
                    throw ValidationException::withMessages([
                        "clauses.{$cIdx}.items.{$iIdx}.text" => 'نص الفقرة رقم '.($iIdx + 1).' في البند رقم '.($cIdx + 1).' مطلوب.',
                    ]);
                }
                $cleanItems[] = [
                    'label' => mb_substr(trim((string) ($item['label'] ?? '')), 0, 120),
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
        $escaped = e($template);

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
