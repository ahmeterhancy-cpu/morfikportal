{{-- Modern: ana renkte şerit (yatayda solda, dikeyde üstte), metin sola dayalı. --}}
@php($band = $landscape ? 80 : 74)
<!DOCTYPE html>
<html lang="tr">
<head>
@include('certificates.layouts._head')
<style>
    .band { position: absolute; top: 0; left: 0; background: {{ $primary }}; color: #ffffff;
        @if ($landscape) width: {{ $band }}mm; height: {{ $H }}mm; @else width: {{ $W }}mm; height: {{ $band }}mm; @endif }
    .band-in { padding: {{ $landscape ? '18mm 10mm' : '12mm 14mm' }}; }
    .logo-box { background: #ffffff; display: inline-block; padding: 2.5mm 3.5mm; border-radius: 2mm; }
    .company { margin-top: 5mm; font-size: 10.5px; letter-spacing: 2.5px; color: #e8dcf6; }
    h1 { margin: {{ $landscape ? 12 : 5 }}mm 0 0; font-size: {{ $landscape ? 30 : 28 }}px; line-height: 1.2; font-weight: bold; color: #ffffff; }
    .rule { margin-top: 5mm; width: 18mm; height: 1.2mm; background: #ffffff; }
    .content { position: absolute;
        @if ($landscape) top: 26mm; left: {{ $band + 14 }}mm; width: {{ $W - $band - 28 }}mm; @else top: {{ $band + 18 }}mm; left: 16mm; width: {{ $W - 32 }}mm; @endif }
    .lead { font-size: 13px; color: #596270; }
    .name { margin-top: 3mm; font-size: 32px; font-weight: bold; color: {{ $accent }}; line-height: 1.2; }
    .accent-rule { margin-top: 4mm; width: 30mm; height: 0.8mm; background: {{ $primary }}; }
    .body { margin-top: 5mm; font-size: 13px; color: #596270; }
    .course { margin-top: 3mm; font-size: 18px; font-weight: bold; line-height: 1.35; }
    .sign-row { position: absolute; bottom: {{ $landscape ? 40 : 46 }}mm;
        @if ($landscape) left: {{ $band + 8 }}mm; width: {{ $W - $band - 16 }}mm; @else left: 10mm; width: {{ $W - 20 }}mm; @endif }
    .bottom-left { position: absolute; bottom: 12mm; left: {{ $landscape ? $band + 14 : 16 }}mm; }
    .bottom-right { position: absolute; bottom: 10mm; right: 14mm; }
</style>
</head>
<body>
@if ($background)<div class="bg"><img src="{{ $background }}" alt=""></div>@endif
<div class="band"><div class="band-in">
    @if ($logo)<div class="logo-box"><img src="{{ $logo }}" alt="{{ $company }}" style="height:12mm"></div>@endif
    <div class="company">{{ $companyUpper }}</div>
    <h1>{!! $title !!}</h1>
    @if ($landscape)<div class="rule"></div>@endif
</div></div>
<div class="content">
    @if ($intro !== '')<div class="lead">{!! $intro !!}</div>@endif
    <div class="name">{{ $d['ad_soyad'] }}</div>
    <div class="accent-rule"></div>
    @if ($body !== '')<div class="body">{!! $body !!}</div>@endif
    <div class="course">{{ $d['kurs'] }}</div>
</div>
@if (count($signers))<div class="sign-row">@include('certificates.layouts._signers')</div>@endif
<div class="bottom-left">@include('certificates.layouts._meta')</div>
@if ($qr)<div class="bottom-right qr"><img src="{{ $qr }}" alt=""><br>{{ __('Doğrulamak için okutun') }}</div>@endif
</body>
</html>
