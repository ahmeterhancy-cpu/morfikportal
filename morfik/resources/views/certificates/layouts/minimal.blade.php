{{-- Sade: beyaz sayfa, ince çizgiler, tırnaklı yazı (DejaVu Serif). --}}
<!DOCTYPE html>
<html lang="tr">
<head>
@include('certificates.layouts._head')
<style>
    body { font-family: 'DejaVu Serif', serif; }
    .top-line { position: absolute; top: 12mm; left: 20mm; width: {{ $W - 40 }}mm; height: 0.6mm; background: {{ $primary }}; }
    .bottom-line { position: absolute; bottom: 12mm; left: 20mm; width: {{ $W - 40 }}mm; height: 0.3mm; background: {{ $primary }}; }
    .wrap { position: absolute; top: {{ $landscape ? 22 : 34 }}mm; left: 22mm; width: {{ $W - 44 }}mm; text-align: center; }
    .company { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; letter-spacing: 3px; color: #596270; }
    h1 { margin: {{ $landscape ? 8 : 16 }}mm 0 0; font-size: 15px; font-weight: normal; letter-spacing: 6px; color: {{ $primary }}; }
    .lead { margin-top: {{ $landscape ? 9 : 16 }}mm; font-size: 13px; font-style: italic; color: #596270; }
    .name { margin-top: 4mm; font-size: 36px; color: {{ $accent }}; }
    .name-rule { margin: 3mm auto 0; width: 60mm; height: 0.3mm; background: #c7ccd4; }
    .body { margin-top: 5mm; font-size: 13px; font-style: italic; color: #596270; }
    .course { margin-top: 3mm; font-size: 19px; line-height: 1.4; }
    .sign-row { position: absolute; bottom: {{ $landscape ? 32 : 50 }}mm; left: {{ $landscape ? 22 : 12 }}%; width: {{ $landscape ? 56 : 76 }}%; }
    .signers td { font-family: 'DejaVu Sans', sans-serif; }
    .bottom-left { position: absolute; left: 22mm; bottom: 17mm; font-family: 'DejaVu Sans', sans-serif; }
    .bottom-right { position: absolute; right: 22mm; bottom: 16mm; font-family: 'DejaVu Sans', sans-serif; }
    .qr img { width: 18mm; height: 18mm; }
</style>
</head>
<body>
@if ($background)<div class="bg"><img src="{{ $background }}" alt=""></div>@endif
<div class="top-line"></div>
<div class="wrap">
    @if ($logo)<div><img src="{{ $logo }}" alt="{{ $company }}" style="height:12mm"></div>@endif
    <div class="company" style="margin-top:2mm">{{ $companyUpper }}</div>
    <h1>{!! $titleUpper !!}</h1>
    @if ($intro !== '')<div class="lead">{!! $intro !!}</div>@endif
    <div class="name">{{ $d['ad_soyad'] }}</div>
    <div class="name-rule"></div>
    @if ($body !== '')<div class="body">{!! $body !!}</div>@endif
    <div class="course">{{ $d['kurs'] }}</div>
</div>
@if (count($signers))<div class="sign-row">@include('certificates.layouts._signers')</div>@endif
<div class="bottom-left">@include('certificates.layouts._meta')</div>
@if ($qr)<div class="bottom-right qr"><img src="{{ $qr }}" alt=""><br>{{ __('Doğrulamak için okutun') }}</div>@endif
<div class="bottom-line"></div>
</body>
</html>
