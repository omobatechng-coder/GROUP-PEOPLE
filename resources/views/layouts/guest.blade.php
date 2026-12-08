<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="TEAMHUB — Central Staff Management & Employee Engagement Portal">
    <title>@yield('title', 'Sign In') — TEAMHUB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/teamhub.css') }}?v={{ filemtime(public_path('css/teamhub.css')) }}">
</head>
<body>
    @yield('content')
    <script src="{{ asset('vendor/lucide.min.js') }}"></script>
    <script>if (window.lucide) lucide.createIcons();</script>
</body>
</html>
