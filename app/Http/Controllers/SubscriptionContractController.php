<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Services\ContractTemplateService;
use App\Services\PermissionService;
use App\Services\SettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SubscriptionContractController extends Controller
{
    public function show(
        Request $request,
        Subscription $subscription,
        SettingsService $settings,
        PermissionService $permissions,
        ContractTemplateService $contracts,
    ): View {
        $user = $request->user();
        abort_unless(
            $user && (
                $permissions->allows($user, 'subscriptions.view')
                || $permissions->allows($user, 'subscriptions.manage')
                || $permissions->allows($user, 'subscriptions.create')
                || $permissions->allows($user, 'members.view')
            ),
            403
        );

        $subscription->loadMissing(['member', 'package', 'creator', 'payments']);

        $meta = $this->resolveGymMeta($settings);
        $template = $contracts->resolve();
        $context = $contracts->buildContextFromSubscription($subscription, $meta['gymMeta'], $template);
        /** @var array<string, string> $vars */
        $vars = $context['vars'];
        $rendered = $contracts->renderSections($template, $vars);

        return view('contracts.subscriber-agreement', [
            'subscription' => $subscription,
            'member' => $subscription->member,
            'dayName' => $context['dayName'],
            'dayNumber' => $context['dayNumber'],
            'monthNumber' => $context['monthNumber'],
            'yearNumber' => $context['yearNumber'],
            'gymName' => $meta['gymMeta']['gym_name'],
            'gymTagline' => $meta['gymTagline'],
            'gymLocation' => $meta['gymMeta']['gym_location'],
            'gymPhone' => $meta['gymMeta']['gym_phone'],
            'managerName' => $meta['gymMeta']['manager_name'],
            'commercialRegister' => $meta['gymMeta']['commercial_register'],
            'gymLogo' => $meta['gymLogo'],
            'durationText' => $context['durationText'],
            'durationUnitText' => $context['durationUnitText'],
            'periodLabel' => $context['periodLabel'],
            'paymentPlanLabel' => $context['paymentPlanLabel'],
            'finalPrice' => $context['finalPrice'],
            'paidAmount' => $context['paidAmount'],
            'remainingAmount' => $context['remainingAmount'],
            'currency' => $context['currency'],
            'template' => $template,
            'rendered' => $rendered,
            'canEditTemplate' => $user->role === 'owner',
            'isPreview' => false,
            'autoprint' => $request->boolean('autoprint'),
        ]);
    }

    public function preview(
        Request $request,
        SettingsService $settings,
        ContractTemplateService $contracts,
    ): View {
        $user = $request->user();
        abort_unless($user && $user->role === 'owner', 403);

        $meta = $this->resolveGymMeta($settings);
        $template = $contracts->resolve();
        $context = $contracts->samplePreviewContext($meta['gymMeta'], $template);
        /** @var array<string, string> $vars */
        $vars = $context['vars'];
        $rendered = $contracts->renderSections($template, $vars);

        $sampleMember = (object) [
            'full_name' => $vars['member_name'],
            'membership_code' => $vars['membership_code'],
            'identity_number' => $vars['member_identity'],
            'address' => $vars['member_address'],
            'phone' => $vars['member_phone'],
        ];

        $sampleSubscription = (object) [
            'package_name_snapshot' => $vars['package_name'],
            'final_price' => $context['finalPrice'],
            'currency' => $context['currency'],
        ];

        return view('contracts.subscriber-agreement', [
            'subscription' => $sampleSubscription,
            'member' => $sampleMember,
            'dayName' => $context['dayName'],
            'dayNumber' => $context['dayNumber'],
            'monthNumber' => $context['monthNumber'],
            'yearNumber' => $context['yearNumber'],
            'gymName' => $meta['gymMeta']['gym_name'],
            'gymTagline' => $meta['gymTagline'],
            'gymLocation' => $meta['gymMeta']['gym_location'],
            'gymPhone' => $meta['gymMeta']['gym_phone'],
            'managerName' => $meta['gymMeta']['manager_name'],
            'commercialRegister' => $meta['gymMeta']['commercial_register'],
            'gymLogo' => $meta['gymLogo'],
            'durationText' => $context['durationText'],
            'durationUnitText' => $context['durationUnitText'],
            'periodLabel' => $context['periodLabel'],
            'paymentPlanLabel' => $context['paymentPlanLabel'],
            'finalPrice' => $context['finalPrice'],
            'paidAmount' => $context['paidAmount'],
            'remainingAmount' => $context['remainingAmount'],
            'currency' => $context['currency'],
            'template' => $template,
            'rendered' => $rendered,
            'canEditTemplate' => true,
            'isPreview' => true,
            'autoprint' => false,
        ]);
    }

    /** @return array{gymMeta: array<string, string>, gymTagline: string, gymLogo: string} */
    private function resolveGymMeta(SettingsService $settings): array
    {
        $gymName = (string) $settings->get('gym.name', 'WINNER GYM — صالة وينر الرياضية');
        $gymTagline = trim((string) $settings->get('report.tagline', '')) ?: 'صالة وينر الرياضية للياقة وبناء الأجسام';
        $gymLocation = trim((string) $settings->get('gym.location', '')) ?: 'المكلا، اليمن';
        $gymPhone = trim((string) $settings->get('gym.phone', '')) ?: '—';
        $managerName = trim((string) $settings->get('gym.manager_name', '')) ?: 'إدارة النادي';
        $commercialRegister = trim((string) $settings->get('gym.commercial_register', '')) ?: '—';

        $logoSetting = trim((string) $settings->get('report.logo_path', ''));
        if ($logoSetting !== '' && (file_exists(storage_path('app/public/'.$logoSetting)) || file_exists(public_path('storage/'.$logoSetting)))) {
            $gymLogo = asset('storage/'.$logoSetting);
        } else {
            $gymLogo = asset('winner-gym/logo-light.png');
        }

        return [
            'gymMeta' => [
                'gym_name' => $gymName,
                'gym_location' => $gymLocation,
                'gym_phone' => $gymPhone,
                'manager_name' => $managerName,
                'commercial_register' => $commercialRegister,
            ],
            'gymTagline' => $gymTagline,
            'gymLogo' => $gymLogo,
        ];
    }
}
