<div class="mt-6 border-t border-gray-200 pt-5">
    <a href="{{ route('google.redirect') }}"
        class="flex w-full items-center justify-center gap-2.5 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">
        <img src="{{ asset('google-g.png') }}" alt="" width="20" height="20" class="shrink-0">
        Entrar com Google
    </a>
    <x-input-error :messages="$errors->get('google')" class="mt-2" />
</div>
