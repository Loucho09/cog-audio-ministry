{{-- The phone preview's page (iframe srcdoc): the member pages' own styles at a phone's width, so their phone rules apply. No scripts. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <base target="_blank">
    @vite(['resources/css/account.css', 'resources/css/app.css', 'resources/css/member-home.css'])
</head>
<body class="cog-platinum bg-background font-sans text-text antialiased">
    <main style="padding: 0.75rem;">
        @include('filament.announcement-preview-card')
    </main>
</body>
</html>
