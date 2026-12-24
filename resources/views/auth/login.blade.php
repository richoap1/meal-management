
@extends('layouts.app')

@section('content')
<div class="flex min-h-[calc(100svh-8rem)] items-center justify-center bg-[#f4f6ef] py-6">
    <div class="w-full max-w-md rounded-2xl border border-gray-100 bg-white p-6 shadow-lg sm:p-8">

        <div class="mb-7 text-center">
            <img
                src="{{ asset('images/velnutri-mark.svg') }}"
                alt="VELNUTRI"
                class="mx-auto mb-4 h-14 w-14"
            >

            <p class="text-xs font-semibold tracking-[0.2em] text-[#789477]">
                WELCOME BACK
            </p>

            <h2 class="mt-2 text-2xl font-bold text-[#173d35]">
                Masuk ke VELNUTRI
            </h2>

            <p class="mt-2 text-sm text-gray-500">
                Lanjutkan perjalanan nutrisi Anda.
            </p>
        </div>

        {{-- Success Message --}}
        @if (session('success'))
            <div class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        {{-- Login Errors --}}
        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" class="flex flex-col gap-4">
            @csrf

            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-700">
                    Email
                </label>

                <input
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="w-full rounded-lg border px-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#789477]"
                    placeholder="Masukkan email Anda"
                    autocomplete="email"
                    required
                >
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-700">
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    class="w-full rounded-lg border px-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#789477]"
                    placeholder="Masukkan password Anda"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button
                type="submit"
                class="mt-2 w-full rounded-lg bg-[#173d35] py-2.5 font-bold text-white transition hover:bg-[#245b49]"
            >
                Login
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-600">
            Belum punya akun?
            <a
                href="{{ route('register') }}"
                class="font-semibold text-blue-600 hover:underline"
            >
                Daftar di sini
            </a>
        </p>

    </div>
</div>
@endsection
