<div class="ov-card-head">
    <h2 id="delete-heading" class="ov-title">{{ __('Delete my account') }}</h2>
</div>
<p class="ov-note ov-card-sub">{{ __('This deletes your account for good. It cannot be undone.') }}</p>

<div class="mh-actions ac-bottom">
    <button type="button" class="ov-btn ac-btn-danger" x-data x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">{{ __('Delete my account') }}</button>
</div>

<x-modal name="confirm-user-deletion" max-width="lg" :show="$errors->userDeletion->isNotEmpty()" focusable aria-labelledby="delete-confirm-heading">
    <form method="post" action="{{ route('profile.destroy') }}" class="ac-form ac-dialog" data-submit-guard>
        @csrf
        @method('delete')

        <div>
            <h2 id="delete-confirm-heading" class="ov-title">{{ __('Delete your account?') }}</h2>
            <p class="ov-note ac-hint">{{ __('This cannot be undone. Type your password to confirm.') }}</p>
        </div>

        <x-account-field id="password" name="password" type="password" :label="__('Password')" :messages="$errors->userDeletion->get('password')" autocomplete="current-password" />

        <div class="mh-actions">
            <button type="button" class="ov-btn" x-on:click="$dispatch('close')">{{ __('Cancel') }}</button>
            <x-account-save :main="false" :saving="__('Deleting…')" class="ac-btn-danger">{{ __('Delete my account') }}</x-account-save>
        </div>
    </form>
</x-modal>
