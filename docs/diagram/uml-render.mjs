// Menggambar ulang flowchart Mermaid di activity.md dan use-case.md ke gaya UML dokumen lama (Berkas/UML/Arsip, November 2026):
// activity diagram dengan swimlane per pelaku dan garis siku, use case dengan aktor orang-orangan dan elips.
// Dipakai build-pdf.mjs saja; Markdown di repo tetap Mermaid supaya terbaca di GitHub dan VS Code.
// Hanya sintaks Mermaid yang dipakai di folder ini yang didukung: node id + bentuk ([..]) [..] [[..]] {..} ((..)),
// panah -->, -- label -->, ---, dan -. label .->.

const FONT = 11;
const CHAR = FONT * 0.56;
const LINE = 14;

/** Warna garis per role (sama dengan legenda PDF). */
const ROLE_COLORS = {
    Marketing: '#2563eb',
    Finance: '#16a34a',
    Teknis: '#ea580c',
    PPIC: '#7c3aed',
    Operator: '#0d9488',
    Supervisor: '#0891b2',
    'Super Admin': '#dc2626',
    Admin: '#c026d3',
    Klien: '#ca8a04',
    Sistem: '#64748b',
    Penjadwal: '#64748b',
};

function roleColor(name) {
    const hit = Object.keys(ROLE_COLORS)
        .map((role) => [role, name.indexOf(role)])
        .filter(([, at]) => at >= 0)
        .sort((a, b) => a[1] - b[1] || b[0].length - a[0].length)[0];
    return hit ? ROLE_COLORS[hit[0]] : '#475569';
}

const escapeXml = (text) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

/** Pecah label ke baris: <br/> dipertahankan, baris panjang dibungkus per kata. */
function wrap(text, maxChars) {
    const lines = [];
    for (const part of text.split(/<br\s*\/?>/i)) {
        let line = '';
        for (const word of part.trim().split(/\s+/)) {
            if (line && (line + ' ' + word).length > maxChars) {
                lines.push(line);
                line = word;
            } else {
                line = line ? line + ' ' + word : word;
            }
        }
        if (line) {
            lines.push(line);
        }
    }
    return lines.length ? lines : [''];
}

function textBlock(lines, x, centerY, { size = FONT, weight = 'normal', color = '#111827', anchor = 'middle', italicFirst = false } = {}) {
    const top = centerY - ((lines.length - 1) * LINE) / 2;
    const spans = lines.map((line, index) => {
        const style = italicFirst && index === 0 ? ' font-style="italic" fill="#64748b"' : '';
        return `<tspan x="${x}" y="${(top + index * LINE).toFixed(1)}"${style}>${escapeXml(line)}</tspan>`;
    }).join('');
    return `<text font-size="${size}" font-weight="${weight}" fill="${color}" text-anchor="${anchor}" dominant-baseline="central">${spans}</text>`;
}

// ---------------------------------------------------------------------------------------------------------------------
// Parser
// ---------------------------------------------------------------------------------------------------------------------

const OPENERS = [['([', '])', 'stadium'], ['[[', ']]', 'subroutine'], ['((', '))', 'circle'], ['[', ']', 'rect'], ['{', '}', 'decision'], ['(', ')', 'round']];
const EDGES = [
    [/^-\.\s*([^.]+?)\s*\.->\s*/, 'dotted'],
    [/^-\.->\s*/, 'dotted'],
    [/^-->\|([^|]+)\|\s*/, 'arrow'],
    [/^--\s+(.+?)\s+-->\s*/, 'arrow'],
    [/^-->\s*/, 'arrow'],
    [/^---\s*/, 'line'],
];

/**
 * @return {{ nodes: Map<string, {id: string, shape: string, text: string, order: number, group: string|null}>,
 *            edges: Array<{from: string, to: string, label: string, kind: string}>, groups: Map<string, string> }}
 */
export function parseFlowchart(source) {
    const nodes = new Map();
    const edges = [];
    const groups = new Map();
    let group = null;

    const readNode = (line, at) => {
        const idMatch = /^([A-Za-z][\w]*)/.exec(line.slice(at));
        if (!idMatch) {
            return null;
        }
        const id = idMatch[1];
        let pos = at + id.length;
        for (const [open, close, shape] of OPENERS) {
            if (!line.startsWith(open, pos)) {
                continue;
            }
            pos += open.length;
            let text;
            if (line[pos] === '"') {
                const end = line.indexOf('"', pos + 1);
                text = line.slice(pos + 1, end);
                pos = end + 1;
                pos = line.indexOf(close, pos) + close.length;
            } else {
                const end = line.indexOf(close, pos);
                text = line.slice(pos, end);
                pos = end + close.length;
            }
            const existing = nodes.get(id);
            if (!existing) {
                nodes.set(id, { id, shape, text, order: nodes.size, group });
            } else if (existing.placeholder) {
                Object.assign(existing, { shape, text, placeholder: false, group: group ?? existing.group });
            }
            return { id, pos };
        }
        if (!nodes.has(id)) {
            nodes.set(id, { id, shape: 'rect', text: id, order: nodes.size, group, placeholder: true });
        }
        return { id, pos };
    };

    for (const raw of source.split('\n')) {
        const line = raw.trim();
        if (!line || /^(flowchart|graph|classDef|class |style |%%|direction)/.test(line)) {
            continue;
        }
        const subgraph = /^subgraph\s+([\w]+)(?:\[(.+)\])?/.exec(line);
        if (subgraph) {
            group = subgraph[1];
            groups.set(group, subgraph[2] ?? subgraph[1]);
            continue;
        }
        if (line === 'end') {
            group = null;
            continue;
        }
        let pos = 0;
        let previous = null;
        let pending = null;
        while (pos < line.length) {
            const node = readNode(line, pos);
            if (!node) {
                break;
            }
            if (previous && pending) {
                edges.push({ from: previous, to: node.id, label: pending.label, kind: pending.kind });
            }
            previous = node.id;
            pos = node.pos;
            while (line[pos] === ' ') {
                pos++;
            }
            pending = null;
            for (const [pattern, kind] of EDGES) {
                const match = pattern.exec(line.slice(pos));
                if (match) {
                    pending = { label: (match[1] ?? '').trim(), kind };
                    pos += match[0].length;
                    break;
                }
            }
            if (!pending) {
                break;
            }
        }
    }
    return { nodes, edges, groups };
}

// ---------------------------------------------------------------------------------------------------------------------
// Activity diagram (swimlane)
// ---------------------------------------------------------------------------------------------------------------------

const SLOT_W = 176;
const NODE_W = 152;
const LANE_PAD = 16;
const ROW_GAP = 30;
const HEAD_H = 30;
const MAX_SLOTS = 3;

function splitLane(text) {
    const match = /^\[([^\]]+)\]\s*/.exec(text);
    if (!match) {
        return { lane: null, note: null, text };
    }
    const raw = match[1].trim();
    let lane = raw.split(',')[0].replace(/\s*\d{1,2}:\d{2}/g, '').replace(/\s*\/\s*/g, ' / ').trim();
    if (/Penjadwal/.test(lane) || lane === 'Sistem') {
        lane = 'Sistem';
    }
    const note = raw.replace(/\s+/g, '') === lane.replace(/\s+/g, '') || (lane === 'Sistem' && raw === 'Sistem') ? null : raw;
    return { lane, note, text: text.slice(match[0].length) };
}

export function renderActivity(source) {
    const { nodes, edges } = parseFlowchart(source);
    const list = [...nodes.values()];
    const byId = (id) => nodes.get(id);

    for (const node of list) {
        const parts = splitLane(node.text);
        node.lane = parts.lane;
        node.note = parts.note;
        node.label = parts.text;
        node.terminal = node.shape === 'stadium' && /^(Mulai|Selesai)$/.test(node.label.trim());
    }

    // Node tanpa pelaku ikut kolom pendahulunya (atau penerusnya bila tidak ada pendahulu).
    for (let pass = 0; pass < 6; pass++) {
        for (const node of list) {
            if (node.lane) {
                continue;
            }
            const incoming = edges.find((edge) => edge.to === node.id && byId(edge.from).lane);
            const outgoing = edges.find((edge) => edge.from === node.id && byId(edge.to).lane);
            node.lane = incoming ? byId(incoming.from).lane : (pass >= 2 && outgoing ? byId(outgoing.to).lane : null);
        }
    }
    for (const node of list) {
        node.lane ??= 'Sistem';
    }
    const usesScheduler = list.some((node) => node.note && /Penjadwal/.test(node.note));
    const lanes = [];
    for (const node of list) {
        if (!lanes.includes(node.lane)) {
            lanes.push(node.lane);
        }
    }

    // Panah balik (loop): target masih di tumpukan DFS.
    const outgoing = new Map(list.map((node) => [node.id, edges.filter((edge) => edge.from === node.id)]));
    const state = new Map();
    const visit = (id) => {
        state.set(id, 'active');
        for (const edge of outgoing.get(id)) {
            const next = state.get(edge.to);
            if (next === 'active') {
                edge.back = true;
            } else if (!next) {
                visit(edge.to);
            }
        }
        state.set(id, 'done');
    };
    for (const node of list) {
        if (!state.has(node.id) && !edges.some((edge) => edge.to === node.id)) {
            visit(node.id);
        }
    }
    for (const node of list) {
        if (!state.has(node.id)) {
            visit(node.id);
        }
    }

    // Baris: urutan topologis panah maju; bentrok kolom dipindah ke slot kosong atau baris berikutnya.
    const forward = edges.filter((edge) => !edge.back);
    const indegree = new Map(list.map((node) => [node.id, forward.filter((edge) => edge.to === node.id).length]));
    const ready = list.filter((node) => indegree.get(node.id) === 0);
    const occupied = new Set();
    const order = [];
    while (ready.length) {
        ready.sort((a, b) => a.order - b.order);
        const node = ready.shift();
        order.push(node);
        for (const edge of forward.filter((item) => item.from === node.id)) {
            indegree.set(edge.to, indegree.get(edge.to) - 1);
            if (indegree.get(edge.to) === 0) {
                ready.push(byId(edge.to));
            }
        }
    }
    for (const node of order) {
        const preds = forward.filter((edge) => edge.to === node.id).map((edge) => byId(edge.from));
        const minRow = preds.length ? Math.max(...preds.map((pred) => pred.row + 1)) : 0;
        const sameLane = preds.find((pred) => pred.lane === node.lane);
        const preferred = sameLane ? sameLane.slot : 0;
        const slots = [preferred, ...[0, 1, 2].filter((slot) => slot !== preferred)];
        for (let row = minRow; node.row === undefined; row++) {
            const slot = slots.find((candidate) => !occupied.has(`${node.lane}|${candidate}|${row}`));
            if (slot !== undefined && slot < MAX_SLOTS) {
                node.row = row;
                node.slot = slot;
                occupied.add(`${node.lane}|${slot}|${row}`);
            }
        }
    }

    // Ukuran node.
    for (const node of list) {
        const maxChars = node.shape === 'decision' ? 22 : 27;
        node.lines = node.terminal ? [] : wrap(node.label, maxChars);
        if (node.note) {
            node.lines.unshift(node.note);
        }
        if (node.terminal) {
            node.w = 22;
            node.h = 22;
        } else if (node.shape === 'decision') {
            node.w = NODE_W + 14;
            node.h = node.lines.length * LINE + 34;
        } else {
            node.w = NODE_W;
            node.h = node.lines.length * LINE + 14;
        }
    }

    const laneSlots = lanes.map((lane) => Math.max(1, ...list.filter((node) => node.lane === lane).map((node) => node.slot + 1)));
    const laneX = [];
    let cursor = 0;
    for (let index = 0; index < lanes.length; index++) {
        laneX.push(cursor);
        cursor += laneSlots[index] * SLOT_W + LANE_PAD * 2;
    }
    const width = cursor;
    const rowCount = Math.max(...list.map((node) => node.row)) + 1;
    const rowH = Array.from({ length: rowCount }, (_, row) => Math.max(20, ...list.filter((node) => node.row === row).map((node) => node.h)));
    const rowY = [];
    let y = HEAD_H + 22;
    for (const height of rowH) {
        rowY.push(y);
        y += height + ROW_GAP;
    }
    const height = y - ROW_GAP + 26;

    for (const node of list) {
        const lane = lanes.indexOf(node.lane);
        node.x = laneX[lane] + LANE_PAD + node.slot * SLOT_W + SLOT_W / 2;
        node.y = rowY[node.row] + rowH[node.row] / 2;
        node.top = node.y - node.h / 2;
        node.bottom = node.y + node.h / 2;
        node.laneIndex = lane;
    }
    const columnBusy = (node, fromRow, toRow) => list.some((other) => other !== node && other.lane === node.lane && other.slot === node.slot && other.row > fromRow && other.row < toRow);
    const rowBusy = (row, x1, x2, except) => list.some((other) => !except.includes(other) && other.row === row && other.x > Math.min(x1, x2) && other.x < Math.max(x1, x2));

    const parts = [];
    // Kolom swimlane.
    lanes.forEach((lane, index) => {
        const x = laneX[index];
        const w = laneSlots[index] * SLOT_W + LANE_PAD * 2;
        const title = lane === 'Sistem' && usesScheduler ? 'Sistem / Penjadwal' : lane;
        parts.push(`<rect x="${x}" y="0" width="${w}" height="${height}" fill="${index % 2 ? '#f8f8f8' : '#ffffff'}" stroke="#c7ccd3" stroke-width="1"/>`);
        parts.push(`<rect x="${x}" y="0" width="${w}" height="${HEAD_H}" fill="#e5eaf1" stroke="#c7ccd3" stroke-width="1"/>`);
        parts.push(`<rect x="${x}" y="${HEAD_H - 3}" width="${w}" height="3" fill="${roleColor(title)}"/>`);
        parts.push(textBlock([title], x + w / 2, HEAD_H / 2 - 1, { weight: 'bold', size: 11.5 }));
    });

    // Panah.
    const backColor = '#a16207';
    const gutters = new Map();
    const edgeParts = [];
    const labelParts = [];
    const label = (text, x, yPos, anchor = 'start', color = '#111827') => {
        if (!text) {
            return;
        }
        const w = text.length * 6 + 6;
        let left = anchor === 'middle' ? x - w / 2 : (anchor === 'end' ? x - w : x);
        left = Math.max(2, Math.min(left, width - w - 2));
        anchor = 'start';
        labelParts.push(`<rect x="${left}" y="${yPos - 7}" width="${w}" height="14" fill="#ffffff" opacity=".92"/>`);
        labelParts.push(`<text x="${left + 3}" y="${yPos}" font-size="10" font-weight="bold" fill="${color}" dominant-baseline="central">${escapeXml(text)}</text>`);
    };
    for (const edge of edges) {
        const a = byId(edge.from);
        const b = byId(edge.to);
        if (edge.back) {
            const right = a.x >= b.x ? a : b;
            const gutterKey = `${right.laneIndex}|${right.slot}`;
            const used = gutters.get(gutterKey) ?? 0;
            gutters.set(gutterKey, used + 1);
            const gx = right.x + SLOT_W / 2 - 3 - used * 5;
            const ax = a.x + a.w / 2;
            const bx = b.x + b.w / 2;
            edgeParts.push(`<path d="M${ax},${a.y} H${gx} V${b.y} H${bx + 2}" fill="none" stroke="${backColor}" stroke-width="1.2" marker-end="url(#arrow-back)"/>`);
            label(edge.label, gx, rowY[a.row] - ROW_GAP / 2, 'middle', backColor);
            continue;
        }
        const startY = a.bottom;
        const endY = b.top;
        if (Math.abs(a.x - b.x) < 1 && columnBusy(a, a.row, b.row)) {
            // Lurus ke bawah akan menembus node di antaranya: memutar lewat celah kanan slot.
            const gutterKey = `${a.laneIndex}|${a.slot}`;
            const used = gutters.get(gutterKey) ?? 0;
            gutters.set(gutterKey, used + 1);
            const gx = a.x + SLOT_W / 2 - 3 - used * 5;
            const turnY = rowY[b.row] - ROW_GAP / 2;
            edgeParts.push(`<path d="M${a.x + a.w / 2},${a.y} H${gx} V${turnY} H${b.x} V${endY - 2}" fill="none" stroke="#1f2937" stroke-width="1.1" marker-end="url(#arrow)"/>`);
            label(edge.label, a.x + a.w / 2 + 2, a.y - 9);
            continue;
        }
        if (Math.abs(a.x - b.x) < 1) {
            edgeParts.push(`<path d="M${a.x},${startY} V${endY - 2}" fill="none" stroke="#1f2937" stroke-width="1.1" marker-end="url(#arrow)"/>`);
            label(edge.label, a.x + 5, startY + 9);
            continue;
        }
        const towardRight = b.x > a.x;
        const sideX = a.x + (towardRight ? a.w / 2 : -a.w / 2);
        if (a.shape === 'decision' && !rowBusy(a.row, sideX, b.x, [a, b]) && !columnBusy(b, a.row - 1, b.row)) {
            edgeParts.push(`<path d="M${sideX},${a.y} H${b.x} V${endY - 2}" fill="none" stroke="#1f2937" stroke-width="1.1" marker-end="url(#arrow)"/>`);
            label(edge.label, b.x + 5, endY - 9);
            continue;
        }
        const belowA = rowY[a.row] + rowH[a.row] + ROW_GAP / 2;
        const aboveB = rowY[b.row] - ROW_GAP / 2;
        const turnY = columnBusy(b, a.row, b.row) && !columnBusy(a, a.row, b.row) ? aboveB : belowA;
        edgeParts.push(`<path d="M${a.x},${startY} V${turnY} H${b.x} V${endY - 2}" fill="none" stroke="#1f2937" stroke-width="1.1" marker-end="url(#arrow)"/>`);
        label(edge.label, b.x + 5, Math.max(turnY + 9, endY - 9));
    }
    parts.push(...edgeParts);

    // Node.
    for (const node of list) {
        const { x, y: cy, w, h } = node;
        if (node.terminal) {
            const isStart = node.label.trim() === 'Mulai';
            parts.push(isStart
                ? `<circle cx="${x}" cy="${cy}" r="9" fill="#111827"/>`
                : `<circle cx="${x}" cy="${cy}" r="10" fill="#ffffff" stroke="#111827" stroke-width="1.6"/><circle cx="${x}" cy="${cy}" r="6" fill="#111827"/>`);
            continue;
        }
        if (node.shape === 'decision') {
            parts.push(`<polygon points="${x},${cy - h / 2} ${x + w / 2},${cy} ${x},${cy + h / 2} ${x - w / 2},${cy}" fill="#fdf3c7" stroke="#d6b656" stroke-width="1.1"/>`);
            parts.push(textBlock(node.lines, x, cy, { size: 10, italicFirst: Boolean(node.note) }));
            continue;
        }
        if (node.shape === 'stadium') {
            parts.push(`<rect x="${x - w / 2}" y="${cy - h / 2}" width="${w}" height="${h}" rx="${Math.min(h / 2, 16)}" fill="#24395e" stroke="#24395e"/>`);
            parts.push(textBlock(node.lines, x, cy, { color: '#ffffff', weight: 'bold', size: 10.5 }));
            continue;
        }
        parts.push(`<rect x="${x - w / 2}" y="${cy - h / 2}" width="${w}" height="${h}" rx="5" fill="#ffffff" stroke="#8a929c" stroke-width="1"/>`);
        if (node.shape === 'subroutine') {
            parts.push(`<path d="M${x - w / 2 + 7},${cy - h / 2} V${cy + h / 2} M${x + w / 2 - 7},${cy - h / 2} V${cy + h / 2}" stroke="#8a929c" stroke-width="1"/>`);
        }
        parts.push(textBlock(node.lines, x, cy, { size: 10.5, italicFirst: Boolean(node.note) }));
    }
    parts.push(...labelParts);

    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="-1 -1 ${width + 2} ${height + 2}" width="${width + 2}" height="${height + 2}" font-family="-apple-system, Segoe UI, Helvetica, Arial, sans-serif">
<defs><marker id="arrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" fill="#1f2937"/></marker>
<marker id="arrow-back" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" fill="${backColor}"/></marker></defs>
${parts.join('\n')}
</svg>`;
}

// ---------------------------------------------------------------------------------------------------------------------
// Use case diagram
// ---------------------------------------------------------------------------------------------------------------------

const UC_W = 214;
const RIGHT_SIDE_ACTORS = /^(Penjadwal|Klien)$/;

function stickFigure(x, y, name, color) {
    return `<g stroke="${color}" stroke-width="1.6" fill="none">
<circle cx="${x}" cy="${y - 24}" r="8" fill="#ffffff"/><path d="M${x},${y - 16} V${y + 6} M${x - 15},${y - 8} H${x + 15} M${x},${y + 6} L${x - 12},${y + 24} M${x},${y + 6} L${x + 12},${y + 24}"/></g>
${textBlock(wrap(name, 16), x, y + 38, { weight: 'bold', size: 11, color: '#111827' })}`;
}

export function renderUseCase(source) {
    const { nodes, edges, groups } = parseFlowchart(source);
    const list = [...nodes.values()];
    const actors = list.filter((node) => node.shape === 'circle');
    const cases = list.filter((node) => node.shape !== 'circle');
    const includes = edges.filter((edge) => edge.kind === 'dotted');
    const includeTargets = new Set(includes.map((edge) => edge.to));
    const primary = cases.filter((node) => !includeTargets.has(node.id));

    for (const node of cases) {
        node.lines = wrap(node.text, 32);
        node.h = Math.max(36, node.lines.length * 13 + 20);
    }

    const leftActors = actors.filter((actor) => !RIGHT_SIDE_ACTORS.test(actor.text.trim()));
    const rightActors = actors.filter((actor) => RIGHT_SIDE_ACTORS.test(actor.text.trim()));
    const actorGutter = 150;
    const boxX = actorGutter;
    const boxPad = 26;
    const col1X = boxX + boxPad + UC_W / 2;
    const hasCol2 = includes.length > 0;
    const col2X = col1X + UC_W + 90;
    const boxW = boxPad * 2 + UC_W + (hasCol2 ? UC_W + 90 : 0);
    const titleH = 34;

    let cursor = titleH + 14;
    const placed = new Set();
    for (const node of primary) {
        node.x = col1X;
        node.y = cursor + node.h / 2;
        let blockBottom = cursor + node.h;
        let targetCursor = cursor;
        for (const edge of includes.filter((item) => item.from === node.id)) {
            const target = nodes.get(edge.to);
            if (placed.has(target.id)) {
                continue;
            }
            placed.add(target.id);
            target.x = col2X;
            target.y = targetCursor + target.h / 2;
            targetCursor += target.h + 12;
            blockBottom = Math.max(blockBottom, targetCursor - 12);
        }
        cursor = blockBottom + 14;
    }
    for (const node of cases.filter((item) => item.x === undefined)) {
        node.x = col2X;
        node.y = cursor + node.h / 2;
        cursor += node.h + 14;
    }
    const boxH = cursor + 6;

    const actorLinks = (actor) => edges.filter((edge) => edge.kind === 'line' && (edge.from === actor.id || edge.to === actor.id))
        .map((edge) => nodes.get(edge.from === actor.id ? edge.to : edge.from));
    const placeActors = (group) => {
        for (const actor of group) {
            const linked = actorLinks(actor);
            actor.wantY = linked.length ? linked.reduce((sum, node) => sum + node.y, 0) / linked.length : boxH / 2;
        }
        group.sort((a, b) => a.wantY - b.wantY);
        let last = -Infinity;
        for (const actor of group) {
            actor.y = Math.max(actor.wantY, last + 92, 44);
            last = actor.y;
        }
    };
    placeActors(leftActors);
    placeActors(rightActors);
    leftActors.forEach((actor) => { actor.x = 62; });
    const rightX = boxX + boxW + 88;
    rightActors.forEach((actor) => { actor.x = rightX; });

    const width = rightActors.length ? rightX + 70 : boxX + boxW + 16;
    const height = Math.max(boxH, ...actors.map((actor) => actor.y + 60)) + 12;

    const parts = [];
    const title = groups.size ? [...groups.values()][0] : 'Aplikasi Web Sanitra';
    parts.push(`<rect x="${boxX}" y="4" width="${boxW}" height="${boxH}" rx="12" fill="#ffffff" stroke="#24395e" stroke-width="1.4"/>`);
    parts.push(textBlock([title], boxX + boxW / 2, 22, { weight: 'bold', size: 12 }));

    for (const edge of edges.filter((item) => item.kind === 'line')) {
        const actor = nodes.get(edge.from).shape === 'circle' ? nodes.get(edge.from) : nodes.get(edge.to);
        const target = actor === nodes.get(edge.from) ? nodes.get(edge.to) : nodes.get(edge.from);
        const onRight = rightActors.includes(actor);
        const ax = actor.x + (onRight ? -18 : 18);
        const tx = target.x + (onRight ? UC_W / 2 : -UC_W / 2);
        parts.push(`<line x1="${ax}" y1="${actor.y - 8}" x2="${tx}" y2="${target.y}" stroke="#4b5563" stroke-width="1"/>`);
    }
    for (const edge of includes) {
        const from = nodes.get(edge.from);
        const to = nodes.get(edge.to);
        const x1 = from.x + UC_W / 2;
        const x2 = to.x - UC_W / 2;
        parts.push(`<line x1="${x1}" y1="${from.y}" x2="${x2 - 2}" y2="${to.y}" stroke="#4b5563" stroke-width="1" stroke-dasharray="5 3" marker-end="url(#uc-arrow)"/>`);
        const mx = (x1 + x2) / 2;
        const my = (from.y + to.y) / 2;
        parts.push(`<rect x="${mx - 30}" y="${my - 8}" width="60" height="14" fill="#ffffff"/>`);
        parts.push(textBlock(['«include»'], mx, my - 1, { size: 9.5, color: '#374151' }));
    }
    for (const node of cases) {
        const isSystem = includeTargets.has(node.id);
        parts.push(`<ellipse cx="${node.x}" cy="${node.y}" rx="${UC_W / 2}" ry="${node.h / 2}" fill="${isSystem ? '#eef2f7' : '#dbe7fb'}" stroke="${isSystem ? '#94a3b8' : '#6f8fc9'}" stroke-width="1.1"${isSystem ? ' stroke-dasharray="4 3"' : ''}/>`);
        parts.push(textBlock(node.lines, node.x, node.y, { size: 10.2 }));
    }
    for (const actor of actors) {
        parts.push(stickFigure(actor.x, actor.y, actor.text.trim(), roleColor(actor.text)));
    }

    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${width} ${height}" width="${width}" height="${height}" font-family="-apple-system, Segoe UI, Helvetica, Arial, sans-serif">
<defs><marker id="uc-arrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10" fill="none" stroke="#4b5563" stroke-width="1.5"/></marker></defs>
${parts.join('\n')}
</svg>`;
}
