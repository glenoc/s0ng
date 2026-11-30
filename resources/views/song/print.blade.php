<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.print_all_songs') }} - S0ng</title>
    @vite('resources/js/song-print.js')
    <style>
        @page { size: A4; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #000; background: #e8e8e8; font-family: sans-serif; }
        .print-controls { max-width: 210mm; margin: 1rem auto; padding: 0 1rem; }
        .print-controls button, .print-controls a { font: inherit; margin-right: 1rem; }
        .print-song { width: 190mm; margin: 0 auto 10mm; background: #fff; }
        .print-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 4mm; }
        .print-titles { min-width: 0; }
        .print-capo { flex: 0 0 auto; margin-left: auto; padding-left: 3mm; text-align: right; white-space: nowrap; font-size: 12px; font-weight: bold; }
        .print-song h1 { margin: 0 0 2mm; font-size: 18px; line-height: 1.15; overflow-wrap: anywhere; }
        .print-song h2 { margin: 0 0 3mm; font-size: 14px; line-height: 1.15; overflow-wrap: anywhere; }
        .print-lines { font: 15px/1.15 monospace; white-space: pre-wrap; overflow-wrap: anywhere; }
        .print-line { display: block; }
        .print-chord { font-weight: bold; }
        .print-columns { display: flex; align-items: flex-start; gap: 8mm; }
        .print-column { width: calc(50% - 4mm); min-width: 0; }
        @media screen {
            .print-song { padding: 10mm; width: 210mm; }
        }
        @media print {
            body { background: #fff; }
            .print-controls { display: none; }
            .print-song { margin: 0; break-before: page; page-break-before: always; }
            .print-song:first-child { break-before: auto; page-break-before: auto; }
        }
    </style>
</head>
<body>
    <div class="print-controls">
        <h1>{{ __('ui.print_all_songs') }}</h1>
        <p>{{ __('ui.print_songs_help') }}</p>
        <button type="button" id="print-songs">{{ __('ui.print') }}</button>
        <a href="{{ route('song.index') }}">{{ __('ui.back_to_songs') }}</a>
    </div>
    <main>
        @foreach ($songs as $song)
            @php($transposition = $transpositions->get($song->id))
            <article class="print-song">
                @php($lines = $song->lines())
                @php($capo = collect($lines)->firstWhere('isCapo'))
                <div class="print-song-settings" hidden
                    data-semitones="{{ $transposition->semitones ?? 0 }}"
                    data-capo="{{ $transposition->capo ?? '' }}"
                    data-original-capo="{{ $capo ? trim($capo->text) : '' }}"></div>
                <header class="print-header">
                    <div class="print-titles">
                        <h1>{{ $song->name }}</h1>
                        <h2>{{ $song->artist->name ?? '' }}</h2>
                    </div>
                    <div class="print-capo" @if (!$capo) hidden @endif>{{ $capo ? trim($capo->text) : '' }}</div>
                </header>
                <div class="print-lines">@foreach ($lines as $line)@unless ($line->isCapo)<span @class(['print-line', 'print-chord' => $line->isChord]) data-blank="{{ trim($line->text) === '' ? 'true' : 'false' }}" data-original="{{ $line->text }}">{{ $line->text }}&#8203;</span>@endunless @endforeach</div>
            </article>
        @endforeach
    </main>
</body>
</html>
