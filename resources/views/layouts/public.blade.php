<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Aurum Trade')</title>
    <meta name="description" content="@yield('description', 'Algorithmic gold trading for disciplined traders')">
    <meta name="theme-color" content="#D4A95B">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&family=JetBrains+Mono:wght@400;500;600;700&family=Manrope:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @stack('head')
    <style>body { background: #0a0a0c; color: #F5F5F7; margin: 0; font-family: 'Manrope', system-ui, sans-serif; }</style>
</head>
<body>
    @yield('content')
    @stack('scripts')
</body>
</html>
