<?php

namespace Tests\Feature\WinnerGym;

use App\Livewire\Admin\ContractTemplateIndex;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\User;
use App\Services\ContractTemplateService;
use App\Services\MembershipService;
use App\Services\SubscriptionService;
use Database\Seeders\WinnerGymDefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContractTemplateManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_owner_can_access_contract_template_editor_and_preview(): void
    {
        $this->seed(WinnerGymDefaultsSeeder::class);

        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $reception = User::factory()->create(['role' => 'reception', 'is_active' => true]);

        $this->actingAs($reception)->get(route('admin.contract-template'))->assertForbidden();
        $this->actingAs($reception)->get(route('admin.contract-template.preview'))->assertForbidden();

        Livewire::actingAs($reception)
            ->test(ContractTemplateIndex::class)
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('admin.contract-template'))
            ->assertOk()
            ->assertSee('تخصيص عقد اشتراك العضو');

        $this->actingAs($owner)
            ->get(route('admin.contract-template.preview'))
            ->assertOk()
            ->assertSee('معاينة تجريبية');
    }

    public function test_owner_can_customize_clauses_placeholders_financial_summary_and_reset_with_audit(): void
    {
        $this->seed(WinnerGymDefaultsSeeder::class);

        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $member = app(MembershipService::class)->create([
            'full_name' => 'خالد عبدالله الحضرمي',
            'phone' => '777112233',
            'gender' => 'male',
            'age' => 27,
            'assigned_period' => 'men',
            'registration_date' => now('Asia/Aden')->toDateString(),
        ], $owner);

        $package = Package::create([
            'name' => 'باقة شهرين مميزة',
            'duration_value' => 2,
            'duration_unit' => 'month',
            'price_yer' => 40000,
            'is_active' => true,
            'created_by' => $owner->id,
        ]);

        $subscription = app(SubscriptionService::class)->create([
            'member_id' => $member->id,
            'package_id' => $package->id,
            'period' => 'men',
            'start_date' => now('Asia/Aden')->toDateString(),
            'currency' => 'YER',
            'discount_amount' => 0,
            'payment_plan' => 'installments',
            'installment_count' => 2,
            'first_payment_amount' => 25000,
            'installment_due_dates' => [now('Asia/Aden')->addDays(15)->toDateString()],
            'payment_method' => 'cash',
        ], $owner);

        $component = Livewire::actingAs($owner)
            ->test(ContractTemplateIndex::class)
            ->set('contract_title', 'عقد عضوية رسمي مخصص')
            ->set('country_name', 'المملكة العربية السعودية')
            ->set('show_financial_summary', true)
            ->call('addClause');

        $clauses = $component->get('clauses');
        $lastIdx = count($clauses) - 1;

        $component
            ->set("clauses.{$lastIdx}.title", '5- بند التجميد الخاص')
            ->set("clauses.{$lastIdx}.items.0.label", 'سياسة التجميد:')
            ->set("clauses.{$lastIdx}.items.0.text", 'يحق للمشترك {member_name} تجميد باقة {package_name} بمبلغ {final_price} {currency} مع <script>alert(1)</script>')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'contract.template.updated')
                ->where('user_id', $owner->id)
                ->exists(),
        );

        $contractResponse = $this->actingAs($owner)
            ->get(route('subscriptions.contract', $subscription))
            ->assertOk()
            ->assertSee('عقد عضوية رسمي مخصص')
            ->assertSee('المملكة العربية السعودية')
            ->assertSee('5- بند التجميد الخاص')
            ->assertSee('سياسة التجميد:')
            ->assertSee('خالد عبدالله الحضرمي')
            ->assertSee('باقة شهرين مميزة')
            ->assertSee('25,000 YER')
            ->assertSee('15,000 YER')
            ->assertSee('تعديل نص العقد')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

        $this->assertStringContainsString('financial-summary-box', (string) $contractResponse->getContent());

        Livewire::actingAs($owner)
            ->test(ContractTemplateIndex::class)
            ->call('resetDefaults')
            ->assertHasNoErrors();

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'contract.template.reset')
                ->where('user_id', $owner->id)
                ->exists(),
        );

        $this->assertSame('(عـقــد اشـتــراك مـتــدرب)', app(ContractTemplateService::class)->resolve()['contract_title']);
    }

    public function test_bismillah_text_is_only_required_when_show_bismillah_is_enabled(): void
    {
        $this->seed(WinnerGymDefaultsSeeder::class);

        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);

        Livewire::actingAs($owner)
            ->test(ContractTemplateIndex::class)
            ->set('show_bismillah', true)
            ->set('bismillah_text', '')
            ->call('save')
            ->assertHasErrors(['bismillah_text' => 'required']);

        Livewire::actingAs($owner)
            ->test(ContractTemplateIndex::class)
            ->set('show_bismillah', false)
            ->set('bismillah_text', '')
            ->call('save')
            ->assertHasNoErrors();

        $resolved = app(ContractTemplateService::class)->resolve();
        $this->assertFalse($resolved['show_bismillah']);
        $this->assertSame('', $resolved['bismillah_text']);
    }

    public function test_extended_flow_switches_page_numbering_and_titles_render_safe_placeholders(): void
    {
        $this->seed(WinnerGymDefaultsSeeder::class);

        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);

        // Default 4-clause template uses standard 2-page numbering
        $this->actingAs($owner)
            ->get(route('admin.contract-template.preview'))
            ->assertOk()
            ->assertSee('(صفحة 1 من 2)')
            ->assertSee('(صفحة 2 من 2)');

        $service = app(ContractTemplateService::class);
        $template = $service->defaults();
        $template['contract_title'] = 'عقد {gym_name} <script>alert(2)</script>';
        $template['page2_header_prefix'] = 'ملحق {gym_name} للمشترك';
        $template['clauses'][0]['title'] = '1- بند خاص بـ {member_name} <script>x()</script>';
        $template['clauses'][] = ['id' => 'c5', 'title' => '5- بند إضافي خامس', 'items' => [['label' => '', 'text' => 'نص البند الخامس.']]];
        $template['clauses'][] = ['id' => 'c6', 'title' => '6- بند إضافي سادس', 'items' => [['label' => '', 'text' => 'نص البند السادس.']]];
        $template['clauses'][] = ['id' => 'c7', 'title' => '7- بند إضافي سابع', 'items' => [['label' => '', 'text' => 'نص البند السابع.']]];
        $service->save($template, $owner);

        $this->actingAs($owner)
            ->get(route('admin.contract-template.preview'))
            ->assertOk()
            ->assertSee('أحمد سالم باوزير')
            ->assertSee('1- بند خاص بـ أحمد سالم باوزير')
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertSee('&lt;script&gt;alert(2)&lt;/script&gt;', false)
            ->assertDontSee('<script>x()</script>', false)
            ->assertSee('&lt;script&gt;x()&lt;/script&gt;', false)
            ->assertSee('(صفحة 1)')
            ->assertSee('(نهاية العقد)')
            ->assertDontSee('(صفحة 2 من 2)');
    }
}
