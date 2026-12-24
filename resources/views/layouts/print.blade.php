<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}">
    <style>@yield('page-style')</style>
</head>
<body class="@yield('body-class')">
    <button type="button" class="print-button" data-print>Print</button>
    @yield('content')
    <script src="{{ asset('js/print.js') }}" defer></script>
</body>
</html>
