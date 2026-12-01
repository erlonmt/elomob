@props(['disabled' => false])

<div x-data="{ visible: false }" class="flex items-end gap-2">
    <x-text-input
        type="password"
        x-bind:type="visible ? 'text' : 'password'"
        :disabled="$disabled"
        {{ $attributes->class('min-w-0') }}
    />

    <button
        type="button"
        hidden
        x-bind:hidden="false"
        x-on:click="visible = !visible"
        x-bind:aria-label="visible ? 'Ocultar senha' : 'Mostrar senha'"
        @if ($attributes->has('id')) aria-controls="{{ $attributes->get('id') }}" @endif
        @disabled($disabled)
        class="h-11 w-11 shrink-0 rounded-md border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500"
    >
        <svg x-show="!visible" class="mx-auto h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"/>
            <circle cx="12" cy="12" r="2.5"/>
        </svg>
        <svg x-show="visible" style="display: none" class="mx-auto h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m3 3 18 18M10.5 6.1c.5-.1 1-.1 1.5-.1 6.4 0 10 6 10 6a16.5 16.5 0 0 1-3 3.4M6.6 7.6A17.7 17.7 0 0 0 2 12s3.6 6 10 6c1.3 0 2.5-.3 3.6-.7M10.2 10.2a2.5 2.5 0 0 0 3.6 3.6"/>
        </svg>
    </button>
</div>
