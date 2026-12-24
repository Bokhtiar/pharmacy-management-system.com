<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="guest">
    <main class="card guest-card">
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a class="button" href="{{ url('/') }}">Go to home</a>
    </main>
</body>
</html>
