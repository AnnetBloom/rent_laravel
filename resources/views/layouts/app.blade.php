<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-white">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Laravel') }}</title>

        @fonts

        <!-- Styles / Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
       
    </head>
    <body @class([
        'min-h-screen',
        'bg-[#FDFDFC]',
        'dark:bg-[#0a0a0a]',
        'text-[#1b1b18]'
    ])>
    <header class="bg-white shadow">
        <div class="max-w-5xl mx-auto flex items-center justify-between px-4 py-4">

            <a href="{{ route('home') }}">
                <img src="{{ asset('images/logo.png') }}"
                    alt="Logo"
                    class="h-10 w-auto">
            </a>

            <div class="flex items-center gap-8">

                @auth

                    <span class="text-gray-600">
                        {{ auth()->user()->name }}
                    </span>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <button
                            class="text-gray-600 hover:text-blue-600">
                            {{ __('Logout') }}
                        </button>
                    </form>

                @else

                    <nav class="flex items-center gap-6">
                        <a href="{{ route('login') }}"
                        class="text-gray-600 hover:text-blue-600">
                            {{ __('Login') }}
                        </a>

                        <a href="{{ route('register') }}"
                        class="text-gray-600 hover:text-blue-600">
                            {{ __('Registration') }}
                        </a>
                    </nav>

                @endauth

                <div class="flex items-center gap-3 border-l pl-6">
                    @foreach(config('app.locales') as $locale)
                        <a href="{{ route('set-locale', ['locale' => $locale]) }}"
                        class="{{ app()->getLocale() === $locale ? 'border-b-2 border-blue-600 text-blue-600' : 'text-gray-600 hover:text-blue-600' }}">
                            {{ strtoupper($locale) }}
                        </a>
                    @endforeach
                </div>

            </div>

        </div>
    </header>

    <main class="w-full lg:max-w-4xl mx-auto px-4 py-6">
        @yield('content')
    </main>

    @if (Route::has('login'))
        <div @class(['h-14.5', 'hidden', 'lg:block'])></div>
    @endif
    
    </body>
</html>
