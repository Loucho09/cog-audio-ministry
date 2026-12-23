<x-public-layout
    title="Thank You"
    description="Your application to join the Audio Ministry was received. If you are approved, you will receive an email to set up your account."
    :transparent-nav="false"
    :app-shell="true"
>
    <div data-app-pad class="imm imm-page imm-join">
        <x-immersive.page-head
            :kicker="config('ministry.name')"
            title="Thank you for applying"
            lead="We received your application. The leaders of the branch you chose will review it."
        />

        <div class="imm-panel imm-join-note">
            <p>
                <strong>If you are approved, you will receive an email</strong>
                with a link to set your password and log in to your member account. Please check your inbox, and your spam folder too.
            </p>
            <p>God bless you for your heart to serve.</p>
            <div data-app-hide>
                <a class="imm-btn imm-solid" href="{{ route('home') }}">Back to home</a>
            </div>
            <div data-app-only>
                <a class="imm-btn imm-solid" href="{{ route('login') }}">{{ __('join.app.back') }}</a>
            </div>
        </div>
    </div>
</x-public-layout>
