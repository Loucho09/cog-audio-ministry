{{-- "Report a problem" for signed-in members and admins (ProblemReportController). The report goes to the site's super-admins. --}}
<x-account-page title="Report a problem" sub="Something not working? Tell us and the site's admins will look into it.">
    <x-slot:actions>
        <a href="{{ route('problem-report.index') }}" class="cog-head-btn" data-my-reports-link>{{ __('terms.tickets.see_mine') }}</a>
    </x-slot:actions>

    @if (session('status') === 'problem-reported')
        <x-account-flash data-problem-reported>Thank you. We got your report and the admins will look into it. You can follow it on <a href="{{ route('problem-report.index') }}" class="ov-link">{{ __('terms.tickets.my_title') }}</a>.</x-account-flash>
    @endif

    <section aria-labelledby="problem-heading" class="ov-card ov-half">
        <h2 id="problem-heading" class="ov-title">What went wrong?</h2>
        <p class="ov-note ac-hint">Tell us what you were doing and what happened. A short note is fine.</p>

        <form method="POST" action="{{ route('problem-report.store') }}" class="ac-form" data-submit-guard>
            @csrf
            <input type="hidden" name="page" value="{{ old('page', $page) }}">
            <div class="ac-field">
                <label for="problem-message" class="mh-label">Your message</label>
                <textarea id="problem-message" name="message" rows="5" maxlength="2000" required
                    class="mh-field"
                    @error('message') aria-invalid="true" aria-describedby="problem-message-error" @enderror>{{ old('message') }}</textarea>
                @error('message')
                    <div id="problem-message-error" role="alert" class="mh-error"><p>{{ $message }}</p></div>
                @enderror
            </div>
            <div class="mh-actions"><x-account-save saving="Sending…">Send report</x-account-save></div>
        </form>
    </section>
</x-account-page>
