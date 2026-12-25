import mammoth from 'mammoth';
import type { JodohkanData } from '../src/cbt2/types/cbt2';

export interface ParsedDocQuestion {
  jenis: 1 | 2 | 3 | 4 | 5;
  soal: string;
  opsi_a: string;
  opsi_b: string;
  opsi_c: string;
  opsi_d: string;
  opsi_e: string;
  jawaban: string;
  warnings?: string[];
}

export interface DocParseResult {
  format: string;
  items: ParsedDocQuestion[];
  warnings: string[];
}

const ENTITY_MAP: Record<string, string> = {
  amp: '&',
  lt: '<',
  gt: '>',
  quot: '"',
  apos: "'",
  nbsp: ' ',
  ndash: '–',
  mdash: '—',
  rsquo: '’',
  lsquo: '‘',
  rdquo: '”',
  ldquo: '“',
  hellip: '…',
};

function decodeHtmlEntities(input: string): string {
  return input.replace(/&(#x?[0-9a-fA-F]+|[a-zA-Z]+);/g, (_m, ent: string) => {
    if (ent.startsWith('#x') || ent.startsWith('#X')) {
      const code = parseInt(ent.slice(2), 16);
      return Number.isFinite(code) ? String.fromCodePoint(code) : _m;
    }
    if (ent.startsWith('#')) {
      const code = parseInt(ent.slice(1), 10);
      return Number.isFinite(code) ? String.fromCodePoint(code) : _m;
    }
    return ENTITY_MAP[ent] ?? _m;
  });
}

function stripTagsToText(html: string): string {
  return decodeHtmlEntities(
    html
      .replace(/<br\s*\/?>/gi, '\n')
      .replace(/<\/(p|div|li|tr|h[1-6])>/gi, '\n')
      .replace(/<[^>]+>/g, ' ')
  )
    .replace(/\u00a0/g, ' ')
    .replace(/[ \t]+\n/g, '\n')
    .replace(/\n{3,}/g, '\n\n')
    .replace(/[ \t]{2,}/g, ' ')
    .trim();
}

function sanitizeImportedHtml(html: string): string {
  let out = html
    // Remove dangerous blocks completely
    .replace(/<(script|style|iframe|object|embed|svg|form|noscript)[^>]*>[\s\S]*?<\/\1>/gi, '')
    .replace(/<(script|style|iframe|object|embed|input|button|meta|link)[^>]*\/?>/gi, '')
    // Remove Word bookmark anchors like <a id="_Hlk81575268"></a>
    .replace(/<a\b[^>]*>\s*<\/a>/gi, '')
    // Strip inline event handlers
    .replace(/\s+on[a-z]+\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi, '')
    // Neutralize javascript:/vbscript: URLs
    .replace(/(href|src)\s*=\s*(?:"\s*(?:javascript|vbscript):[^"]*"|'\s*(?:javascript|vbscript):[^']*')/gi, '$1=""');

  // Filter <img src="..."> to only safe data:image/* or http(s)/relative asset paths
  out = out.replace(/<img\b([^>]*)>/gi, (_full, attrs: string) => {
    const srcMatch = attrs.match(/src\s*=\s*(?:"([^"]*)"|'([^']*)')/i);
    const src = (srcMatch?.[1] ?? srcMatch?.[2] ?? '').trim();
    const isSafe =
      /^data:image\/(?:png|jpeg|jpg|gif|webp|bmp);base64,[A-Za-z0-9+/=\s]+$/i.test(src) ||
      /^https?:\/\/[^\s"']+$/i.test(src) ||
      /^\/(?:assets|cbt2|api\/media-library)\/[^\s"']+$/i.test(src);
    if (!isSafe) return '';
    const altMatch = attrs.match(/alt\s*=\s*(?:"([^"]*)"|'([^']*)')/i);
    const alt = altMatch ? ` alt="${(altMatch[1] ?? altMatch[2] ?? '').replace(/"/g, '&quot;')}"` : '';
    return `<img src="${src.replace(/\s+/g, '')}"${alt} class="max-w-full h-auto rounded my-1" />`;
  });

  return out.trim();
}

function cleanOptionHtml(rawHtml: string): string {
  const sanitized = sanitizeImportedHtml(rawHtml);
  if (!sanitized) return '';
  const hasImageOrRichMarkup = /<(img|table|ul|ol|strong|em|b|i|u|sub|sup)\b/i.test(sanitized);
  if (!hasImageOrRichMarkup) {
    return stripTagsToText(sanitized);
  }
  // Unwrap single outer <p>...</p> if present
  const singleP = sanitized.match(/^<p(?:\s[^>]*)?>([\s\S]*)<\/p>$/i);
  if (singleP && !/<p\b/i.test(singleP[1])) {
    return singleP[1].trim();
  }
  return sanitized;
}

function cleanQuestionHtml(rawHtml: string): string {
  const sanitized = sanitizeImportedHtml(rawHtml);
  if (!sanitized) return '';
  // Check if visually empty (only empty <p></p>, whitespace, nbsp)
  const text = stripTagsToText(sanitized);
  const hasImg = /<img\b/i.test(sanitized);
  if (!text && !hasImg) return '';
  return sanitized;
}

interface ParsedCell {
  html: string;
  text: string;
  rowspan: number;
  colspan: number;
  isSpannedContinuation?: boolean;
}

function extractBalancedBlocks(html: string, tagName: string): { start: number; end: number; content: string }[] {
  const results: { start: number; end: number; content: string }[] = [];
  const openRe = new RegExp(`<${tagName}(?:\\s[^>]*)?>`, 'gi');
  const tokenRe = new RegExp(`<(\\/?)${tagName}(?:\\s[^>]*)?>`, 'gi');

  let pos = 0;
  while (pos < html.length) {
    openRe.lastIndex = pos;
    const openMatch = openRe.exec(html);
    if (!openMatch) break;
    const startIdx = openMatch.index;
    let depth = 0;
    tokenRe.lastIndex = startIdx;
    let m: RegExpExecArray | null;
    while ((m = tokenRe.exec(html)) !== null) {
      if (m[1] === '/') depth--;
      else depth++;
      if (depth === 0) {
        const endIdx = tokenRe.lastIndex;
        results.push({
          start: startIdx,
          end: endIdx,
          content: html.slice(startIdx, endIdx),
        });
        pos = endIdx;
        break;
      }
    }
    if (depth !== 0) {
      pos = openMatch.index + openMatch[0].length;
    }
  }
  return results;
}

function parseAttrNumber(attrs: string, name: string, fallback = 1): number {
  const re = new RegExp(`${name}\\s*=\\s*(?:"(\\d+)"|'(\\d+)'|(\\d+))`, 'i');
  const m = attrs.match(re);
  const raw = m?.[1] ?? m?.[2] ?? m?.[3];
  const n = raw ? Number(raw) : fallback;
  return Number.isFinite(n) && n > 0 ? n : fallback;
}

function parseTableToGrid(tableHtml: string): ParsedCell[][] {
  // Strip inner wrapper content to direct rows while avoiding nested tables interfering if any
  const rawRows = extractBalancedBlocks(tableHtml, 'tr');
  const grid: ParsedCell[][] = [];
  const occupied = new Map<string, ParsedCell>();

  rawRows.forEach((rowBlock, rIdx) => {
    const rowCells: ParsedCell[] = [];
    let colCursor = 0;

    // Extract td / th cells inside rowBlock
    const cellRe = /<(td|th)(\s[^>]*)?>([\s\S]*?)<\/\1>/gi;
    let cm: RegExpExecArray | null;
    while ((cm = cellRe.exec(rowBlock.content)) !== null) {
      while (occupied.has(`${rIdx}:${colCursor}`)) {
        rowCells[colCursor] = {
          ...occupied.get(`${rIdx}:${colCursor}`)!,
          isSpannedContinuation: true,
        };
        colCursor++;
      }

      const attrs = cm[2] || '';
      const innerHtml = cm[3] || '';
      const rowspan = parseAttrNumber(attrs, 'rowspan', 1);
      const colspan = parseAttrNumber(attrs, 'colspan', 1);
      const text = stripTagsToText(innerHtml);

      const cell: ParsedCell = {
        html: innerHtml,
        text,
        rowspan,
        colspan,
        isSpannedContinuation: false,
      };

      for (let dc = 0; dc < colspan; dc++) {
        rowCells[colCursor + dc] =
          dc === 0 ? cell : { ...cell, isSpannedContinuation: true };
        for (let dr = 1; dr < rowspan; dr++) {
          occupied.set(`${rIdx + dr}:${colCursor + dc}`, cell);
        }
      }
      colCursor += colspan;
    }

    while (occupied.has(`${rIdx}:${colCursor}`)) {
      rowCells[colCursor] = {
        ...occupied.get(`${rIdx}:${colCursor}`)!,
        isSpannedContinuation: true,
      };
      colCursor++;
    }

    if (rowCells.length > 0) {
      grid.push(rowCells);
    }
  });

  return grid;
}

function isKunciMarked(val: string): boolean {
  const cleaned = val.trim().toLowerCase();
  if (!cleaned) return false;
  if (/^(0|-|tidak|salah|no|false|n)$/i.test(cleaned)) return false;
  return /^(v|✓|✔|☑|x|1|y|ya|benar|true|kunci|\*)$/i.test(cleaned);
}

function normalizeOptionLetter(raw: string, fallbackIndex: number): string {
  const cleaned = raw.trim().toUpperCase().replace(/[^A-Z]/g, '');
  if (cleaned.length === 1 && cleaned >= 'A' && cleaned <= 'Z') return cleaned;
  return String.fromCharCode(65 + fallbackIndex);
}

function normalizeJenisValue(raw: string, fallbackJenis: 1 | 2 | 3 | 4 | 5 | null): 1 | 2 | 3 | 4 | 5 | null {
  const t = raw.trim().toLowerCase();
  if (!t) return fallbackJenis;
  if (t === '1' || t === 'pg' || t.includes('pilihan ganda biasa')) return 1;
  if (t === '2' || t.includes('kompleks') || t.includes('multi')) return 2;
  if (t === '3' || t.includes('jodoh')) return 3;
  if (t === '4' || t.includes('isian') || t.includes('singkat')) return 4;
  if (t === '5' || t.includes('urai') || t.includes('esai') || t.includes('essay')) return 5;
  return fallbackJenis;
}

function parseTableQuestions(tableHtml: string, contextBeforeHtml: string): {
  formatTag: string | null;
  items: ParsedDocQuestion[];
  warnings: string[];
} {
  const grid = parseTableToGrid(tableHtml);
  if (grid.length < 2) return { formatTag: null, items: [], warnings: [] };

  const header0 = grid[0].map((c) => c.text.toUpperCase());
  const header1 = (grid[1] || []).map((c) => c.text.toUpperCase());
  const joinedH0 = header0.join(' | ');
  const joinedH1 = header1.join(' | ');

  const warnings: string[] = [];
  const items: ParsedDocQuestion[] = [];

  // Infer section heading hint from context before table
  const ctxText = stripTagsToText(contextBeforeHtml.slice(-600)).toLowerCase();
  let sectionHint: 1 | 2 | 3 | 4 | 5 | null = null;
  if (ctxText.includes('uraian') || ctxText.includes('essai') || ctxText.includes('esai')) sectionHint = 5;
  else if (ctxText.includes('isian')) sectionHint = 4;
  else if (ctxText.includes('jodoh')) sectionHint = 3;
  else if (ctxText.includes('kompleks')) sectionHint = 2;
  else if (ctxText.includes('pilihan ganda')) sectionHint = 1;

  // --- LAYOUT 1: format_soal.docx (NO | SOAL | JAWABAN A..E | JAWABAN BENAR) ---
  const hasJawabanA = header0.some((h) => h.includes('JAWABAN A') || h === 'A');
  const hasJawabanBenar = header0.some((h) => h.includes('JAWABAN BENAR') || h.includes('KUNCI'));
  if (hasJawabanA && (header0.some((h) => h.includes('SOAL')) || hasJawabanBenar)) {
    const colNo = header0.findIndex((h) => h === 'NO' || h.startsWith('NO '));
    const colSoal = header0.findIndex((h) => h.includes('SOAL'));
    const colA = header0.findIndex((h) => h.includes('JAWABAN A') || h === 'A');
    const colB = header0.findIndex((h) => h.includes('JAWABAN B') || h === 'B');
    const colC = header0.findIndex((h) => h.includes('JAWABAN C') || h === 'C');
    const colD = header0.findIndex((h) => h.includes('JAWABAN D') || h === 'D');
    const colE = header0.findIndex((h) => h.includes('JAWABAN E') || h === 'E');
    const colKunci = header0.findIndex((h) => h.includes('JAWABAN BENAR') || h.includes('KUNCI'));

    for (let r = 1; r < grid.length; r++) {
      const row = grid[r];
      const soalHtml = colSoal >= 0 ? cleanQuestionHtml(row[colSoal]?.html || '') : '';
      const opsiA = colA >= 0 ? cleanOptionHtml(row[colA]?.html || '') : '';
      const opsiB = colB >= 0 ? cleanOptionHtml(row[colB]?.html || '') : '';
      const opsiC = colC >= 0 ? cleanOptionHtml(row[colC]?.html || '') : '';
      const opsiD = colD >= 0 ? cleanOptionHtml(row[colD]?.html || '') : '';
      const opsiE = colE >= 0 ? cleanOptionHtml(row[colE]?.html || '') : '';
      if (!soalHtml && !opsiA && !opsiB && !opsiC && !opsiD && !opsiE) continue;

      const rawKunci = (colKunci >= 0 ? row[colKunci]?.text || '' : '').trim().toUpperCase();
      let kunci = '';
      if (/^[A-E]$/.test(rawKunci)) kunci = rawKunci;
      else if (/^[1-5]$/.test(rawKunci)) kunci = ['A', 'B', 'C', 'D', 'E'][Number(rawKunci) - 1];
      else {
        const m = rawKunci.match(/[A-E]/);
        if (m) kunci = m[0];
      }
      const noLabel = colNo >= 0 ? row[colNo]?.text : String(items.length + 1);
      const qWarnings: string[] = [];
      if (!kunci) {
        qWarnings.push(`Nomor ${noLabel || items.length + 1}: kunci jawaban belum diisi.`);
      }
      if (qWarnings.length) warnings.push(...qWarnings);

      items.push({
        jenis: 1,
        soal: soalHtml || '(Pertanyaan kosong)',
        opsi_a: opsiA,
        opsi_b: opsiB,
        opsi_c: opsiC,
        opsi_d: opsiD,
        opsi_e: opsiE,
        jawaban: kunci || 'A',
        warnings: qWarnings.length ? qWarnings : undefined,
      });
    }
    return { formatTag: 'Format Soal PG (.docx)', items, warnings };
  }

  // --- LAYOUT 2: AKM Menjodohkan (BARIS & KOLOM sub-headers) ---
  if (
    (joinedH0.includes('BARIS') && joinedH0.includes('KOLOM')) ||
    (joinedH1.includes('NAMA BARIS') && joinedH1.includes('NAMA KOLOM'))
  ) {
    const startRow = joinedH1.includes('KODE') || joinedH1.includes('NAMA BARIS') ? 2 : 1;
    const subHeaders = startRow === 2 ? header1 : header0;
    const colSoal = header0.findIndex((h) => h.includes('SOAL'));
    const colBarisKode = subHeaders.findIndex((h) => h === 'KODE' || h.includes('KODE BARIS'));
    const colBarisNama = subHeaders.findIndex((h) => h.includes('NAMA BARIS'));
    const colKolomKode = subHeaders.findIndex((h, idx) => idx > colBarisNama && (h === 'KODE' || h.includes('KODE KOLOM')));
    const colKolomNama = subHeaders.findIndex((h) => h.includes('NAMA KOLOM'));
    const colKunciBaris = subHeaders.findIndex((h, idx) => idx > colKolomNama && h.includes('BARIS'));
    const colKunciKolom = subHeaders.findIndex((h, idx) => idx > colKolomNama && h.includes('KOLOM'));

    interface JodohGroup {
      soalHtml: string;
      noText: string;
      kiri: { kode: string; nama: string }[];
      kanan: { kode: string; nama: string }[];
      kunciRows: { barisKode: string; kolomKodes: string }[];
    }
    const groups: JodohGroup[] = [];
    let current: JodohGroup | null = null;

    for (let r = startRow; r < grid.length; r++) {
      const row = grid[r];
      const isNewGroup =
        !row[0]?.isSpannedContinuation &&
        (row[colSoal >= 0 ? colSoal : 1]?.isSpannedContinuation === false || !current);

      const soalHtml = cleanQuestionHtml(row[colSoal >= 0 ? colSoal : 1]?.html || '');
      const noText = (row[0]?.text || '').trim();

      if (isNewGroup) {
        if (current) groups.push(current);
        current = {
          soalHtml,
          noText,
          kiri: [],
          kanan: [],
          kunciRows: [],
        };
      }
      if (!current) continue;

      const bKode = (row[colBarisKode >= 0 ? colBarisKode : 3]?.text || '').trim();
      const bNama = cleanOptionHtml(row[colBarisNama >= 0 ? colBarisNama : 4]?.html || '');
      const bPlain = stripTagsToText(bNama);
      if (bPlain) {
        current.kiri.push({ kode: bKode || String(current.kiri.length + 1), nama: bPlain });
      }

      const kKode = (row[colKolomKode >= 0 ? colKolomKode : 5]?.text || '').trim();
      const kNama = cleanOptionHtml(row[colKolomNama >= 0 ? colKolomNama : 6]?.html || '');
      const kPlain = stripTagsToText(kNama);
      if (kPlain) {
        current.kanan.push({ kode: kKode || String.fromCharCode(65 + current.kanan.length), nama: kPlain });
      }

      const kb = (row[colKunciBaris >= 0 ? colKunciBaris : 7]?.text || '').trim();
      const kk = (row[colKunciKolom >= 0 ? colKunciKolom : 8]?.text || '').trim();
      if (kb && kk) {
        current.kunciRows.push({ barisKode: kb, kolomKodes: kk });
      }
    }
    if (current) groups.push(current);

    for (const g of groups) {
      if (!g.soalHtml && g.kiri.length === 0 && g.kanan.length === 0) continue;
      const jawabanMap: Record<string, string[]> = {};
      let manyToMany = false;

      for (const kr of g.kunciRows) {
        let kiriIdx = g.kiri.findIndex((k) => k.kode.toLowerCase() === kr.barisKode.toLowerCase());
        if (kiriIdx < 0) {
          const num = Number(kr.barisKode);
          if (Number.isFinite(num) && num >= 1 && num <= g.kiri.length) kiriIdx = num - 1;
        }
        if (kiriIdx < 0) continue;

        const targetKodes = kr.kolomKodes
          .split(/[,;\s]+/)
          .map((x) => x.trim().toLowerCase())
          .filter(Boolean);
        const mappedIndices: string[] = [];
        for (const tk of targetKodes) {
          let kananIdx = g.kanan.findIndex((k) => k.kode.toLowerCase() === tk);
          if (kananIdx < 0 && tk.length === 1 && tk >= 'a' && tk <= 'z') {
            const idxFromLetter = tk.charCodeAt(0) - 97;
            if (idxFromLetter >= 0 && idxFromLetter < g.kanan.length) kananIdx = idxFromLetter;
          }
          if (kananIdx >= 0 && !mappedIndices.includes(String(kananIdx))) {
            mappedIndices.push(String(kananIdx));
          }
        }
        if (mappedIndices.length > 1) manyToMany = true;
        if (mappedIndices.length > 0) {
          jawabanMap[String(kiriIdx)] = mappedIndices;
        }
      }

      const jd: JodohkanData = {
        model: '1',
        type: manyToMany ? '2' : '1',
        kiri: g.kiri.map((k) => k.nama),
        kanan: g.kanan.map((k) => k.nama),
        jawaban: jawabanMap,
      };

      items.push({
        jenis: 3,
        soal: g.soalHtml || '(Pertanyaan Menjodohkan)',
        opsi_a: '',
        opsi_b: '',
        opsi_c: '',
        opsi_d: '',
        opsi_e: '',
        jawaban: JSON.stringify(jd),
      });
    }
    return { formatTag: 'Format AKM (.docx)', items, warnings };
  }

  // --- LAYOUT 3: AKM PG & PG Kompleks (NO | SOAL | JENIS | OPSI | JAWABAN | KUNCI) ---
  if (header0.some((h) => h.includes('OPSI')) && header0.some((h) => h.includes('JAWABAN'))) {
    const colNo = header0.findIndex((h) => h === 'NO' || h.startsWith('NO '));
    const colSoal = header0.findIndex((h) => h.includes('SOAL'));
    const colJenis = header0.findIndex((h) => h.includes('JENIS'));
    const colOpsi = header0.findIndex((h) => h.includes('OPSI'));
    const colJawaban = header0.findIndex((h) => h.includes('JAWABAN'));
    const colKunci = header0.findIndex((h) => h.includes('KUNCI'));

    interface PgGroup {
      noText: string;
      soalHtml: string;
      jenis: 1 | 2;
      options: { letter: string; html: string; marked: boolean; kunciText: string }[];
    }
    const groups: PgGroup[] = [];
    let current: PgGroup | null = null;

    for (let r = 1; r < grid.length; r++) {
      const row = grid[r];
      const noCell = colNo >= 0 ? row[colNo] : row[0];
      const soalCell = colSoal >= 0 ? row[colSoal] : row[1];
      const jenisCell = colJenis >= 0 ? row[colJenis] : undefined;

      const noText = (noCell?.text || '').trim();
      const soalHtml = cleanQuestionHtml(soalCell?.html || '');
      const rawJenis = (jenisCell?.text || '').trim();
      const parsedJenis = normalizeJenisValue(rawJenis, sectionHint === 2 ? 2 : 1);
      const jenis: 1 | 2 = parsedJenis === 2 ? 2 : 1;

      const startsViaRowspan = noCell && !noCell.isSpannedContinuation && (!!noText || !!soalHtml);
      const startsWithoutRowspan =
        !noCell?.isSpannedContinuation &&
        !soalCell?.isSpannedContinuation &&
        (!!noText || !!soalHtml) &&
        (!current || noText !== current.noText || (!!soalHtml && soalHtml !== current.soalHtml));

      if (!current || startsViaRowspan || startsWithoutRowspan) {
        if (current) groups.push(current);
        current = { noText, soalHtml, jenis, options: [] };
      }

      const rawOpsi = colOpsi >= 0 ? row[colOpsi]?.text || '' : '';
      const optHtml = colJawaban >= 0 ? cleanOptionHtml(row[colJawaban]?.html || '') : '';
      const rawKunci = colKunci >= 0 ? row[colKunci]?.text || '' : '';
      const letter = normalizeOptionLetter(rawOpsi, current.options.length);
      current.options.push({
        letter,
        html: optHtml,
        marked: isKunciMarked(rawKunci),
        kunciText: rawKunci.trim(),
      });
    }
    if (current) groups.push(current);

    for (const g of groups) {
      const hasAnyOption = g.options.some((o) => Boolean(o.html));
      if (!g.soalHtml && !hasAnyOption) continue;

      const qWarnings: string[] = [];
      const optMap: Record<string, string> = {};
      const markedLetters: string[] = [];

      g.options.forEach((opt) => {
        if (opt.letter >= 'A' && opt.letter <= 'E') {
          optMap[opt.letter] = opt.html;
          if (opt.marked && opt.html) {
            markedLetters.push(opt.letter);
          } else if (opt.marked && !opt.html) {
            markedLetters.push(opt.letter);
          }
        } else if (opt.html) {
          qWarnings.push(`Nomor ${g.noText || items.length + 1}: Opsi ${opt.letter} dilewati (maksimal opsi A-E).`);
        }
      });

      // Fallback if user typed literal answer letter e.g. "C" in KUNCI column on first row
      if (markedLetters.length === 0) {
        const literalKunci = g.options
          .map((o) => o.kunciText.toUpperCase())
          .find((t) => /^[A-E](?:\s*,\s*[A-E])*$/.test(t));
        if (literalKunci) {
          literalKunci.split(/\s*,\s*/).forEach((l) => {
            if (!markedLetters.includes(l)) markedLetters.push(l);
          });
        }
      }

      if (markedLetters.length === 0) {
        qWarnings.push(`Nomor ${g.noText || items.length + 1}: kolom KUNCI belum ditandai (v).`);
      }

      const jawaban =
        g.jenis === 2
          ? JSON.stringify(markedLetters.length > 0 ? markedLetters : ['A'])
          : markedLetters[0] || 'A';

      if (qWarnings.length) warnings.push(...qWarnings);

      items.push({
        jenis: g.jenis,
        soal: g.soalHtml || '(Pertanyaan kosong)',
        opsi_a: optMap['A'] || '',
        opsi_b: optMap['B'] || '',
        opsi_c: optMap['C'] || '',
        opsi_d: optMap['D'] || '',
        opsi_e: optMap['E'] || '',
        jawaban,
        warnings: qWarnings.length ? qWarnings : undefined,
      });
    }
    return { formatTag: 'Format AKM (.docx)', items, warnings };
  }

  // --- LAYOUT 4: AKM Isian Singkat & Esai (NO | SOAL | JENIS | JAWABAN) ---
  if (header0.some((h) => h.includes('SOAL')) && (header0.some((h) => h.includes('JAWABAN')) || header0.some((h) => h.includes('JENIS')))) {
    const colSoal = header0.findIndex((h) => h.includes('SOAL'));
    const colJenis = header0.findIndex((h) => h.includes('JENIS'));
    const colJawaban = header0.findIndex((h) => h.includes('JAWABAN') || h.includes('KUNCI'));

    for (let r = 1; r < grid.length; r++) {
      const row = grid[r];
      const soalHtml = colSoal >= 0 ? cleanQuestionHtml(row[colSoal]?.html || '') : '';
      const rawJawaban = colJawaban >= 0 ? stripTagsToText(row[colJawaban]?.html || '') : '';
      if (!soalHtml && !rawJawaban) continue;

      const rawJenis = colJenis >= 0 ? row[colJenis]?.text || '' : '';
      const jv = normalizeJenisValue(rawJenis, sectionHint === 5 ? 5 : 4) ?? 4;
      const jenis: 1 | 2 | 3 | 4 | 5 = jv === 5 ? 5 : 4;

      items.push({
        jenis,
        soal: soalHtml || '(Pertanyaan kosong)',
        opsi_a: '',
        opsi_b: '',
        opsi_c: '',
        opsi_d: '',
        opsi_e: '',
        jawaban: rawJawaban,
      });
    }
    return { formatTag: 'Format AKM (.docx)', items, warnings };
  }

  return { formatTag: null, items: [], warnings: [] };
}

function stripRtfToText(rtf: string): string {
  let out = '';
  let depth = 0;
  let skipDepth = -1;
  const skipDestinations = new Set([
    'fonttbl', 'colortbl', 'stylesheet', 'info', 'pict', 'object',
    'header', 'footer', 'headerl', 'headerr', 'headerf', 'footerl', 'footerr', 'footerf',
  ]);
  let i = 0;
  while (i < rtf.length) {
    const ch = rtf[i];
    if (ch === '{') {
      depth++;
      if (rtf.slice(i + 1, i + 3) === '\\*' && skipDepth === -1) skipDepth = depth;
      i++;
      continue;
    }
    if (ch === '}') {
      if (depth === skipDepth) skipDepth = -1;
      depth = Math.max(0, depth - 1);
      i++;
      continue;
    }
    if (skipDepth !== -1) {
      i++;
      continue;
    }
    if (ch === '\\') {
      const next = rtf[i + 1];
      if (!next) break;
      if (next === '\\' || next === '{' || next === '}') {
        out += next;
        i += 2;
        continue;
      }
      if (next === "'") {
        const hex = rtf.slice(i + 2, i + 4);
        const code = parseInt(hex, 16);
        if (!Number.isNaN(code)) out += String.fromCharCode(code);
        i += 4;
        continue;
      }
      if (next === '\r' || next === '\n') {
        out += '\n';
        i += 2;
        continue;
      }
      const ctrlMatch = rtf.slice(i + 1).match(/^([a-zA-Z]+)(-?\d+)?[ ]?/);
      if (ctrlMatch) {
        const word = ctrlMatch[1].toLowerCase();
        if (skipDestinations.has(word)) skipDepth = depth;
        else if (word === 'par' || word === 'line') out += '\n';
        else if (word === 'tab') out += ' ';
        else if (word === 'u' && ctrlMatch[2]) {
          const uCode = Number(ctrlMatch[2]);
          out += String.fromCharCode(uCode < 0 ? uCode + 65536 : uCode);
        }
        i += 1 + ctrlMatch[0].length;
        continue;
      }
      i += 2;
      continue;
    }
    if (ch !== '\r' && ch !== '\n') out += ch;
    i++;
  }
  return out;
}

function extractNumberedTextFromHtmlLists(html: string): string {
  // Convert top-level <ol><li>...</li></ol> (including nested <ol> options) to numbered plain text
  let out = html
    .replace(/<script[\s\S]*?<\/script>/gi, '')
    .replace(/<style[\s\S]*?<\/style>/gi, '');

  // Expand <ol> blocks with explicit numbers / letters when present
  let olDepth = 0;
  const counters: number[] = [];
  out = out.replace(/<(\/?)(ol|ul)(\s[^>]*)?>|<(\/?)li(\s[^>]*)?>/gi, (m, slashList, listTag, _attrs, slashLi, _liAttrs) => {
    if (listTag) {
      if (slashList === '/') {
        olDepth = Math.max(0, olDepth - 1);
        counters.pop();
        return '\n';
      }
      olDepth++;
      counters.push(0);
      return '\n';
    }
    if (slashLi === '/') return '\n';
    if (olDepth > 0 && counters.length > 0) {
      counters[counters.length - 1] += 1;
      const count = counters[counters.length - 1];
      if (olDepth === 1) return `${count}. `;
      const letter = String.fromCharCode(64 + Math.min(26, count));
      return `${letter}. `;
    }
    return '\n';
  });

  return stripTagsToText(out);
}

function parseNumberedTextQuestions(rawText: string): ParsedDocQuestion[] {
  const lines = rawText
    .replace(/\r\n/g, '\n')
    .replace(/\r/g, '\n')
    .split('\n')
    .map((l) => l.trimEnd());

  const blocks: { lines: string[]; tagJenis: 1 | 2 | 3 | 4 | 5 | null }[] = [];
  let curBlock: { lines: string[]; tagJenis: 1 | 2 | 3 | 4 | 5 | null } | null = null;

  for (const rawLine of lines) {
    const trimmed = rawLine.trim();
    if (!curBlock && /^(cara pengisian|catatan|template dokumen soal|contoh pengisian)/i.test(trimmed)) {
      continue;
    }
    const qStart =
      trimmed.match(/^(?:no\.?|soal(?:\s+no\.?)?)\s*\d{1,3}\s*[\.\):\-]\s*(.+)$/i) ||
      trimmed.match(/^\d{1,3}[\.\)]\s+(.+)$/);

    if (qStart) {
      if (curBlock) blocks.push(curBlock);
      let firstLine = qStart[1].trim();
      let tagJenis: 1 | 2 | 3 | 4 | 5 | null = null;
      const tagMatch = firstLine.match(/^\[(pg|pilihan\s*ganda|kompleks|pg\s*kompleks|jodohkan|menjodohkan|isian|isian\s*singkat|esai|essay|uraian)\]\s*(.*)$/i);
      if (tagMatch) {
        tagJenis = normalizeJenisValue(tagMatch[1], null);
        firstLine = tagMatch[2].trim();
      }
      curBlock = { lines: firstLine ? [firstLine] : [], tagJenis };
    } else if (curBlock) {
      curBlock.lines.push(trimmed);
    }
  }
  if (curBlock) blocks.push(curBlock);

  const items: ParsedDocQuestion[] = [];
  for (const block of blocks) {
    const soalLines: string[] = [];
    const opts: Record<string, string> = {};
    let currentOpt: string | null = null;
    let rawKunci = '';
    let explicitJenis: 1 | 2 | 3 | 4 | 5 | null = block.tagJenis;

    for (const line of block.lines) {
      if (!line) continue;
      if (/^(?:pengacakan(?:\s+soal)?|acak\s*soal|acak\s*opsi|gambar|audio|video)(?:\s+(?:soal|opsi\s*[A-Ea-e1-5]))?\s*[:=]/i.test(line)) {
        currentOpt = null;
        continue;
      }

      const jenisMatch = line.match(/^(?:Jenis|Tipe)(?:\s+Soal)?\s*[:=]\s*(.+)$/i);
      if (jenisMatch) {
        explicitJenis = normalizeJenisValue(jenisMatch[1], explicitJenis);
        currentOpt = null;
        continue;
      }

      const kunciMatch = line.match(/^(?:Kunci(?:\s+Jawaban)?|Jawaban(?:\s+Benar)?)\s*[:=]\s*(.+)$/i);
      if (kunciMatch) {
        rawKunci = kunciMatch[1].trim();
        currentOpt = null;
        continue;
      }

      const optMatch = line.match(/^(\*?)\s*([A-Ea-e])[\.\)]\s+(.+)$/);
      if (optMatch) {
        const star = optMatch[1] === '*';
        const letter = optMatch[2].toUpperCase();
        let val = optMatch[3].trim();
        if (/\(\s*kunci\s*\)|\*\s*$/i.test(val)) {
          val = val.replace(/\(\s*kunci\s*\)|\*\s*$/gi, '').trim();
          rawKunci = rawKunci ? `${rawKunci},${letter}` : letter;
        } else if (star) {
          rawKunci = rawKunci ? `${rawKunci},${letter}` : letter;
        }
        opts[letter] = val;
        currentOpt = letter;
        continue;
      }

      if (currentOpt) {
        opts[currentOpt] = `${opts[currentOpt]} ${line}`.trim();
      } else {
        soalLines.push(line);
      }
    }

    const soalText = soalLines.join('<br />').trim();
    if (!soalText) continue;

    const hasOptions = Object.keys(opts).length >= 2;
    const multiLetters = rawKunci
      .toUpperCase()
      .split(/[,;\s]+/)
      .filter((x) => /^[A-E]$/.test(x));

    let jenis: 1 | 2 | 3 | 4 | 5 = explicitJenis ?? 1;
    let jawaban = rawKunci;

    if (!explicitJenis) {
      if (hasOptions) {
        jenis = multiLetters.length > 1 ? 2 : 1;
      } else {
        jenis = 4;
      }
    }

    if (jenis === 1) {
      jawaban = multiLetters[0] || 'A';
    } else if (jenis === 2) {
      jawaban = JSON.stringify(multiLetters.length > 0 ? multiLetters : ['A']);
    }

    items.push({
      jenis,
      soal: `<p>${soalText}</p>`,
      opsi_a: opts['A'] || '',
      opsi_b: opts['B'] || '',
      opsi_c: opts['C'] || '',
      opsi_d: opts['D'] || '',
      opsi_e: opts['E'] || '',
      jawaban,
      warnings:
        (jenis === 1 || jenis === 2) && hasOptions && multiLetters.length === 0
          ? ['Kunci jawaban tidak terdeteksi, diisi default A.']
          : undefined,
    });
  }

  return items;
}

export async function parseDocumentToQuestions(
  fileName: string,
  buffer: Buffer
): Promise<DocParseResult> {
  const lowerName = (fileName || '').toLowerCase();

  // Reject legacy binary OLE2 .doc cleanly with actionable message
  const isOleBinary =
    buffer.length >= 8 &&
    buffer[0] === 0xd0 &&
    buffer[1] === 0xcf &&
    buffer[2] === 0x11 &&
    buffer[3] === 0xe0;

  if (isOleBinary) {
    throw new Error(
      'File .doc format biner lama tidak dapat dibaca langsung. Silakan buka di Microsoft Word lalu Save As menjadi .docx.'
    );
  }

  let html = '';
  let plainText = '';

  const textHead = buffer.slice(0, 512).toString('utf8').trimStart();
  const isRtf = lowerName.endsWith('.rtf') || textHead.startsWith('{\\rtf');
  const isHtmlContent =
    lowerName.endsWith('.html') ||
    lowerName.endsWith('.htm') ||
    /^<!doctype|^<html|^<table|^<body/i.test(textHead) ||
    (lowerName.endsWith('.doc') && /<table|<html|<body/i.test(textHead));

  const isPlainText =
    lowerName.endsWith('.txt') ||
    lowerName.endsWith('.md') ||
    (lowerName.endsWith('.doc') && !isHtmlContent && !isRtf && buffer.slice(0, 2).toString() !== 'PK');

  if (isRtf) {
    plainText = stripRtfToText(buffer.toString('utf8'));
  } else if (isHtmlContent) {
    html = buffer.toString('utf8');
    plainText = stripTagsToText(html);
  } else if (isPlainText) {
    plainText = buffer.toString('utf8');
  } else {
    // Standard .docx (ZIP archive starting with PK)
    const [htmlRes, textRes] = await Promise.all([
      mammoth.convertToHtml({ buffer }),
      mammoth.extractRawText({ buffer }),
    ]);
    html = htmlRes.value || '';
    plainText = textRes.value || '';
  }

  const allItems: ParsedDocQuestion[] = [];
  const allWarnings: string[] = [];
  const detectedFormats = new Set<string>();

  if (html) {
    const tables = extractBalancedBlocks(html, 'table');
    let prevEnd = 0;
    for (const tbl of tables) {
      const contextBefore = html.slice(prevEnd, tbl.start);
      prevEnd = tbl.end;
      const res = parseTableQuestions(tbl.content, contextBefore);
      if (res.formatTag && res.items.length > 0) {
        detectedFormats.add(res.formatTag);
        allItems.push(...res.items);
        allWarnings.push(...res.warnings);
      }
    }
  }

  if (allItems.length === 0 && plainText.trim()) {
    let textItems = parseNumberedTextQuestions(plainText);
    if (textItems.length === 0 && html && /<ol\b/i.test(html)) {
      textItems = parseNumberedTextQuestions(extractNumberedTextFromHtmlLists(html));
    }
    if (textItems.length > 0) {
      detectedFormats.add('Dokumen Teks Bernomor');
      allItems.push(...textItems);
    }
  }

  if (allItems.length === 0) {
    throw new Error(
      'Tidak ada butir soal yang terbaca dari dokumen. Pastikan menggunakan Template Dokumen (.docx), Format AKM (.docx), Format PG (.docx), atau format bernomor (1. Soal / A. Opsi / Kunci: A).'
    );
  }

  return {
    format: Array.from(detectedFormats).join(' + ') || 'Dokumen Soal',
    items: allItems,
    warnings: allWarnings,
  };
}
