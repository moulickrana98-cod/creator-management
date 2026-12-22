@props(['title'])
<x-page :title="$title">
  <x-slot:head>
    <script type="module" src="{{ asset('validate.js') }}?v={{ filemtime(public_path('validate.js')) }}"></script>
    <script type="module" src="{{ asset('login.js') }}?v={{ filemtime(public_path('login.js')) }}"></script>
  </x-slot:head>
  <div class="auth">
    <div class="poster">
      <p class="brand"><x-logo />{{ config('app.name') }}</p>
      <svg viewBox="50 90 580 520" aria-hidden="true">
        <defs>
          <clipPath id="photo"><rect x="236" y="196" width="188" height="224" rx="10"/></clipPath>
          <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#5aa9ff"/><stop offset="1" stop-color="#bfe0ff"/></linearGradient>
        </defs>
        <circle cx="330" cy="350" r="248" fill="#e8622c"/>
        {{-- article --}}
        <g transform="rotate(-11 170 330)">
          <path d="M72 186h196v300H72z" fill="#a83f14" transform="translate(16 18)"/>
          <path d="M72 186h150l46 46v254H72z" fill="#fff"/>
          <path d="M222 186v46h46z" fill="#cfd8e6"/>
          <path d="M94 218h104v22H94zM94 250h74v22H94z" fill="#141414"/>
          <path d="M94 292h150v78H94z" fill="#5aa9ff"/>
          <path d="M94 370l48-46 34 28 26-20 42 38z" fill="#1f62c4"/>
          <path d="M94 388h150M94 406h150M94 424h110" stroke="#b9b9b9" stroke-width="7"/>
        </g>
        {{-- video --}}
        <g transform="rotate(9 500 250)">
          <rect x="396" y="162" width="206" height="140" rx="20" fill="#a83f14" transform="translate(14 18)"/>
          <rect x="396" y="162" width="206" height="140" rx="20" fill="#ffd23f"/>
          <path d="M396 262h206v20a20 20 0 0 1-20 20H416a20 20 0 0 1-20-20z" fill="#e0ae14"/>
          <path d="M416 278h166" stroke="#fff3c4" stroke-width="6" stroke-linecap="round"/>
          <path d="M416 278h64" stroke="#141414" stroke-width="6" stroke-linecap="round"/>
          <path d="M480 188l44 27-44 27z" fill="#141414"/>
        </g>
        {{-- phone --}}
        <rect x="220" y="122" width="220" height="430" rx="34" fill="#a83f14" transform="translate(20 22)"/>
        <rect x="220" y="122" width="220" height="430" rx="34" fill="#141414"/>
        <rect x="230" y="132" width="200" height="410" rx="25" fill="#fff"/>
        <rect x="298" y="142" width="64" height="13" rx="6.5" fill="#141414"/>
        <circle cx="252" cy="177" r="11" fill="#e8622c"/>
        <path d="M272 173h70M272 184h42" stroke="#141414" stroke-width="6" stroke-linecap="round"/>
        <g clip-path="url(#photo)">
          <path d="M236 196h188v224H236z" fill="url(#sky)"/>
          <circle cx="376" cy="246" r="24" fill="#fff3c4"/>
          <path d="M236 346c40-52 66-50 96-14s62 18 92-22v110H236z" fill="#3fd6a6"/>
          <path d="M236 384c52-36 96-28 124-8s44 12 64 0v44H236z" fill="#15936c"/>
          <path d="M296 392l22-46 22 46z" fill="#e8622c"/><path d="M318 346l22 46h-15z" fill="#b3431a"/>
        </g>
        <path d="M250 452c-14-14-4-26 6-20 10-6 20 6 6 20l-6 6z" fill="#e8622c"/>
        <circle cx="288" cy="444" r="9" fill="none" stroke="#141414" stroke-width="4"/>
        <path d="M244 480h150M244 498h112" stroke="#b9b9b9" stroke-width="7" stroke-linecap="round"/>
        {{-- newsletter --}}
        <g transform="rotate(-7 490 460)">
          <rect x="392" y="392" width="200" height="132" rx="10" fill="#a83f14" transform="translate(14 18)"/>
          <rect x="392" y="392" width="200" height="132" rx="10" fill="#3fd6a6"/>
          <path d="M392 516l78-66h44l78 66a10 10 0 0 1-10 8H402a10 10 0 0 1-10-8z" fill="#25b587"/>
          <path d="M394 398l98 78 98-78a10 10 0 0 0-8-6H402a10 10 0 0 0-8 6z" fill="#86ecca"/>
        </g>
        {{-- date --}}
        <g transform="rotate(6 160 530)">
          <rect x="104" y="462" width="118" height="118" rx="18" fill="#a83f14" transform="translate(12 14)"/>
          <rect x="104" y="462" width="118" height="118" rx="18" fill="#fff"/>
          <path d="M104 494v-14a18 18 0 0 1 18-18h82a18 18 0 0 1 18 18v14z" fill="#141414"/>
          <path d="M136 538l20 20 36-40" fill="none" stroke="#e8622c" stroke-width="14" stroke-linecap="round" stroke-linejoin="round"/>
        </g>
      </svg>
      <p class="line">Every post, planned and published, in one timeline.</p>
    </div>
    <main>
      @if (session('status'))
        <p class="status-note" role="status">{{ session('status') }}</p>
      @endif
      @error('throttle')
        <p class="error" role="alert">{{ $message }}</p>
      @enderror
      {{ $slot }}
    </main>
  </div>
</x-page>
