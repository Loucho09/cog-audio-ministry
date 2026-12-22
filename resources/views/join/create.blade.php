<x-public-layout
    title="Join the Team"
    description="Want to serve in the sound, stage, or livestream team? Tell us about yourself and choose a branch. We would love to hear from you."
    :transparent-nav="false"
    :og-title="$share['title']"
    :og-description="$share['description']"
    :og-url="$share['url']"
    :og-image="$share['image']"
    :og-image-alt="$share['image_alt']"
    :app-shell="true"
>
    <div data-app-pad class="imm-page imm-join">
        <x-immersive.page-head
            :kicker="config('ministry.name')"
            title="Join the Audio Ministry"
            lead="Thank you for your heart to serve. Fill in the form below and the leaders of the branch you choose will review your application. If you are approved, you will receive an email to set up your account."
        />

        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-console border border-live/40 bg-live-tint/50 p-4 text-sm font-medium text-live dark:bg-live-tint/30">
                Please check the form. Some answers need your attention.
            </div>
        @endif

        {{-- Same 3-step form as the homepage Join section (components/join/*), always inline here. --}}
        <x-join.scope :sheet="false" class="mt-8">
            <x-join.form :sheet="false" />
        </x-join.scope>
    </div>
</x-public-layout>
