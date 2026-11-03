@extends ('layouts.app')

@section ('content')
    <div class="flex min-h-[calc(100svh-8rem)] items-center justify-center bg-gray-50 py-6">
        <div
            class="w-full max-w-md rounded-2xl border border-gray-100 bg-white p-6 shadow-lg sm:p-8"
        >
            <h2 class="text-2xl font-bold text-center text-gray-800 mb-6">Masuk ke Akun</h2>
            <form action="{{ route('login.post') }}" method="POST" class="flex flex-col gap-4">
                @csrf
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2">Email</label>
                    <input
                        type="email"
                        name="email"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        required
                    />
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2">Password</label>
                    <input
                        type="password"
                        name="password"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        required
                    />
                </div>
                <button
                    type="submit"
                    class="w-full bg-blue-600 text-white font-bold py-2.5 rounded-lg hover:bg-blue-700 transition mt-2"
                >
                    Login
                </button>
            </form>
            <p class="text-center text-sm text-gray-600 mt-6">Belum punya akun? <a href="{{ route('register') }}" class="text-blue-600 font-semibold hover:underline">Daftar di sini</a></p>
        </div>
    </div>
@endsection
