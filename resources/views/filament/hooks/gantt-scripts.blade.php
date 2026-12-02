{{--
    Script seret Gantt tahap Konstruksi (gantt.blade.php). Dimuat di setiap halaman panel, bukan di dalam view Gantt:
    script di HTML yang disisipkan Livewire (mis. pindah tampilan Tabel → Gantt di halaman Planning) tidak dijalankan
    browser, sehingga ganttDraw/ganttDrag tidak terdefinisi dan baris tidak bisa diseret.
--}}
<script>
    window.ganttDates = {
        months: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
        at(ganttStart, index) {
            const [year, month, day] = ganttStart.split('-').map(Number);
            return new Date(Date.UTC(year, month - 1, day + index));
        },
        iso(ganttStart, index) {
            return this.at(ganttStart, index).toISOString().slice(0, 10);
        },
        label(ganttStart, index) {
            const date = this.at(ganttStart, index);
            return `${date.getUTCDate()} ${this.months[date.getUTCMonth()]}`;
        },
        range(ganttStart, from, to) {
            return `${this.label(ganttStart, from)} – ${this.label(ganttStart, to)} · ${to - from + 1} hari`;
        },
        /** Label tanggal di atas bar selama diseret. */
        badge(track) {
            let badge = track.querySelector('.sanitra-gantt-drag-label');
            if (! badge) {
                badge = document.createElement('span');
                badge.className = 'sanitra-gantt-drag-label';
                track.appendChild(badge);
            }
            return badge;
        },
    };

    /**
     * Baris daun tanpa tanggal: klik lalu seret di area jadwal untuk membuat bar (Mulai = hari pertama yang
     * diklik, Selesai = hari terakhir). Klik tanpa seret = satu hari.
     */
    window.ganttDraw = (id, ganttStart, days) => ({
        start(event) {
            if (event.button !== 0) {
                return;
            }

            const track = this.$el;
            const box = track.getBoundingClientRect();
            const dayWidth = parseFloat(getComputedStyle(track).getPropertyValue('--gantt-day')) || 34;
            const indexAt = (clientX) => Math.max(0, Math.min(days - 1, Math.floor((clientX - box.left) / dayWidth)));
            const first = indexAt(event.clientX);
            let last = first;
            const ghost = document.createElement('span');
            ghost.className = 'sanitra-gantt-bar is-plan is-ghost';
            track.appendChild(ghost);
            const badge = window.ganttDates.badge(track);
            const paint = () => {
                const from = Math.min(first, last);
                const to = Math.max(first, last);
                ghost.style.left = `calc(${from} * var(--gantt-day))`;
                ghost.style.width = `calc(${to - from + 1} * var(--gantt-day))`;
                badge.style.left = `calc(${from} * var(--gantt-day))`;
                badge.textContent = window.ganttDates.range(ganttStart, from, to);
            };
            paint();
            event.preventDefault();

            const move = (moveEvent) => { last = indexAt(moveEvent.clientX); paint(); };
            const up = () => {
                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', up);
                this.$wire.updateStageDates(id, window.ganttDates.iso(ganttStart, Math.min(first, last)), window.ganttDates.iso(ganttStart, Math.max(first, last)));
            };

            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', up);
        },
    });

    /**
     * Seret bar daun: badan bar = geser mulai dan selesai, ujung kiri = ubah mulai, ujung kanan = ubah selesai.
     * Satuan hari, durasi minimal satu hari, tidak keluar dari periode. Disimpan sekali saat dilepas (paket 08 §8.4).
     */
    window.ganttDrag = (id, offset, length, days, ganttStart) => ({
        start(event) {
            if (event.button !== 0) {
                return;
            }

            const bar = this.$el;
            const track = bar.parentElement;
            const mode = event.target.dataset.handle ?? 'move';
            const dayWidth = () => parseFloat(getComputedStyle(bar).getPropertyValue('--gantt-day')) || 34;
            const startX = event.clientX;
            const badge = window.ganttDates.badge(track);
            let delta = 0;
            event.preventDefault();
            bar.classList.add('is-dragging');

            const paint = () => {
                let from = offset;
                let to = offset + length - 1;
                if (mode === 'move') {
                    delta = Math.max(-offset, Math.min(days - offset - length, delta));
                    from += delta;
                    to += delta;
                } else if (mode === 'start') {
                    delta = Math.max(-offset, Math.min(length - 1, delta));
                    from += delta;
                } else {
                    delta = Math.max(1 - length, Math.min(days - offset - length, delta));
                    to += delta;
                }
                bar.style.left = `calc(${from} * var(--gantt-day))`;
                bar.style.width = `calc(${to - from + 1} * var(--gantt-day))`;
                badge.style.left = `calc(${from} * var(--gantt-day))`;
                badge.textContent = window.ganttDates.range(ganttStart, from, to);
            };
            paint();

            const startY = event.clientY;
            const canReorder = mode === 'move' && !! bar.closest('.sanitra-gantt-row')?.dataset.parent;
            let reordering = false;
            // Gerak vertikal pada badan bar memindah urutan baris; gerak horizontal mengubah tanggal.
            const move = (moveEvent) => {
                if (reordering) {
                    return;
                }
                if (canReorder && Math.abs(moveEvent.clientY - startY) >= 8 && Math.abs(moveEvent.clientY - startY) > Math.abs(moveEvent.clientX - startX)) {
                    reordering = true;
                    window.removeEventListener('pointermove', move);
                    window.removeEventListener('pointerup', up);
                    bar.classList.remove('is-dragging');
                    badge.remove();
                    bar.style.left = `calc(${offset} * var(--gantt-day))`;
                    bar.style.width = `calc(${length} * var(--gantt-day))`;
                    window.ganttReorder({ button: 0, clientX: startX, clientY: startY, target: bar }, this.$wire);
                    return;
                }
                delta = Math.round((moveEvent.clientX - startX) / dayWidth());
                paint();
            };

            const up = () => {
                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', up);
                bar.classList.remove('is-dragging');
                if (delta !== 0) {
                    this.$wire.moveStage(id, delta, mode);
                    return;
                }
                badge.remove();
                bar.style.left = `calc(${offset} * var(--gantt-day))`;
                bar.style.width = `calc(${length} * var(--gantt-day))`;
            };

            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', up);
        },
    });

    /**
     * Pindah urutan sub-pekerjaan dengan seret ke atas/bawah. Dipakai dari nama pekerjaan dan dari bar Gantt
     * (gerak vertikal). Hanya antar saudara satu tahap; hasil disimpan sekali saat dilepas lewat reorderSubStage.
     * Mengembalikan true bila seret urutan dimulai; klik biasa pada nama tetap memilih baris.
     */
    window.ganttReorder = (event, wire, waitForMove = false, onStart = null) => {
        if (event.button !== 0) {
            return false;
        }

        const row = event.currentTarget?.closest?.('.sanitra-gantt-row') ?? event.target.closest('.sanitra-gantt-row');
        const parent = row?.dataset.parent;
        if (! row || ! parent) {
            return false;
        }

        const startX = event.clientX;
        const startY = event.clientY;
        const siblings = () => [...row.parentElement.querySelectorAll(`:scope > .sanitra-gantt-row[data-parent="${parent}"]`)]
            .filter((sibling) => sibling.offsetParent !== null);
        let active = false;
        let target = null;
        let placement = 'after';

        const clear = () => siblings().forEach((sibling) => sibling.classList.remove('is-drop-before', 'is-drop-after'));
        const begin = () => {
            active = true;
            row.classList.add('is-reordering');
            document.body.classList.add('sanitra-gantt-reordering');
            onStart?.();
        };
        const move = (moveEvent) => {
            const dy = moveEvent.clientY - startY;
            if (! active) {
                if (Math.abs(dy) < 6 || Math.abs(dy) < Math.abs(moveEvent.clientX - startX)) {
                    return;
                }
                begin();
            }

            row.style.transform = `translateY(${dy}px)`;
            clear();
            target = null;
            const others = siblings().filter((sibling) => sibling !== row);
            const pointer = moveEvent.clientY;
            for (const sibling of others) {
                const box = sibling.getBoundingClientRect();
                if (pointer < box.top + box.height / 2) {
                    target = sibling;
                    placement = 'before';
                    break;
                }
                target = sibling;
                placement = 'after';
            }
            target?.classList.add(placement === 'before' ? 'is-drop-before' : 'is-drop-after');
        };
        const up = () => {
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', up);
            window.removeEventListener('pointercancel', up);
            if (! active) {
                return;
            }

            const dropAt = target;
            const dropPlacement = placement;
            clear();
            row.classList.remove('is-reordering');
            row.style.transform = '';
            document.body.classList.remove('sanitra-gantt-reordering');
            // Hanya kirim bila posisinya benar-benar berubah (bukan dilepas di tempat semula).
            const index = siblings().indexOf(row);
            const targetIndex = dropAt ? siblings().indexOf(dropAt) : -1;
            const unchanged = targetIndex === -1 || (dropPlacement === 'before' ? targetIndex === index + 1 : targetIndex === index - 1);
            if (! unchanged) {
                wire.reorderSubStage(Number(row.dataset.id), Number(dropAt.dataset.id), dropPlacement);
            }
        };

        window.addEventListener('pointermove', move);
        window.addEventListener('pointerup', up);
        window.addEventListener('pointercancel', up);
        if (! waitForMove) {
            begin();
        }

        return true;
    };
</script>
