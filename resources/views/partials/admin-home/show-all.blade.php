{{-- "Show all N" / "Show fewer" under a list. The card around it has x-data="{ all: false }". $count. --}}
<button type="button" x-on:click="all = !all" x-bind:aria-expanded="all.toString()" aria-expanded="false" class="ov-link ov-more">
    <span x-show="!all">{{ __('terms.admin_home.show_all', ['count' => $count]) }}</span>
    <span x-show="all" x-cloak>{{ __('terms.admin_home.show_fewer') }}</span>
</button>
