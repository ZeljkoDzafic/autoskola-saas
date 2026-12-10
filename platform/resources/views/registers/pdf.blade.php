<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $document->title }}</title>
    <style>
        @page { margin: 22mm 12mm 14mm 12mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.5pt; color: #111; }
        .stamp { position: fixed; top: -17mm; left: 0; right: 0; text-align: center; border: 1.5px solid #b00020; color: #b00020; font-weight: bold; padding: 3px 6px; font-size: 8pt; }
        h1 { font-size: 13pt; text-align: center; margin: 4px 0 8px; text-transform: uppercase; }
        h2 { font-size: 10pt; margin: 12px 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th, td { border: 1px solid #333; padding: 3px 4px; vertical-align: top; word-wrap: break-word; }
        th { background: #eee; font-size: 8pt; }
        td.empty { height: 16px; }
        .meta td { border: 0; padding: 1px 4px; }
        .meta td:first-child { width: 28%; font-weight: bold; }
        .foot { position: fixed; bottom: -10mm; left: 0; right: 0; text-align: right; font-size: 7pt; color: #555; }
        .note { font-size: 7.5pt; color: #444; margin-top: 8px; }
    </style>
</head>
<body>
    <div class="stamp">{{ $document->stamp }}</div>
    <h1>{{ $document->title }}</h1>
    <table class="meta">
        @foreach ($document->header as [$label, $value])
            <tr><td>{{ $label }}</td><td>{{ $value }}</td></tr>
        @endforeach
    </table>
    @foreach ($document->sections as $section)
        @if ($section['title'] !== null) <h2>{{ $section['title'] }}</h2> @endif
        <table>
            <thead><tr>@foreach ($section['columns'] as $column) <th>{{ $column }}</th> @endforeach</tr></thead>
            <tbody>
                @forelse ($section['rows'] as $row)
                    <tr>@foreach ($row as $cell) <td>{{ $cell }}</td> @endforeach</tr>
                @empty
                    <tr><td class="empty" colspan="{{ count($section['columns']) }}"></td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach
    @foreach ($document->notes as $note) <p class="note">{{ $note }}</p> @endforeach
    <div class="foot">{{ config('app.name') }} · {{ config('app.domain') }}</div>
</body>
</html>
