<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ?? config('app.name') }} | {{ config('app.name') }}</title>
    @isset($description)<meta name="description" content="{{ $description }}">@endisset
    @include('partials.brand-head', ['manifest' => $manifest ?? null])
    @isset($head){{ $head }}@endisset
</head>
<body class="public-site">
    <a class="skip-link" href="#main">{{ __('landing.skip') }}</a>
    {{ $slot }}
</body>
</html>
