@extends ('layouts.app')

@section ('content')
    <div class="flex min-h-[calc(100svh-8rem)] items-center justify-center bg-[#f4f6ef] py-6">
        <div
            class="w-full max-w-md rounded-2xl border border-gray-100 bg-white p-6 shadow-lg sm:p-8"
        >
            <div class="mb-7 text-center"><img src="{{ asset('images/velnutri-mark.svg') }}" alt="VELNUTRI" class="mx-auto mb-4 h-14 w-14"><p class="text-xs font-semibold tracking-[0.2em] text-[#789477]">START YOUR JOURNEY</p><h2 class="mt-2 text-2xl font-bold text-[#173d35]">Buat Akun VELNUTRI</h2><p class="mt-2 text-sm text-gray-500">Mulai bangun kebiasaan makan yang lebih terarah.</p></div>
            <form action="{{ route('register.post') }}" method="POST" class="flex flex-col gap-4">
                @csrf
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2"
                        >Nama Lengkap</label
                    >
                    <input
                        type="text"
                        name="name"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-[#789477] focus:outline-none"
                        required
                    />
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2">Email</label>
                    <input
                        type="email"
                        name="email"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-[#789477] focus:outline-none"
                        required
                    />
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2">Password</label>
                    <input
                        type="password"
                        name="password"
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-[#789477] focus:outline-none"
                        required
                    />
                </div>
                <button
                    type="submit"
                    class="w-full bg-[#173d35] text-white font-bold py-2.5 rounded-lg hover:bg-[#245b49] transition mt-2"
                >
                    Daftar
                </button>
            </form>
            <p class="text-center text-sm text-gray-600 mt-6">Sudah punya akun? <a href="{{ route('login') }}" class="text-[#426b55] font-semibold hover:underline">Masuk</a></p>
        </div>
    </div>
@endsection
