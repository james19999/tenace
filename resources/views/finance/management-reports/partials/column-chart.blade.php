{{--
    Vertical bar chart built with a table (renders identically in browsers and in DomPDF).
    @param iterable $items   objects exposing ->label and the value keys
    @param string   $valueKey
    @param ?string  $value2Key  optional second series (side by side)
    @param string   $color, $color2
    @param int      $height  plot height in px
--}}
@php
    $chartItems = collect($items);
    $value2Key = $value2Key ?? null;
    $color = $color ?? '#8c1d1b';
    $color2 = $color2 ?? '#d6ae63';
    $chartHeight = $height ?? 150;
    $chartMax = max(1, (int) $chartItems->max(fn ($item) => max((int) $item->{$valueKey}, $value2Key ? (int) $item->{$value2Key} : 0)));
    $short = function (int $value): string {
        if ($value >= 1000000) return rtrim(rtrim(number_format($value / 1000000, 1, ',', ' '), '0'), ',').' M';
        if ($value >= 1000) return number_format($value / 1000, 0, ',', ' ').' k';
        return (string) $value;
    };
    $barWidth = $value2Key ? 40 : 62;
@endphp
<table class="rc-columns" style="width:100%;border-collapse:collapse;table-layout:fixed;">
    <tr>
        @foreach($chartItems as $item)
            @php
                $v1 = (int) $item->{$valueKey};
                $v2 = $value2Key ? (int) $item->{$value2Key} : 0;
                $h1 = $v1 > 0 ? max(2, (int) round($v1 / $chartMax * $chartHeight)) : 0;
                $h2 = $v2 > 0 ? max(2, (int) round($v2 / $chartMax * $chartHeight)) : 0;
            @endphp
            <td style="height:{{ $chartHeight + 16 }}px;vertical-align:bottom;text-align:center;padding:0 2px;border:0;border-bottom:1px solid #c9ced8;background:transparent;">
                @if($value2Key)
                    <div style="display:inline-block;width:{{ $barWidth }}%;vertical-align:bottom;">
                        @if($v1 > 0)<div class="rc-val">{{ $short($v1) }}</div>@endif
                        <div style="height:{{ $h1 }}px;background:{{ $color }};border-radius:2px 2px 0 0;"></div>
                    </div><div style="display:inline-block;width:{{ $barWidth }}%;vertical-align:bottom;">
                        @if($v2 > 0)<div class="rc-val">{{ $short($v2) }}</div>@endif
                        <div style="height:{{ $h2 }}px;background:{{ $color2 }};border-radius:2px 2px 0 0;"></div>
                    </div>
                @else
                    <div style="margin:0 auto;width:{{ $barWidth }}%;">
                        @if($v1 > 0)<div class="rc-val">{{ $short($v1) }}</div>@endif
                        <div style="height:{{ $h1 }}px;background:{{ $color }};border-radius:3px 3px 0 0;"></div>
                    </div>
                @endif
            </td>
        @endforeach
    </tr>
    <tr>
        @foreach($chartItems as $item)
            <td class="rc-lbl" style="padding:4px 1px 0;border:0;background:transparent;text-align:center;white-space:nowrap;overflow:hidden;">{{ $item->label }}</td>
        @endforeach
    </tr>
</table>
