{{-- Sertifika PDF ortak başlığı (dompdf). Renkler şablon paletinden (docs/07 token'ları) gelir. --}}
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    html, body { margin: 0; padding: 0; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #14181f; }
    .bg { position: absolute; top: 0; left: 0; width: {{ $W }}mm; height: {{ $H }}mm; z-index: -1; }
    .bg img { width: {{ $W }}mm; height: {{ $H }}mm; }
    .muted { color: #596270; }
    .signers { width: 100%; border-collapse: collapse; }
    .signers td { text-align: center; vertical-align: bottom; padding: 0 6mm; font-size: 10.5px; color: #596270; }
    .signers .sig { height: 14mm; }
    .signers .line { border-top: 1px solid #c7ccd4; padding-top: 1.5mm; margin-top: 1mm; }
    .signers .who { font-weight: bold; color: #14181f; font-size: 11.5px; }
    .meta { font-size: 10px; color: #596270; line-height: 1.6; text-align: left; }
    .qr { text-align: center; font-size: 8.5px; color: #596270; }
    .qr img { width: 22mm; height: 22mm; }
</style>
