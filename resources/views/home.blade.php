@extends('layouts.app')

@section('content')
    <div class="text-center space-y-6">
        <h1 class="text-3xl font-bold text-gray-800">
            {{ __('Welcome to our application!') }}
        </h1>

        <p class="text-gray-600">
            Вы успешно авторизованы как:
        </p>

        <div class="inline-block bg-gray-100 px-4 py-2 rounded-lg">
            {{ auth()->user()->name }}
        </div>

       
    </div>
@endsection