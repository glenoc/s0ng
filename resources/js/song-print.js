import { findCapo, formatCapoLine, transposeChordLine } from './transposition.mjs';

const printSongs = Array.from(document.querySelectorAll('.print-song')).map(function (song) {
    const settings = song.querySelector('.print-song-settings');
    const originalCapoLine = settings.dataset.originalCapo;
    const originalCapo = findCapo(originalCapoLine ? [originalCapoLine] : []).fret;
    const capo = settings.dataset.capo === '' ? originalCapo : Number(settings.dataset.capo);
    const shift = Number(settings.dataset.semitones) + originalCapo - capo;
    const capoDisplay = song.querySelector('.print-capo');

    if (originalCapoLine) {
        capoDisplay.textContent = formatCapoLine(originalCapoLine, capo);
    } else if (capo > 0) {
        capoDisplay.textContent = 'Capo: ' + capo;
    } else {
        capoDisplay.textContent = '';
    }
    capoDisplay.hidden = !originalCapoLine && capo === 0;

    const lines = song.querySelector('.print-lines');
    const originalLines = Array.from(lines.children);
    originalLines.forEach(function (line) {
        if (line.classList.contains('print-chord')) {
            line.textContent = transposeChordLine(line.dataset.original, shift) + '\u200B';
        }
    });

    return { song, lines, originalLines };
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
