<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #14181f; }
    .frame { margin: 28px; border: 3px solid #7027b5; padding: 6px; height: 520px; }
    .inner { border: 1px solid #7027b5; height: 508px; text-align: center; position: relative; }
    .brand { margin-top: 0; font-size: 15px; letter-spacing: 3px; color: #7027b5; text-transform: uppercase; }
    h1 { margin: 26px 0 0; font-size: 34px; font-weight: bold; color: #7027b5; }
    .lead { margin-top: 28px; font-size: 13px; color: #596270; }
    .name { margin-top: 10px; font-size: 30px; font-weight: bold; }
    .course { margin: 14px 60px 0; font-size: 17px; line-height: 1.4; }
    .meta { position: absolute; left: 40px; bottom: 28px; text-align: left; font-size: 10.5px; color: #596270; line-height: 1.6; }
    .qr { position: absolute; right: 40px; bottom: 22px; text-align: center; font-size: 9px; color: #596270; }
    .qr img { width: 78px; height: 78px; }
</style>
</head>
<body>
<div class="frame"><div class="inner">
    <div style="margin-top:30px"><img src="{{ $logo }}" alt="{{ $company }}" style="height:62px"></div>
    <div class="brand" style="margin-top:6px;font-size:11px">{{ $company }}</div>
    <h1>{{ __('Başarı Sertifikası') }}</h1>
    <div class="lead">{{ __('Bu belge, aşağıda adı yazılı katılımcının') }}</div>
    <div class="name">{{ $certificate->user->name }}</div>
    <div class="lead" style="margin-top:14px">{{ __('aşağıdaki eğitimi başarıyla tamamladığını belgelemektedir') }}</div>
    <div class="course">{{ $certificate->course->title }}</div>
    <div class="meta">{{ __('Sertifika no') }}: {{ $certificate->number }}<br>{{ __('Tarih') }}: {{ tr_date($certificate->issued_at) }}<br>{{ __('Doğrulama kodu') }}: {{ $certificate->verification_code }}</div>
    <div class="qr"><img src="{{ $qr }}" alt=""><br>{{ __('Doğrulamak için okutun') }}</div>
</div></div>
</body>
</html>
