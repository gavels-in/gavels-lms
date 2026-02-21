@php
    $brandName = (string) ($brandName ?? '');
    $brandLogo = $brandLogo ?? null;
@endphp

<div style="display:flex; align-items:center; gap:10px; justify-content:flex-end;">
    @if(!empty($brandLogo))
        <img src="/{{ ltrim($brandLogo, '/') }}" alt="Logo" style="width:34px; height:34px; object-fit:contain; border-radius:8px; border:1px solid #e2e8f0; background:#fff;">
    @endif
    @if(trim($brandName) !== '')
        <div style="font-weight:800; color:#0f172a; font-size: 0.9rem; line-height: 1.2; letter-spacing: 0.02em; text-transform: uppercase;">{{ $brandName }}</div>
    @endif
</div>
