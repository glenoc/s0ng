<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.print_all_songs') }} - S0ng</title>
    <style>
        @page { size: A4; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #000; background: #e8e8e8; font-family: sans-serif; }
        .print-controls { max-width: 210mm; margin: 1rem auto; padding: 0 1rem; }
        .print-controls button, .print-controls a { font: inherit; margin-right: 1rem; }
        .print-song { width: 190mm; margin: 0 auto 10mm; background: #fff; }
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
            <article class="print-song">
                <h1>{{ $song->name }}</h1>
                <h2>{{ $song->artist->name ?? '' }}</h2>
                <div class="print-lines">@foreach ($song->lines() as $line)<span @class(['print-line', 'print-chord' => $line->isChord]) data-blank="{{ trim($line->text) === '' ? 'true' : 'false' }}">{{ $line->text }}&#8203;</span>@endforeach</div>
            </article>
        @endforeach
    </main>
    <script>
        const printSongs = Array.from(document.querySelectorAll('.print-song')).map(function (song) {
            const lines = song.querySelector('.print-lines');
            return { song, lines, originalLines: Array.from(lines.children) };
        });

        function fitSongs() {
            const pageHeight = 277 * 96 / 25.4 - 2;
            printSongs.forEach(function (printSong) {
                const { song, lines, originalLines } = printSong;
                const style = window.getComputedStyle(song);
                const padding = parseFloat(style.paddingTop) + parseFloat(style.paddingBottom);

                function fitsSingleColumn(size) {
                    lines.style.fontSize = size + 'px';
                    return song.scrollHeight - padding <= pageHeight;
                }

                lines.replaceChildren(...originalLines);
                lines.classList.remove('print-columns');
                if (fitsSingleColumn(9)) {
                    let min = 9;
                    let max = 15;
                    for (let i = 0; i < 7; i += 1) {
                        const size = (min + max) / 2;
                        if (fitsSingleColumn(size)) {
                            min = size;
                        } else {
                            max = size;
                        }
                    }
                    lines.style.fontSize = min + 'px';
                    return;
                }

                const gaps = originalLines
                    .map((line, index) => line.dataset.blank === 'true' ? index : -1)
                    .filter(index => index > 0 && index < originalLines.length - 1);
                if (!gaps.length) {
                    lines.style.fontSize = '9px';
                    return;
                }

                lines.classList.add('print-columns');
                const left = document.createElement('div');
                const right = document.createElement('div');
                left.className = 'print-column';
                right.className = 'print-column';
                lines.replaceChildren(left, right);

                function setColumns(gap) {
                    left.replaceChildren(...originalLines.slice(0, gap));
                    right.replaceChildren(...originalLines.slice(gap + 1));
                }

                function fitColumns(size) {
                    lines.style.fontSize = size + 'px';
                    let bestGap = gaps[0];
                    let bestHeight = Infinity;
                    gaps.forEach(function (gap) {
                        setColumns(gap);
                        const height = Math.max(left.scrollHeight, right.scrollHeight);
                        if (height < bestHeight) {
                            bestHeight = height;
                            bestGap = gap;
                        }
                    });
                    setColumns(bestGap);
                    return song.scrollHeight - padding <= pageHeight;
                }

                let min = 9;
                let max = 15;
                for (let i = 0; i < 7; i += 1) {
                    const size = (min + max) / 2;
                    if (fitColumns(size)) {
                        min = size;
                    } else {
                        max = size;
                    }
                }
                fitColumns(min);
            });
        }
        fitSongs();
        window.addEventListener('beforeprint', fitSongs);
        document.getElementById('print-songs').addEventListener('click', function () {
            fitSongs();
            window.print();
        });
    </script>
</body>
</html>
