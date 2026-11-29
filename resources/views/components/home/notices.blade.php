{{-- CH 03B. Public live announcements (max 3, pinned first). Renders nothing when there are none. Bodies are plain text, escaped. --}}
@props(['announcements' => collect(), 'churches' => collect()])

@if ($announcements->isNotEmpty())
    @php $branchNames = $churches->pluck('name', 'id'); @endphp

    <x-section id="notices" class="border-t border-border">
        <div data-fx="fader-heading">
            <x-section-heading
                id="notices"
                channel="03B"
                eyebrow="Notices"
                title="Latest from the ministry."
                description="News and reminders for our churches."
            />
        </div>

        <ul class="mt-12 grid gap-6 lg:mt-16 lg:grid-cols-3 lg:gap-8">
            @foreach ($announcements as $announcement)
                <li class="flex">
                    <x-card class="flex w-full flex-col">
                        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                            <p class="t-label text-muted">
                                <time datetime="{{ $announcement->publish_at->toIso8601String() }}">{{ $announcement->publish_at->timezone(config('app.timezone'))->format('M j, Y') }}</time>
                            </p>
                            @if ($announcement->is_pinned)
                                <p class="t-label text-primary-dark dark:text-signal">Pinned</p>
                            @endif
                        </div>
                        <h3 class="mt-4 break-words text-xl font-semibold tracking-tight">{{ $announcement->title }}</h3>
                        <p class="mt-3 break-words leading-relaxed text-body">{!! nl2br(e($announcement->body)) !!}</p>
                        <p class="t-label mt-auto pt-6 text-muted">{{ $announcement->branch_id ? ($branchNames[$announcement->branch_id] ?? '') : 'All churches' }}</p>
                    </x-card>
                </li>
            @endforeach
        </ul>
    </x-section>
@endif
