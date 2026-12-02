{{--
    Efeito de entrada: o alfinete com o ônibus cai e quica, o anel pulsa e o nome
    sobe. Aparece só na primeira página de cada sessão do navegador e some em
    cerca de 1,6 s. Sem JavaScript ou com movimento reduzido, não atrapalha.
--}}
<style>
    .elomob-splash { display: none; }
    html.elomob-splash-on .elomob-splash {
        position: fixed; inset: 0; z-index: 9999; display: flex; flex-direction: column;
        align-items: center; justify-content: center; gap: 18px; background: #fff;
        animation: elomob-splash-out 0.45s ease 1.25s forwards;
    }
    html.elomob-splash-on body { overflow: hidden; }
    .elomob-splash-pin { position: relative; width: 132px; height: 132px; }
    .elomob-splash-pin img { width: 100%; height: 100%; animation: elomob-pin-drop 0.75s cubic-bezier(0.34, 1.56, 0.64, 1) both; }
    .elomob-splash-pin::after {
        content: ''; position: absolute; left: 50%; bottom: 4px; width: 70%; height: 18%;
        border: 4px solid #0a6cff; border-radius: 50%; transform: translateX(-50%) scale(0.4); opacity: 0;
        animation: elomob-ring 0.9s ease-out 0.55s;
    }
    .elomob-splash-word { width: 210px; height: auto; animation: elomob-word-up 0.5s ease-out 0.45s both; }
    @keyframes elomob-pin-drop {
        0% { transform: translateY(-90px) scale(0.6); opacity: 0; }
        60% { transform: translateY(8px) scale(1.05); opacity: 1; }
        100% { transform: translateY(0) scale(1); opacity: 1; }
    }
    @keyframes elomob-ring {
        0% { transform: translateX(-50%) scale(0.4); opacity: 0.9; }
        100% { transform: translateX(-50%) scale(1.6); opacity: 0; }
    }
    @keyframes elomob-word-up {
        from { transform: translateY(16px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    @keyframes elomob-splash-out {
        to { opacity: 0; visibility: hidden; }
    }
    @media (prefers-reduced-motion: reduce) {
        html.elomob-splash-on .elomob-splash { animation-delay: 0.4s; }
        .elomob-splash-pin img, .elomob-splash-pin::after, .elomob-splash-word { animation: none; }
    }
</style>
<script>
    (function () {
        try {
            if (sessionStorage.getItem('elomob-splash')) return;
            sessionStorage.setItem('elomob-splash', '1');
        } catch (e) {
            return; // sem sessionStorage (ex.: navegação privada bloqueada): pula o efeito
        }
        var root = document.documentElement;
        root.classList.add('elomob-splash-on');
        setTimeout(function () { root.classList.remove('elomob-splash-on'); }, 1800);
    })();
</script>
<div class="elomob-splash" aria-hidden="true">
    <div class="elomob-splash-pin"><img src="{{ asset('images/elomob-icon.png') }}" alt=""></div>
    <img class="elomob-splash-word" src="{{ asset('images/elomob-wordmark.png') }}" alt="">
</div>
