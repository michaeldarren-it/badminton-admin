<x-guest-layout>
    <!-- Session Status -->
    <div class="mb-6">
        <h1 class="font-display text-3xl text-gray-900">Masuk</h1>
        <p class="mt-1 text-sm text-gray-500">Gunakan akun admin untuk melanjutkan</p>
    </div>

    <x-auth-session-status class="mb-6" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Username -->
        <div>
            <x-input-label for="username" value="Username" />
            <x-text-input id="username" class="block mt-1 w-full" type="text" name="username" :value="old('username')" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false" />
            <x-input-error :messages="$errors->get('username')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-5">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-court-600 shadow-sm focus:ring-court-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ 'Ingat saya' }}</span>
            </label>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-primary-button class="w-full sm:w-auto justify-center">
                {{ 'Masuk' }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
