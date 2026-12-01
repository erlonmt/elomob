
<x-app-layout>
    <div style="max-width: 800px; margin: 0 auto; padding-bottom: 40px;">

        @if (session('status') === 'profile-updated')
            <div style="background: #d1fae5; color: #065f46; padding: 15px; border-radius: 10px; margin-bottom: 20px; font-weight: 600;">
                Perfil atualizado com sucesso!
            </div>
        @endif

        {{-- Informações pessoais --}}
        @include('profile.partials.update-profile-information-form')

        {{-- Preferências de mobilidade --}}
        @include('profile.partials.update-preferences-form')

        {{-- Atualização de senha --}}
        @if ($user->google_id)
            <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="text-xl font-bold">Confirmar identidade</h2>
                @if ($googleConfirmed)
                    <p class="mt-2 text-emerald-800">Identidade confirmada pelo Google por até cinco minutos.</p>
                @else
                    <p class="mt-2">Confirme sua conta Google para alterar a senha ou excluir o perfil.</p>
                    <form method="POST" action="{{ route('google.confirm') }}" class="mt-3">
                        @csrf
                        <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white">Confirmar com Google</button>
                    </form>
                @endif
                <x-input-error :messages="$errors->get('google')" class="mt-2" />
            </section>
        @endif
        @include('profile.partials.update-password-form')

        {{-- Exclusão da conta --}}
        @include('profile.partials.delete-user-form')

    </div>
</x-app-layout>
