<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="color-scheme" content="light dark">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? "{$title} - " : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-neutral-900 dark:bg-neutral-950 dark:text-neutral-100">
    <div id="app" data-component="{{ $component }}"></div>
    <noscript>LinguaSteps needs JavaScript for its lessons and quizzes. Turn it on and reload the page.</noscript>
    {{-- Js::encode escapes < and >, so lesson text cannot end this block early. --}}
    <script type="application/json" id="page-data">{!! Illuminate\Support\Js::encode($data) !!}</script>
</body>
</html>
