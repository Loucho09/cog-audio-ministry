{{-- Member stories: short quotes from members (App\Models\MemberStory, managed by super-admin). Hidden when none are published. --}}
@props(['n' => '09', 'stories' => collect()])

@php($stories = collect($stories))

@if ($stories->isNotEmpty())
    <x-immersive.chapter id="stories" name="Stories" shape="9" labelledby="stories-title">
        <span class="imm-k imm-mono">{{ $n }} &middot; In their words</span>
        <h2 id="stories-title">Why we <span class="imm-blue">serve</span>.</h2>
        <ul class="imm-stories" data-member-stories>
            @foreach ($stories as $story)
                <li>
                    <blockquote>
                        <p class="imm-verse">&ldquo;{{ $story->quote }}&rdquo;</p>
                        <footer class="imm-ref imm-mono">
                            {{ $story->name }}@if ($story->role_label) &middot; {{ $story->role_label }}@endif
                        </footer>
                    </blockquote>
                </li>
            @endforeach
        </ul>
    </x-immersive.chapter>
@endif
