{{-- "Secure your account" progress: 1 Password, 2 Recovery email, 3 Done. $current is 1-based. --}}
<div class="mb-6">
    <p class="t-label mb-3 text-body">{{ __('security.setup.step_of', ['n' => min($current, 3)]) }}</p>
    <x-step-tracker
        :steps="[__('security.setup.steps.password'), __('security.setup.steps.recovery'), __('security.setup.steps.done')]"
        :current="$current"
        :label="__('security.setup.title')"
    />
</div>
