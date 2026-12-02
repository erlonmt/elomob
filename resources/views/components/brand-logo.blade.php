@props(['variant' => 'horizontal', 'height' => 44, 'onDark' => false])

{{--
    Logo do Elomob.
    variant: horizontal (ícone ao lado do nome, para topo e rodapé) ou full (ícone sobre o nome).
    onDark: põe a logo num selo branco, para fundos escuros (o ônibus do ícone é vazado).
    Ao passar o mouse (ou focar o link), a logo "infla" com um leve repique.
--}}
@php
    $file = $variant === 'full' ? 'elomob-logo.png' : 'elomob-logo-horizontal.png';
    $badge = $onDark ? 'background:#fff;padding:10px 16px;border-radius:14px;box-sizing:content-box;' : '';
@endphp

@once
    <style>
        .brand-logo { transform-origin: left center; transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), filter 0.35s ease; will-change: transform; }
        .brand-logo.brand-logo-full { transform-origin: center; }
        .brand-logo:hover, a:hover > .brand-logo, a:focus-visible > .brand-logo {
            transform: scale(1.08);
            filter: drop-shadow(0 6px 14px rgba(11, 47, 160, 0.25));
        }
        @media (prefers-reduced-motion: reduce) {
            .brand-logo { transition: none; }
            .brand-logo:hover, a:hover > .brand-logo, a:focus-visible > .brand-logo { transform: none; }
        }
    </style>
@endonce

<img src="{{ asset('images/'.$file) }}" alt="Elomob"
     class="brand-logo {{ $variant === 'full' ? 'brand-logo-full' : '' }}"
     style="display:block;height:{{ $height }}px;width:auto;max-width:100%;{{ $badge }}"
     {{ $attributes }}>
