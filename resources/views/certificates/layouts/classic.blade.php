{{-- Klasik: çift çizgili çerçeve, ortalı metin (ilk sürümün görünümü). --}}
@php($innerH = $H - 21.5)
<!DOCTYPE html>
<html lang="tr">
<head>
@include('certificates.layouts._head')
<style>
    .frame { position: absolute; top: 8mm; left: 8mm; width: {{ $W - 20.8 }}mm; height: {{ $H - 20.8 }}mm; border: 3px solid {{ $primary }}; padding: 1.6mm; }
    .inner { position: relative; border: 1px solid {{ $primary }}; height: {{ $innerH }}mm; text-align: center; }
    .brand { margin-top: 1.5mm; font-size: 11px; letter-spacing: 3px; color: {{ $primary }}; }
    h1 { margin: {{ $landscape ? 6 : 14 }}mm 10mm 0; font-size: 34px; font-weight: bold; color: {{ $primary }}; }
    .lead { margin: {{ $landscape ? 7 : 14 }}mm 14mm 0; font-size: 13px; color: #596270; }
    .name { margin-top: 3mm; font-size: 30px; font-weight: bold; color: {{ $accent }}; }
    .body { margin: 4mm 16mm 0; font-size: 13px; color: #596270; }
    .course { margin: 4mm 16mm 0; font-size: 17px; line-height: 1.4; }
    .bottom-left { position: absolute; left: 10mm; bottom: 7mm; }
    .bottom-right { position: absolute; right: 10mm; bottom: 6mm; }
    .sign-row { position: absolute; bottom: {{ $landscape ? 8 : 38 }}mm; left: {{ $landscape ? 25 : 8 }}%; width: {{ $landscape ? 50 : 84 }}%; }
</style>
</head>
<body>
@if ($background)<div class="bg"><img src="{{ $background }}" alt=""></div>@endif
<div class="frame"><div class="inner">
    @if ($logo)<div style="margin-top:{{ $landscape ? 8 : 18 }}mm"><img src="{{ $logo }}" alt="{{ $company }}" style="height:16mm"></div>@else<div style="height:{{ $landscape ? 8 : 18 }}mm"></div>@endif
    <div class="brand">{{ $companyUpper }}</div>
    <h1>{!! $title !!}</h1>
    @if ($intro !== '')<div class="lead">{!! $intro !!}</div>@endif
    <div class="name">{{ $d['ad_soyad'] }}</div>
    @if ($body !== '')<div class="body">{!! $body !!}</div>@endif
    <div class="course">{{ $d['kurs'] }}</div>
    @if (count($signers))<div class="sign-row">@include('certificates.layouts._signers')</div>@endif
    <div class="bottom-left">@include('certificates.layouts._meta')</div>
    @if ($qr)<div class="bottom-right qr"><img src="{{ $qr }}" alt=""><br>{{ __('Doğrulamak için okutun') }}</div>@endif
</div></div>
</body>
</html>
