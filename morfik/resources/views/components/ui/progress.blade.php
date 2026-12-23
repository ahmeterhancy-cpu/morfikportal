@props(['value' => 0])
@php($v = max(0, min(100, (int) $value)))
<div class="h-2 w-full overflow-hidden rounded-sm bg-line" role="progressbar" aria-valuenow="{{ $v }}" aria-valuemin="0" aria-valuemax="100">
    <div class="h-full bg-brand" style="width: {{ $v }}%"></div>
</div>
