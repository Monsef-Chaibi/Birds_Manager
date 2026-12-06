<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">

<head>
    <style>
        @font-face {
            font-family: "Playpen Sans";
            font-style: normal;
            font-weight: 400;
            src: url("{{ public_path('fonts/PlaypenSans-VariableFont_wght.ttf') }}") format("truetype");
        }

        @font-face {
            font-family: "Playpen Sans";
            font-style: normal;
            font-weight: 700;
            src: url("{{ public_path('fonts/PlaypenSans-VariableFont_wght.ttf') }}") format("truetype");
        }

        @page {
            margin: 9mm;
        }

        body {
            font-family: "Playpen Sans", cursive;
            margin: 0;
            direction: {{ app()->isLocale('ar') ? 'rtl' : 'ltr' }};
        }

        html[dir="rtl"] body {
            font-family: "DejaVu Sans", sans-serif;
        }

        .sheet {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .label-cell {
            width: 33.333%;
            padding: 1mm;
            vertical-align: top;
        }

        .label {
            box-sizing: border-box;
            width: 100%;
            height: 62mm;
            text-align: center;
            border: 1px dashed #A5D6A7;
            padding: 2mm;
        }

        .label-row {
            page-break-inside: avoid;
        }

        .site-name {
            font-weight: 700;
            font-size: 10px;
            margin-bottom: 1mm;
        }

        .record-type {
            color: #4b6350;
            font-size: 7px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .qr-code-wrap {
            text-align: center;
            margin: 1mm 0;
        }

        .qr-code {
            width: {{ $size === 'small' ? 23 : ($size === 'large' ? 37 : 30) }}mm;
            height: {{ $size === 'small' ? 23 : ($size === 'large' ? 37 : 30) }}mm;
        }

        .name-button {
            display: inline-block;
            max-width: 100%;
            border-radius: 999px;
            background: #E8F5E9;
            color: #1B5E20;
            font-weight: 700;
            font-size: 11px;
            padding: 1mm 2.5mm;
            overflow-wrap: break-word;
        }

        .meta {
            font-weight: 500;
            font-size: 7px;
            color: #4b6350;
            margin-top: 1mm;
        }

        .scan-instructions {
            font-size: 7px;
            line-height: 1.2;
            color: #4b6350;
            margin: 1mm 0 0;
        }
    </style>
</head>

<body>
    <table class="sheet">
        <tbody>
            @foreach (array_chunk($labels, 3) as $row)
                <tr class="label-row">
                    @foreach ($row as $label)
                        <td class="label-cell">
                            <div class="label">
                                <div class="site-name">{{ $label['siteName'] }}</div>
                                <div class="record-type">{{ $label['type'] === 'bird' ? __('Bird') : __('Cage') }}</div>
                                <div class="qr-code-wrap">
                                    <img class="qr-code" src="{{ $label['dataUri'] }}" alt="{{ __('QR Code') }}">
                                </div>
                                <div class="name-button">
                                    {{ $label['name'] ?: ($label['type'] === 'bird' ? __('Unnamed bird') : __('Unnamed cage')) }}
                                </div>
                                <div class="meta">
                                    @if ($label['ring'])
                                        {{ __('Ring') }}: {{ $label['ring'] }} ·
                                    @endif
                                    {{ __($label['species']) }}
                                </div>
                                @if ($label['birds'])
                                    <div class="meta">{{ __('Birds') }}: {{ implode(' · ', $label['birds']) }}</div>
                                @endif
                                <p class="scan-instructions">
                                    {{ __('Scan this QR code to view details or edit this record.') }}</p>
                            </div>
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
