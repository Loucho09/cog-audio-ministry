{{-- "Days I can't serve": the form and the member's marked days side by side on PC, under each other on smaller screens. --}}
@can('create', \App\Models\MemberUnavailability::class)
    <section data-reveal id="availability" aria-labelledby="availability-heading" class="ov-card">
        <div class="ov-card-head">
            <h2 id="availability-heading" class="ov-title">{{ __('terms.things.cant_serve') }}</h2>
        </div>
        <p class="ov-note ov-card-sub">{{ __("Let your admin know when you can't serve. AM = before :time, PM = :time and later.", ['time' => \Illuminate\Support\Carbon::createFromFormat('H:i', config('ministry.duty_pm_starts_at'))->format('g:i A')]) }}</p>

        @if (session('availability_error'))
            <x-account-flash error>{{ session('availability_error') }}</x-account-flash>
        @endif

        <div class="mh-split">
            <form method="POST" action="{{ route('availability.store') }}" data-submit-guard class="mh-form">
                @csrf
                <div>
                    <label for="availability-date" class="mh-label">{{ __('Date') }}</label>
                    <input id="availability-date" name="date" type="date" required min="{{ now()->format('Y-m-d') }}" value="{{ old('date') }}" @error('date') aria-invalid="true" aria-describedby="availability-date-error" @enderror class="mh-field">
                    <x-input-error id="availability-date-error" role="alert" :messages="$errors->get('date')" class="mh-error" />
                </div>
                <div>
                    <label for="availability-part" class="mh-label">{{ __('Part of the day') }}</label>
                    <select id="availability-part" name="part" required @error('part') aria-invalid="true" aria-describedby="availability-part-error" @enderror class="mh-field">
                        @foreach (\App\Enums\AvailabilityPart::cases() as $part)
                            <option value="{{ $part->value }}" @selected(old('part', 'whole_day') === $part->value)>{{ __($part->label()) }}</option>
                        @endforeach
                    </select>
                    <x-input-error id="availability-part-error" role="alert" :messages="$errors->get('part')" class="mh-error" />
                </div>
                <div class="mh-form-wide">
                    <label for="availability-note" class="mh-label">{{ __('Note (optional)') }}</label>
                    <input id="availability-note" name="note" type="text" maxlength="100" value="{{ old('note') }}" @error('note') aria-invalid="true" aria-describedby="availability-note-error" @enderror class="mh-field">
                    <x-input-error id="availability-note-error" role="alert" :messages="$errors->get('note')" class="mh-error" />
                </div>
                <div class="mh-form-wide mh-actions">
                    <button type="submit" class="group ov-btn ov-btn-main"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.things.add_cant_serve') }}</x-loading-label></button>
                </div>
            </form>

            @if ($availability->isEmpty())
                <p class="ov-empty">{{ __('You have not marked any dates. You are open to be assigned.') }}</p>
            @else
                <ul class="ov-rows ov-rows-lined mh-rows">
                    @foreach ($availability as $entry)
                        <li class="ov-row">
                            @include('partials.admin-home.ring', ['name' => 'heroicon-o-calendar'])
                            <div class="ov-row-text">
                                <p class="ov-row-title"><time datetime="{{ $entry->date->toDateString() }}">{{ $entry->date->format('D, M j') }}</time> · {{ __($entry->part->label()) }}</p>
                                @if ($entry->note)
                                    <p class="ov-row-hint">{{ $entry->note }}</p>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('availability.destroy', $entry) }}" data-submit-guard onsubmit="return confirm(@js(__('Remove this date?')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="{{ __('Remove :date', ['date' => $entry->date->format('D, M j')]) }}" class="ov-btn ov-row-btn">{{ __('Remove') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endcan
