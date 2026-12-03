{{-- Sidebar bottom (SIDEBAR_FOOTER render hook), as in desktop-1440.png: "View homepage as visitor" opens the public site exactly as a
     visitor sees it (App\Support\SitePreview, 30 minutes). Styled by .cog-admin-visit in resources/css/filament/admin-skin.css. --}}
@can('preview-site')
    <a href="{{ route('site-preview.start') }}" class="cog-admin-visit" data-preview-site-link title="{{ __('Opens the homepage as visitors see it, for 30 minutes') }}">{{ __('terms.admin_home.view_homepage') }}</a>
@endcan
