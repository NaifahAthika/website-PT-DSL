<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="@yield('meta_description', config('company.subheadline'))">
<meta name="theme-color" content="#172238">

<title>@hasSection('title')@yield('title') — @endif{{ config('company.name') }}</title>

<script>document.documentElement.classList.add('js')</script>
@fonts
@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
