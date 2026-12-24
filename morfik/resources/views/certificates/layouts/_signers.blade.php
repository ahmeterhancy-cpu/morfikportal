@if (count($signers))
    <table class="signers"><tr>
        @foreach ($signers as $s)
            <td style="width: {{ 100 / count($signers) }}%">
                @if ($s['image'])<img src="{{ $s['image'] }}" alt="" class="sig">@else<div class="sig"></div>@endif
                <div class="line"><span class="who">{{ $s['name'] }}</span>@if ($s['title'])<br>{{ $s['title'] }}@endif</div>
            </td>
        @endforeach
    </tr></table>
@endif
