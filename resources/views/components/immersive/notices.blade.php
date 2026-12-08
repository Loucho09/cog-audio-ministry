{{-- Notices: three cards of light (scene shape 6). Public live announcements (max 3, pinned first); nothing when none.
     Bodies are plain text, escaped. --}}
@props(['n' => '05', 'announcements' => collect(), 'churches' => collect()])

@if ($announcements->isNotEmpty())
    @php($branchNames = $churches->pluck('name', 'id'))

    <x-immersive.chapter id="notices" name="Notices" shape="6" align="center" :wide="true" labelledby="notices-title">
        <span class="imm-k imm-mono">{{ $n }} &middot; Notices</span>
        <h2 id="notices-title">Latest from the ministry.</h2>
        <ul class="imm-notes">
            @foreach ($announcements as $announcement)
                <li>
                    <article class="imm-note">
                        <span class="imm-mono">
                            <time datetime="{{ $announcement->publish_at->toIso8601String() }}">{{ $announcement->publish_at->format('M j, Y') }}</time>
                            @if ($announcement->is_pinned)
                                <span class="imm-pin">Pinned</span>
                            @endif
                        </span>
                        <h3>{{ $announcement->title }}</h3>
                        <p>{!! nl2br(e($announcement->body)) !!}</p>
                        <p class="imm-br imm-mono">{{ $announcement->branch_id ? ($branchNames[$announcement->branch_id] ?? $announcement->branch?->name ?? '') : 'All churches' }}</p>
                    </article>
                </li>
            @endforeach
        </ul>
    </x-immersive.chapter>
@endif
