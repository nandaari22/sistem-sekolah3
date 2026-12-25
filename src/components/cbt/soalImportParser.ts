import * as XLSX from 'xlsx';
import mammoth from 'mammoth';

export interface SoalImportContext {
  kodeMapel: string;
  kodeKelas: string;
  level: string;
}

export interface ParsedSoalImportResult {
  items: Array<Record<string, unknown>>;
  skipped: number;
  error?: string;
}

function normText(val: unknown): string {
  return String(val ?? '')
    .trim()
    .toLowerCase()
    .replace(/[\s_-]+/g, ' ');
}

function findColumn(headers: string[], aliases: string[]): number {
  for (const a of aliases) {
    const exact = headers.findIndex((h) => h === a);
    if (exact !== -1) return exact;
  }
  return headers.findIndex((h) => aliases.some((a) => h.includes(a)));
}

function normalizeKunci(raw: string): string {
  const cleaned = raw.trim().toUpperCase().replace(/[^A-E1-5]/g, '');
  const first = cleaned.charAt(0);
  const keyMap: Record<string, string> = { A: '1', B: '2', C: '3', D: '4', E: '5' };
  if (keyMap[first]) return keyMap[first];
  if (['1', '2', '3', '4', '5'].includes(first)) return first;
  return '1';
}

export function parseSoalTableMatrix(
  matrix: unknown[][],
  ctx: SoalImportContext
): ParsedSoalImportResult {
  let headerRowIdx = -1;
  for (let r = 0; r < Math.min(matrix.length, 8); r++) {
    const hdrs = (matrix[r] || []).map(normText);
    if (findColumn(hdrs, ['pertanyaan', 'teks pertanyaan', 'xtanya', 'soal', 'tanya']) !== -1) {
      headerRowIdx = r;
      break;
    }
  }

  if (headerRowIdx === -1) {
    return {
      items: [],
      skipped: 0,
      error:
        'Format kolom tidak dikenali. Pastikan tabel memiliki kolom "Pertanyaan" (unduh Template untuk format yang tepat).',
    };
  }

  const headers = (matrix[headerRowIdx] || []).map(normText);
  const colNo = findColumn(headers, ['no soal', 'nomer soal', 'xnomersoal', 'no']);
  const colJenis = findColumn(headers, ['jenis soal', 'xjenissoal', 'jenis', 'tipe']);
  const colTanya = findColumn(headers, ['pertanyaan', 'teks pertanyaan', 'xtanya', 'soal', 'tanya']);
  const colA = findColumn(headers, ['opsi a', 'pilihan a', 'xjawab1', 'jawab1', 'opsi 1', 'a']);
  const colB = findColumn(headers, ['opsi b', 'pilihan b', 'xjawab2', 'jawab2', 'opsi 2', 'b']);
  const colC = findColumn(headers, ['opsi c', 'pilihan c', 'xjawab3', 'jawab3', 'opsi 3', 'c']);
  const colD = findColumn(headers, ['opsi d', 'pilihan d', 'xjawab4', 'jawab4', 'opsi 4', 'd']);
  const colE = findColumn(headers, ['opsi e', 'pilihan e', 'xjawab5', 'jawab5', 'opsi 5', 'e']);
  const colKunci = findColumn(headers, ['kunci jawaban', 'xkuncijawaban', 'kunci']);
  const colAcak = findColumn(headers, ['pengacakan soal', 'pengacakan', 'xacaksoal', 'acak soal', 'acak']);
  const colAcakOpsi = findColumn(headers, ['acak opsi', 'xacakopsi']);
  const colGambar = findColumn(headers, ['gambar soal', 'xgambartanya', 'gambar']);
  const colGambarA = findColumn(headers, ['gambar opsi a', 'gambar a', 'xgambarjawab1', 'gambar jawab 1']);
  const colGambarB = findColumn(headers, ['gambar opsi b', 'gambar b', 'xgambarjawab2', 'gambar jawab 2']);
  const colGambarC = findColumn(headers, ['gambar opsi c', 'gambar c', 'xgambarjawab3', 'gambar jawab 3']);
  const colGambarD = findColumn(headers, ['gambar opsi d', 'gambar d', 'xgambarjawab4', 'gambar jawab 4']);
  const colGambarE = findColumn(headers, ['gambar opsi e', 'gambar e', 'xgambarjawab5', 'gambar jawab 5']);
  const colAudio = findColumn(headers, ['audio soal', 'xaudiotanya', 'audio']);
  const colVideo = findColumn(headers, ['video soal', 'xvideotanya', 'video']);

  const items: Array<Record<string, unknown>> = [];
  let skipped = 0;

  for (let r = headerRowIdx + 1; r < matrix.length; r++) {
    const row = matrix[r] || [];
    const tanya = colTanya !== -1 ? String(row[colTanya] ?? '').trim() : '';
    if (!tanya) {
      if (row.some((c) => String(c ?? '').trim() !== '')) skipped++;
      continue;
    }

    const rawJenis = colJenis !== -1 ? normText(row[colJenis]) : '';
    const isEssay =
      rawJenis === '2' ||
      rawJenis.includes('esai') ||
      rawJenis.includes('essay') ||
      rawJenis.includes('uraian');
    const jenis = isEssay ? 2 : 1;

    const rawKunci = colKunci !== -1 ? String(row[colKunci] ?? '') : '';
    const normKunci = normalizeKunci(rawKunci);

    const rawAcak = colAcak !== -1 ? String(row[colAcak] ?? '').trim().toUpperCase() : '';
    const xAcakSoal = rawAcak === 'T' || rawAcak === 'TIDAK' || rawAcak === 'TETAP' ? 'T' : 'A';

    const rawAcakOpsi = colAcakOpsi !== -1 ? String(row[colAcakOpsi] ?? '').trim().toUpperCase() : '';
    const xAcakOpsi = rawAcakOpsi === 'T' || rawAcakOpsi === 'TIDAK' ? 'T' : 'Y';

    const rawNo = colNo !== -1 ? Number(row[colNo]) : 0;

    items.push({
      XNomerSoal: Number.isFinite(rawNo) && rawNo > 0 ? Math.floor(rawNo) : undefined,
      XJenisSoal: jenis,
      XTanya: tanya,
      XJawab1: jenis === 1 && colA !== -1 ? String(row[colA] ?? '').trim() : '',
      XJawab2: jenis === 1 && colB !== -1 ? String(row[colB] ?? '').trim() : '',
      XJawab3: jenis === 1 && colC !== -1 ? String(row[colC] ?? '').trim() : '',
      XJawab4: jenis === 1 && colD !== -1 ? String(row[colD] ?? '').trim() : '',
      XJawab5: jenis === 1 && colE !== -1 ? String(row[colE] ?? '').trim() : '',
      XGambarJawab1: jenis === 1 && colGambarA !== -1 ? String(row[colGambarA] ?? '').trim() : '',
      XGambarJawab2: jenis === 1 && colGambarB !== -1 ? String(row[colGambarB] ?? '').trim() : '',
      XGambarJawab3: jenis === 1 && colGambarC !== -1 ? String(row[colGambarC] ?? '').trim() : '',
      XGambarJawab4: jenis === 1 && colGambarD !== -1 ? String(row[colGambarD] ?? '').trim() : '',
      XGambarJawab5: jenis === 1 && colGambarE !== -1 ? String(row[colGambarE] ?? '').trim() : '',
      XKunciJawaban: jenis === 1 ? normKunci : '',
      XAcakSoal: xAcakSoal,
      XAcakOpsi: xAcakOpsi,
      XGambarTanya: colGambar !== -1 ? String(row[colGambar] ?? '').trim() : '',
      XAudioTanya: colAudio !== -1 ? String(row[colAudio] ?? '').trim() : '',
      XVideoTanya: colVideo !== -1 ? String(row[colVideo] ?? '').trim() : '',
      XKodeMapel: ctx.kodeMapel,
      XKodeKelas: ctx.kodeKelas,
      XLevel: ctx.level,
    });
  }

  return { items, skipped };
}

export async function parseExcelSoalFile(
  file: File,
  ctx: SoalImportContext
): Promise<ParsedSoalImportResult> {
  const buf = await file.arrayBuffer();
  const wb = XLSX.read(buf, { type: 'array' });
  const sheetName = wb.SheetNames.find((n) => n.toLowerCase().includes('soal')) || wb.SheetNames[0];
  const ws = wb.Sheets[sheetName];
  const matrix = XLSX.utils.sheet_to_json<unknown[]>(ws, { header: 1, defval: '' });
  return parseSoalTableMatrix(matrix, ctx);
}

interface DraftDocQuestion {
  no?: number;
  explicitJenis?: 1 | 2;
  tanyaLines: string[];
  opsi: Record<number, string>;
  gambarOpsi: Record<number, string>;
  kunci?: string;
  acakSoal: 'A' | 'T';
  acakOpsi: 'Y' | 'T';
  gambar: string;
  audio: string;
  video: string;
  hasOptions: boolean;
  hasKunci: boolean;
}

function parseDocumentTextLines(lines: string[], ctx: SoalImportContext): ParsedSoalImportResult {
  const drafts: DraftDocQuestion[] = [];
  let current: DraftDocQuestion | null = null;
  let lastOptionIdx = 0;
  let prevBlank = true;
  let expectedNextNo = 1;

  const commitCurrent = () => {
    if (!current) return;
    const tanya = current.tanyaLines.join('\n').trim();
    if (!tanya) {
      current = null;
      return;
    }
    const jenis: 1 | 2 =
      current.explicitJenis !== undefined
        ? current.explicitJenis
        : current.hasOptions
          ? 1
          : 2;

    drafts.push({
      ...current,
      explicitJenis: jenis,
      tanyaLines: [tanya],
    });
    current = null;
    lastOptionIdx = 0;
  };

  for (const rawLine of lines) {
    const line = rawLine.replace(/\u00a0/g, ' ').trim();
    if (!line) {
      prevBlank = true;
      continue;
    }

    // Skip template title/guide lines if someone imports the template directly
    if (/^(cara pengisian|catatan|template dokumen soal|contoh pengisian)/i.test(line) && !current) {
      prevBlank = false;
      continue;
    }

    // Check numbered question start
    const explicitPrefixMatch = line.match(
      /^(?:no\.?|soal(?:\s+no\.?)?)\s*(\d{1,3})\s*[.):\-]?\s*(.*)$/i
    );
    const simpleNumMatch = line.match(/^(\d{1,3})\s*[.)]\s+(.+)$/);

    let startedNew = false;
    let qNo = 0;
    let qRest = '';

    if (explicitPrefixMatch) {
      qNo = Number(explicitPrefixMatch[1]);
      qRest = explicitPrefixMatch[2].trim();
      startedNew = true;
    } else if (simpleNumMatch) {
      qNo = Number(simpleNumMatch[1]);
      qRest = simpleNumMatch[2].trim();
      const canStart =
        current === null ||
        current.hasOptions ||
        current.hasKunci ||
        prevBlank ||
        qNo === expectedNextNo ||
        /^\[(pg|esai|essay|uraian)\]/i.test(qRest);
      if (canStart) {
        startedNew = true;
      }
    }

    if (startedNew) {
      commitCurrent();
      let explicitJenis: 1 | 2 | undefined;
      const tagMatch = qRest.match(/^\[(pg|pilihan\s*ganda|esai|essay|uraian)\]\s*(.*)$/i);
      if (tagMatch) {
        const tag = tagMatch[1].toLowerCase();
        explicitJenis = tag.includes('esai') || tag.includes('essay') || tag.includes('uraian') ? 2 : 1;
        qRest = tagMatch[2].trim();
      }
      current = {
        no: qNo > 0 ? qNo : undefined,
        explicitJenis,
        tanyaLines: qRest ? [qRest] : [],
        opsi: {},
        gambarOpsi: {},
        acakSoal: 'A',
        acakOpsi: 'Y',
        gambar: '',
        audio: '',
        video: '',
        hasOptions: false,
        hasKunci: false,
      };
      if (qNo > 0) expectedNextNo = qNo + 1;
      prevBlank = false;
      continue;
    }

    prevBlank = false;
    if (!current) continue;

    // Metadata lines inside a question block
    const jenisMatch = line.match(/^(?:jenis(?:\s+soal)?|tipe(?:\s+soal)?)\s*[:=]\s*(.+)$/i);
    if (jenisMatch) {
      const val = jenisMatch[1].trim().toLowerCase();
      current.explicitJenis =
        val === '2' || val.includes('esai') || val.includes('essay') || val.includes('uraian')
          ? 2
          : 1;
      lastOptionIdx = 0;
      continue;
    }

    const kunciMatch = line.match(/^(?:kunci(?:\s+jawaban)?|jawaban)\s*[:=]\s*(.+)$/i);
    if (kunciMatch) {
      current.kunci = normalizeKunci(kunciMatch[1]);
      current.hasKunci = true;
      lastOptionIdx = 0;
      continue;
    }

    const acakSoalMatch = line.match(/^(?:pengacakan(?:\s+soal)?|acak\s*soal)\s*[:=]\s*(.+)$/i);
    if (acakSoalMatch) {
      const val = acakSoalMatch[1].trim().toUpperCase();
      current.acakSoal = val.startsWith('T') ? 'T' : 'A';
      lastOptionIdx = 0;
      continue;
    }

    const acakOpsiMatch = line.match(/^acak\s*opsi\s*[:=]\s*(.+)$/i);
    if (acakOpsiMatch) {
      const val = acakOpsiMatch[1].trim().toUpperCase();
      current.acakOpsi = val.startsWith('T') ? 'T' : 'Y';
      lastOptionIdx = 0;
      continue;
    }

    const optImageMatch = line.match(/^gambar(?:\s+opsi)?\s+([A-Ea-e1-5])\s*[:=]\s*(.+)$/i);
    if (optImageMatch) {
      const token = optImageMatch[1].toUpperCase();
      const idx = ['A', 'B', 'C', 'D', 'E'].includes(token) ? token.charCodeAt(0) - 64 : Number(token);
      if (idx >= 1 && idx <= 5) {
        current.gambarOpsi[idx] = optImageMatch[2].trim();
        current.hasOptions = true;
      }
      lastOptionIdx = 0;
      continue;
    }

    const mediaMatch = line.match(/^(gambar|audio|video)(?:\s+soal)?\s*[:=]\s*(.+)$/i);
    if (mediaMatch) {
      const kind = mediaMatch[1].toLowerCase();
      const val = mediaMatch[2].trim();
      if (kind === 'gambar') current.gambar = val;
      if (kind === 'audio') current.audio = val;
      if (kind === 'video') current.video = val;
      lastOptionIdx = 0;
      continue;
    }

    // Multiple-choice option line: A. ..., B) ..., a. ...
    const optMatch = line.match(/^([A-Ea-e])\s*[.)]\s+(.+)$/);
    if (optMatch) {
      const idx = optMatch[1].toUpperCase().charCodeAt(0) - 64;
      current.opsi[idx] = optMatch[2].trim();
      current.hasOptions = true;
      lastOptionIdx = idx;
      continue;
    }

    // Continuation line
    if (lastOptionIdx > 0 && current.opsi[lastOptionIdx]) {
      current.opsi[lastOptionIdx] += ' ' + line;
    } else {
      current.tanyaLines.push(line);
    }
  }

  commitCurrent();

  const items = drafts.map((d) => {
    const jenis = d.explicitJenis === 2 ? 2 : 1;
    return {
      XNomerSoal: d.no,
      XJenisSoal: jenis,
      XTanya: d.tanyaLines[0],
      XJawab1: jenis === 1 ? d.opsi[1] || '' : '',
      XJawab2: jenis === 1 ? d.opsi[2] || '' : '',
      XJawab3: jenis === 1 ? d.opsi[3] || '' : '',
      XJawab4: jenis === 1 ? d.opsi[4] || '' : '',
      XJawab5: jenis === 1 ? d.opsi[5] || '' : '',
      XGambarJawab1: jenis === 1 ? d.gambarOpsi[1] || '' : '',
      XGambarJawab2: jenis === 1 ? d.gambarOpsi[2] || '' : '',
      XGambarJawab3: jenis === 1 ? d.gambarOpsi[3] || '' : '',
      XGambarJawab4: jenis === 1 ? d.gambarOpsi[4] || '' : '',
      XGambarJawab5: jenis === 1 ? d.gambarOpsi[5] || '' : '',
      XKunciJawaban: jenis === 1 ? d.kunci || '1' : '',
      XAcakSoal: d.acakSoal,
      XAcakOpsi: d.acakOpsi,
      XGambarTanya: d.gambar,
      XAudioTanya: d.audio,
      XVideoTanya: d.video,
      XKodeMapel: ctx.kodeMapel,
      XKodeKelas: ctx.kodeKelas,
      XLevel: ctx.level,
    };
  });

  return { items, skipped: 0 };
}

function extractLinesAndTablesFromHtml(
  html: string,
  ctx: SoalImportContext
): ParsedSoalImportResult {
  const parser = new DOMParser();
  const doc = parser.parseFromString(html, 'text/html');

  // 1. Check if document contains a table formatted with a "Pertanyaan" column
  const tables = Array.from(doc.querySelectorAll('table'));
  for (const tbl of tables) {
    const rows = Array.from(tbl.querySelectorAll('tr')).map((tr) =>
      Array.from(tr.querySelectorAll('th, td')).map((cell) => (cell.textContent || '').trim())
    );
    if (rows.length >= 2) {
      const tableRes = parseSoalTableMatrix(rows, ctx);
      if (tableRes.items.length > 0) {
        return tableRes;
      }
    }
  }

  // 2. Otherwise walk structured paragraphs/headings/lists (preserving Word numbering)
  const lines: string[] = [];

  const pushTextLines = (txt: string) => {
    for (const part of txt.split(/\r?\n/)) {
      lines.push(part);
    }
  };

  const walk = (node: Element, olDepth: number) => {
    const tag = node.tagName.toLowerCase();
    if (tag === 'style' || tag === 'script' || tag === 'head') return;

    if (tag === 'ol' || tag === 'ul') {
      let counter = 0;
      const listTypeAttr = (node.getAttribute('type') || '').trim();
      for (const child of Array.from(node.children)) {
        if (child.tagName.toLowerCase() !== 'li') {
          walk(child, olDepth);
          continue;
        }
        counter++;
        const nestedLists = Array.from(child.children).filter(
          (c) => c.tagName.toLowerCase() === 'ol' || c.tagName.toLowerCase() === 'ul'
        );
        const clone = child.cloneNode(true) as Element;
        for (const sub of Array.from(clone.querySelectorAll('ol, ul'))) {
          sub.remove();
        }
        const ownText = (clone.textContent || '').replace(/\s+/g, ' ').trim();
        if (ownText) {
          const alreadyNumbered =
            /^(?:\d{1,3}\s*[.)]|[A-Ea-e]\s*[.)]|no\.?\s*\d+|soal\s*\d+)/i.test(ownText);
          if (alreadyNumbered || tag === 'ul') {
            lines.push(ownText);
          } else {
            const isLetterList =
              olDepth > 0 || listTypeAttr === 'A' || listTypeAttr === 'a';
            const prefix = isLetterList
              ? `${String.fromCharCode(64 + Math.min(counter, 5))}. `
              : `${counter}. `;
            lines.push(prefix + ownText);
          }
        }
        for (const nested of nestedLists) {
          walk(nested, olDepth + 1);
        }
      }
      lines.push('');
      return;
    }

    if (tag === 'p' || /^h[1-6]$/.test(tag) || tag === 'blockquote' || tag === 'pre') {
      const inner = node.innerHTML.replace(/<br\s*\/?>/gi, '\n');
      const tmp = doc.createElement('div');
      tmp.innerHTML = inner;
      const txt = tmp.textContent || '';
      pushTextLines(txt);
      lines.push('');
      return;
    }

    for (const child of Array.from(node.children)) {
      walk(child, olDepth);
    }
  };

  if (doc.body) {
    walk(doc.body, 0);
  }

  return parseDocumentTextLines(lines, ctx);
}

function stripRtfToLines(rtf: string): string[] {
  let out = '';
  let depth = 0;
  let skipDepth = -1;
  const skipDestinations = new Set([
    'fonttbl',
    'colortbl',
    'stylesheet',
    'info',
    'pict',
    'object',
    'header',
    'footer',
    'headerl',
    'headerr',
    'headerf',
    'footerl',
    'footerr',
    'footerf',
  ]);

  let i = 0;
  while (i < rtf.length) {
    const ch = rtf[i];
    if (ch === '{') {
      depth++;
      if (rtf.slice(i + 1, i + 3) === '\\*' && skipDepth === -1) {
        skipDepth = depth;
      }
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
        if (skipDestinations.has(word)) {
          skipDepth = depth;
        } else if (word === 'par' || word === 'line') {
          out += '\n';
        } else if (word === 'tab') {
          out += ' ';
        } else if (word === 'u' && ctrlMatch[2]) {
          const uCode = Number(ctrlMatch[2]);
          out += String.fromCharCode(uCode < 0 ? uCode + 65536 : uCode);
        }
        i += 1 + ctrlMatch[0].length;
        continue;
      }
      i += 2;
      continue;
    }
    if (ch !== '\r' && ch !== '\n') {
      out += ch;
    }
    i++;
  }

  return out.split(/\r?\n/);
}

export async function parseDocumentSoalFile(
  file: File,
  ctx: SoalImportContext
): Promise<ParsedSoalImportResult> {
  const lowerName = file.name.toLowerCase();
  const buf = await file.arrayBuffer();
  const headBytes = new Uint8Array(buf.slice(0, 8));
  const isZip = headBytes[0] === 0x50 && headBytes[1] === 0x4b; // PK (.docx)

  if (lowerName.endsWith('.docx') || isZip) {
    const res = await mammoth.convertToHtml({ arrayBuffer: buf });
    const parsed = extractLinesAndTablesFromHtml(res.value || '', ctx);
    if (parsed.items.length > 0) return parsed;
    const raw = await mammoth.extractRawText({ arrayBuffer: buf });
    return parseDocumentTextLines((raw.value || '').split(/\r?\n/), ctx);
  }

  const text = new TextDecoder('utf-8', { fatal: false }).decode(buf);

  if (lowerName.endsWith('.rtf') || text.trimStart().startsWith('{\\rtf')) {
    return parseDocumentTextLines(stripRtfToLines(text), ctx);
  }

  if (
    lowerName.endsWith('.html') ||
    lowerName.endsWith('.htm') ||
    (lowerName.endsWith('.doc') && /<\s*(?:html|body|table|p|div)\b/i.test(text))
  ) {
    return extractLinesAndTablesFromHtml(text, ctx);
  }

  if (lowerName.endsWith('.doc') && headBytes[0] === 0xd0 && headBytes[1] === 0xcf) {
    return {
      items: [],
      skipped: 0,
      error:
        'File .doc biner lama (Word 97-2003) tidak dapat dibaca langsung di browser. Simpan ulang sebagai .docx (Word Document) atau .txt/.rtf terlebih dahulu.',
    };
  }

  return parseDocumentTextLines(text.split(/\r?\n/), ctx);
}
