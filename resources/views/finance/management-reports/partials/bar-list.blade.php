{{--
    Horizontal ranking bars (browser + DomPDF).
    @param iterable $items  objects exposing ->label (or $labelKey) and $valueKey
    @param string   $valueKey
    @param ?string  $labelKey   default "label"
    @param ?string  $suffix     appended to the formatted value (e.g. " F")
    @param ?string  $noteKey    optional small text under the value (e.g. share)
    @param string   $color
--}}
@php
    $listItems = collect($items);
    $labelKey = $labelKey ?? 'label';
    $suffix = $suffix ?? '';
    $noteKey = $noteKey ?? null;
    $palette = $palette ?? null;
    $listMax = max(1, (int) $listItems->max(fn ($item) => (int) $item->{$valueKey}));
@endphp
<table class="rc-bars" style="width:100%;border-collapse:collapse;">
    @foreach($listItems as $index => $item)
        @php
            $value = (int) $item->{$valueKey};
            $width = $value > 0 ? max(1, round($value / $listMax * 100, 1)) : 0;
            $barColor = $palette ? $palette[$index % count($palette)] : ($color ?? '#8c1d1b');
        @endphp
        <tr>
            <td class="rc-bar-label" style="width:34%;padding:3px 8px 3px 0;border:0;background:transparent;vertical-align:middle;">{{ $item->{$labelKey} }}</td>
            <td style="padding:3px 0;border:0;background:transparent;vertical-align:middle;">
                <div style="width:100%;height:11px;background:#eef0f4;border-radius:6px;">
                    <div style="width:{{ $width }}%;height:11px;background:{{ $barColor }};border-radius:6px;"></div>
                </div>
            </td>
            <td class="rc-bar-value" style="width:24%;padding:3px 0 3px 8px;border:0;background:transparent;text-align:right;vertical-align:middle;white-space:nowrap;">
                {{ number_format($value, 0, ',', ' ') }}{{ $suffix }}
                @if($noteKey)<span class="rc-bar-note">{{ $item->{$noteKey} }}</span>@endif
            </td>
        </tr>
    @endforeach
</table>
