<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>TENACE TOGO · {{ $docTitle }}</title>
    <style>
        @page { margin: 24px 30px 50px; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #232a36; font-size: 8.5px; line-height: 1.45; }
        table { border-collapse: collapse; }

        .doc-head { width: 100%; background: #8c1d1b; color: #fff; }
        .doc-head td { padding: 16px 18px; vertical-align: middle; border: 0; }
        .doc-logo { width: 158px; }
        .doc-logo-box { width: 150px; padding: 8px 10px; background: #fff; border-radius: 8px; }
        .doc-logo-box img { width: 130px; }
        .doc-kicker { color: #f3d08a; font-size: 7.5px; font-weight: bold; letter-spacing: 1.6px; }
        .doc-title { margin: 4px 0 3px; color: #fff; font-size: 19px; font-weight: bold; line-height: 1.15; }
        .doc-subtitle { color: #f6e3df; font-size: 9px; }
        .doc-gold { height: 4px; background: #d6ae63; }
        .doc-meta { width: 100%; margin: 0 0 14px; background: #f7f3ea; }
        .doc-meta td { width: 25%; padding: 7px 10px; border: 0; border-right: 1px solid #e9dfc9; font-size: 7.5px; color: #6a6250; }
        .doc-meta td:last-child { border-right: 0; }
        .doc-meta b { display: block; color: #2b2418; font-size: 8.5px; }

        .doc-footer { position: fixed; bottom: -34px; left: 0; right: 0; height: 20px; border-top: 1px solid #e1e4ea; padding-top: 5px; color: #7a8395; font-size: 7px; }

        h2.section { margin: 16px 0 8px; padding: 0 0 0 8px; border-left: 4px solid #8c1d1b; color: #8c1d1b; font-size: 11.5px; line-height: 1.3; }
        h2.section small { color: #7a8395; font-size: 7.5px; font-weight: normal; }
        .lead { margin: 0 0 10px; color: #4d5566; font-size: 8.5px; }

        .kpis { width: 100%; margin: 0 0 6px; border-collapse: separate; border-spacing: 5px 0; }
        .kpis td { padding: 9px 10px; border: 1px solid #e3e6ec; border-top: 3px solid #8c1d1b; background: #fff; vertical-align: top; }
        .kpis td.gold { border-top-color: #d6ae63; }
        .kpis td.green { border-top-color: #1d7a3e; }
        .kpis span { display: block; color: #6b7385; font-size: 6.8px; font-weight: bold; letter-spacing: .6px; text-transform: uppercase; }
        .kpis strong { display: block; margin-top: 3px; color: #232a36; font-size: 13px; line-height: 1.2; }
        .kpis small { display: block; margin-top: 2px; color: #7a8395; font-size: 7px; }

        .panel { width: 100%; margin: 0 0 6px; border: 1px solid #e3e6ec; }
        .panel td { padding: 10px 12px; border: 0; vertical-align: top; }
        .legend { margin: 4px 0 0; color: #5f6b80; font-size: 7.5px; }
        .legend i { display: inline-block; width: 9px; height: 9px; margin: 0 4px -1px 10px; border-radius: 2px; }

        .rc-val { color: #5f6b80; font-size: 6.2px; line-height: 9px; white-space: nowrap; }
        .rc-lbl { color: #5f6b80; font-size: 7px; }
        .rc-bar-label { color: #2d3544; font-size: 7.8px; }
        .rc-bar-value { color: #232a36; font-size: 7.8px; font-weight: bold; }
        .rc-bar-note { color: #7a8395; font-weight: normal; font-size: 6.8px; }

        table.data { width: 100%; margin: 0 0 6px; }
        table.data th { padding: 6px 6px; background: #8c1d1b; color: #fff; font-size: 7.2px; text-align: left; border: 0; }
        table.data td { padding: 5px 6px; border-bottom: 1px solid #eceef2; font-size: 7.6px; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #faf8f4; }
        table.data .num { text-align: right; white-space: nowrap; }
        table.data tfoot td { background: #f1ece0; font-weight: bold; border-top: 2px solid #d6ae63; }
        table.data thead { display: table-header-group; }
        table.data tr { page-break-inside: avoid; }
        .muted { color: #7a8395; }
        .pos { color: #1d7a3e; }
        .neg { color: #b42318; }
        .page-break { page-break-before: always; }
        .note { margin: 8px 0 0; padding: 7px 9px; background: #f7f8fa; border-left: 3px solid #d6ae63; color: #5f6b80; font-size: 7.2px; }
        .signature { width: 100%; margin-top: 22px; }
        .signature td { width: 50%; padding: 6px 10px; border: 0; color: #5f6b80; font-size: 7.5px; vertical-align: top; }
        .signature .line { margin-top: 34px; border-top: 1px solid #b9bfca; padding-top: 3px; }
    </style>
</head>
<body>
    <div class="doc-footer">
        TENACE TOGO · {{ $docTitle }} · Réf. {{ $reference }} · Document interne et confidentiel
    </div>

    <table class="doc-head">
        <tr>
            <td class="doc-logo">
                @if($logo)<div class="doc-logo-box"><img src="{{ $logo }}" alt="TENACE"></div>@else<b style="font-size:16px">TENACE TOGO</b>@endif
            </td>
            <td>
                <div class="doc-kicker">{{ $docKicker }}</div>
                <div class="doc-title">{{ $docTitle }}</div>
                <div class="doc-subtitle">{{ $docSubtitle }}</div>
            </td>
        </tr>
    </table>
    <div class="doc-gold"></div>
    <table class="doc-meta">
        <tr>
            @foreach($docMeta as $label => $value)
                <td>{{ $label }}<b>{{ $value }}</b></td>
            @endforeach
        </tr>
    </table>

    @yield('content')
</body>
</html>
