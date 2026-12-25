import React, { useMemo, useRef, useState } from 'react';
import katex from 'katex';
import 'katex/dist/katex.min.css';
import { X, Check, Sigma } from 'lucide-react';

interface MathSegment {
  type: 'text' | 'inline' | 'display';
  value: string;
}

const MATH_TOKEN_RE = /(\$\$[\s\S]+?\$\$|\\\[[\s\S]+?\\\]|\\\([\s\S]+?\\\)|\$(?!\s)(?:\\.|[^$\\\n])+(?<!\s)\$)/g;
const BARE_LATEX_CMD_RE = /\\(?:frac|dfrac|tfrac|sqrt|sum|prod|int|lim|sin|cos|tan|log|ln|times|div|cdot|pm|mp|le|ge|leq|geq|neq|approx|infty|alpha|beta|gamma|delta|theta|pi|sigma|Delta|Omega|angle|perp|parallel|triangle|vec|hat|bar|overline|underline|begin|left|right|rightarrow|Rightarrow|Leftrightarrow|in|cup|cap|emptyset|text|circ)\b/;

export function hasMathFormula(text?: string): boolean {
  const s = String(text || '');
  if (!s) return false;
  MATH_TOKEN_RE.lastIndex = 0;
  if (MATH_TOKEN_RE.test(s)) return true;
  return BARE_LATEX_CMD_RE.test(s);
}

export function splitMathSegments(text: string): MathSegment[] {
  const segments: MathSegment[] = [];
  if (!text) return segments;
  MATH_TOKEN_RE.lastIndex = 0;
  let lastIdx = 0;
  let match: RegExpExecArray | null;
  let foundDelimited = false;

  while ((match = MATH_TOKEN_RE.exec(text)) !== null) {
    const start = match.index;
    const raw = match[0];

    // Guard against currency values like "$50" or "$100.00" matched across text
    if (raw.startsWith('$') && !raw.startsWith('$$')) {
      const inner = raw.slice(1, -1);
      if (/^\d+([.,]\d+)?$/.test(inner.trim()) && text.slice(start + raw.length, start + raw.length + 1) === ' ') {
        continue;
      }
    }

    foundDelimited = true;
    if (start > lastIdx) {
      segments.push({ type: 'text', value: text.slice(lastIdx, start) });
    }

    if (raw.startsWith('$$') && raw.endsWith('$$')) {
      segments.push({ type: 'display', value: raw.slice(2, -2).trim() });
    } else if (raw.startsWith('\\[') && raw.endsWith('\\]')) {
      segments.push({ type: 'display', value: raw.slice(2, -2).trim() });
    } else if (raw.startsWith('\\(') && raw.endsWith('\\)')) {
      segments.push({ type: 'inline', value: raw.slice(2, -2).trim() });
    } else {
      segments.push({ type: 'inline', value: raw.slice(1, -1).trim() });
    }

    lastIdx = start + raw.length;
  }

  if (foundDelimited) {
    if (lastIdx < text.length) {
      segments.push({ type: 'text', value: text.slice(lastIdx) });
    }
    return segments;
  }

  if (BARE_LATEX_CMD_RE.test(text)) {
    segments.push({ type: 'inline', value: text.trim() });
    return segments;
  }

  segments.push({ type: 'text', value: text });
  return segments;
}

function renderKatexHtml(latex: string, displayMode: boolean): string {
  try {
    return katex.renderToString(latex, {
      displayMode,
      throwOnError: false,
      strict: false,
      trust: false,
      output: 'html',
    });
  } catch {
    return '';
  }
}

interface MathFormulaViewProps {
  latex: string;
  displayMode?: boolean;
  className?: string;
}

export const MathFormulaView: React.FC<MathFormulaViewProps> = ({
  latex,
  displayMode = false,
  className = '',
}) => {
  const html = useMemo(() => renderKatexHtml(latex, displayMode), [latex, displayMode]);
  if (!html) {
    return <code className="font-mono text-xs text-rose-700">{latex}</code>;
  }
  if (displayMode) {
    return (
      <div
        className={`my-2 overflow-x-auto text-center py-1 ${className}`}
        dangerouslySetInnerHTML={{ __html: html }}
      />
    );
  }
  return (
    <span
      className={`inline-block align-middle ${className}`}
      dangerouslySetInnerHTML={{ __html: html }}
    />
  );
};

interface MathTextProps {
  text?: string;
  className?: string;
}

export const MathText: React.FC<MathTextProps> = ({ text, className = '' }) => {
  const content = String(text || '');
  const segments = useMemo(() => splitMathSegments(content), [content]);

  if (!content) return null;
  if (segments.length === 1 && segments[0].type === 'text') {
    return <span className={className}>{content}</span>;
  }

  return (
    <span className={className}>
      {segments.map((seg, idx) => {
        if (seg.type === 'text') {
          return <React.Fragment key={idx}>{seg.value}</React.Fragment>;
        }
        return (
          <MathFormulaView
            key={idx}
            latex={seg.value}
            displayMode={seg.type === 'display'}
          />
        );
      })}
    </span>
  );
};

interface FormulaPreset {
  label: string;
  preview: string;
  insert: string;
}

const FORMULA_CATEGORIES: { id: string; title: string; items: FormulaPreset[] }[] = [
  {
    id: 'dasar',
    title: 'Dasar & Pecahan',
    items: [
      { label: 'Pecahan', preview: '\\frac{a}{b}', insert: '\\frac{a}{b}' },
      { label: 'Pecahan campuran', preview: 'a\\frac{b}{c}', insert: 'a\\frac{b}{c}' },
      { label: 'Pangkat', preview: 'x^{n}', insert: 'x^{2}' },
      { label: 'Indeks bawah', preview: 'x_{n}', insert: 'x_{1}' },
      { label: 'Akar kuadrat', preview: '\\sqrt{x}', insert: '\\sqrt{x}' },
      { label: 'Akar pangkat n', preview: '\\sqrt[n]{x}', insert: '\\sqrt[3]{x}' },
      { label: 'Nilai mutlak', preview: '|x|', insert: '|x|' },
      { label: 'Kuadrat binomial', preview: '(a+b)^{2}', insert: '(a+b)^{2}' },
      { label: 'Pecahan bertingkat', preview: '\\frac{a+b}{c-d}', insert: '\\frac{a+b}{c-d}' },
      { label: 'Derajat', preview: '90^{\\circ}', insert: '^{\\circ}' },
    ],
  },
  {
    id: 'operasi',
    title: 'Operasi & Relasi',
    items: [
      { label: 'Kali', preview: '\\times', insert: ' \\times ' },
      { label: 'Bagi', preview: '\\div', insert: ' \\div ' },
      { label: 'Plus minus', preview: '\\pm', insert: ' \\pm ' },
      { label: 'Titik kali', preview: '\\cdot', insert: ' \\cdot ' },
      { label: 'Tidak sama', preview: '\\neq', insert: ' \\neq ' },
      { label: 'Kurang sama', preview: '\\le', insert: ' \\le ' },
      { label: 'Lebih sama', preview: '\\ge', insert: ' \\ge ' },
      { label: 'Kira-kira', preview: '\\approx', insert: ' \\approx ' },
      { label: 'Tak hingga', preview: '\\infty', insert: '\\infty' },
      { label: 'Panah kanan', preview: '\\rightarrow', insert: ' \\rightarrow ' },
      { label: 'Implikasi', preview: '\\Rightarrow', insert: ' \\Rightarrow ' },
      { label: 'Ekuivalen', preview: '\\Leftrightarrow', insert: ' \\Leftrightarrow ' },
    ],
  },
  {
    id: 'aljabar',
    title: 'Aljabar & Kalkulus',
    items: [
      {
        label: 'Rumus ABC',
        preview: 'x = \\frac{-b \\pm \\sqrt{b^2-4ac}}{2a}',
        insert: 'x = \\frac{-b \\pm \\sqrt{b^{2} - 4ac}}{2a}',
      },
      {
        label: 'Sigma',
        preview: '\\sum_{i=1}^{n} x_i',
        insert: '\\sum_{i=1}^{n} x_{i}',
      },
      {
        label: 'Integral tentu',
        preview: '\\int_{a}^{b} f(x)\\,dx',
        insert: '\\int_{a}^{b} f(x)\\,dx',
      },
      {
        label: 'Integral',
        preview: '\\int x^{n}\\,dx',
        insert: '\\int x^{n}\\,dx',
      },
      {
        label: 'Limit',
        preview: '\\lim_{x \\to 0}',
        insert: '\\lim_{x \\to 0} \\frac{f(x)}{x}',
      },
      { label: 'Logaritma', preview: '\\log_{a} b', insert: '\\log_{a} b' },
      { label: 'Log natural', preview: '\\ln x', insert: '\\ln x' },
      { label: 'Sinus', preview: '\\sin \\theta', insert: '\\sin \\theta' },
      { label: 'Cosinus', preview: '\\cos \\theta', insert: '\\cos \\theta' },
      { label: 'Tangen', preview: '\\tan \\theta', insert: '\\tan \\theta' },
      {
        label: 'Matriks 2x2',
        preview: '\\begin{pmatrix}a & b \\\\ c & d\\end{pmatrix}',
        insert: '\\begin{pmatrix} a & b \\\\ c & d \\end{pmatrix}',
      },
      {
        label: 'Sistem persamaan',
        preview: '\\begin{cases}x+y=5 \\\\ x-y=1\\end{cases}',
        insert: '\\begin{cases} x + y = 5 \\\\ x - y = 1 \\end{cases}',
      },
    ],
  },
  {
    id: 'yunani',
    title: 'Yunani & Geometri',
    items: [
      { label: 'Pi', preview: '\\pi', insert: '\\pi' },
      { label: 'Theta', preview: '\\theta', insert: '\\theta' },
      { label: 'Alpha', preview: '\\alpha', insert: '\\alpha' },
      { label: 'Beta', preview: '\\beta', insert: '\\beta' },
      { label: 'Gamma', preview: '\\gamma', insert: '\\gamma' },
      { label: 'Delta', preview: '\\Delta', insert: '\\Delta' },
      { label: 'Sudut', preview: '\\angle ABC', insert: '\\angle ABC' },
      { label: 'Tegak lurus', preview: '\\perp', insert: ' \\perp ' },
      { label: 'Sejajar', preview: '\\parallel', insert: ' \\parallel ' },
      { label: 'Segitiga', preview: '\\triangle ABC', insert: '\\triangle ABC' },
      { label: 'Elemen', preview: '\\in', insert: ' \\in ' },
      { label: 'Gabungan', preview: '\\cup', insert: ' \\cup ' },
      { label: 'Irisan', preview: '\\cap', insert: ' \\cap ' },
      { label: 'Himpunan kosong', preview: '\\emptyset', insert: '\\emptyset' },
    ],
  },
];

interface MathEquationModalProps {
  open: boolean;
  targetLabel: string;
  onClose: () => void;
  onInsert: (wrappedLatex: string) => void;
}

export const MathEquationModal: React.FC<MathEquationModalProps> = ({
  open,
  targetLabel,
  onClose,
  onInsert,
}) => {
  const [latex, setLatex] = useState('\\frac{a}{b}');
  const [displayMode, setDisplayMode] = useState(false);
  const [activeCat, setActiveCat] = useState('dasar');
  const textareaRef = useRef<HTMLTextAreaElement>(null);

  if (!open) return null;

  const insertSnippetAtCursor = (snippet: string) => {
    const el = textareaRef.current;
    if (!el) {
      setLatex((prev) => prev + snippet);
      return;
    }
    const start = el.selectionStart ?? latex.length;
    const end = el.selectionEnd ?? latex.length;
    const next = latex.slice(0, start) + snippet + latex.slice(end);
    setLatex(next);
    window.requestAnimationFrame(() => {
      el.focus();
      const caret = start + snippet.length;
      el.setSelectionRange(caret, caret);
    });
  };

  const handleConfirm = () => {
    const clean = latex.trim();
    if (!clean) return;
    onInsert(displayMode ? `\n$$${clean}$$\n` : `$${clean}$`);
    onClose();
  };

  const activeCategory = FORMULA_CATEGORIES.find((c) => c.id === activeCat) || FORMULA_CATEGORIES[0];

  return (
    <div className="fixed inset-0 bg-slate-900/50 backdrop-blur-[2px] flex items-center justify-center p-4 z-[60]">
      <div className="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden border border-indigo-100">
        <div className="px-5 py-4 border-b border-slate-100 bg-gradient-to-r from-indigo-600 to-sky-600 text-white flex items-center justify-between gap-3">
          <div className="flex items-center gap-2.5 min-w-0">
            <div className="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center shrink-0">
              <Sigma className="w-4 h-4" />
            </div>
            <div className="min-w-0">
              <h3 className="font-bold text-sm font-display truncate">
                Editor Rumus Matematika (Equation)
              </h3>
              <p className="text-[11px] text-sky-100 truncate">
                Sisipkan ke: <strong className="text-white">{targetLabel}</strong>
              </p>
            </div>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="p-1.5 text-white/80 hover:text-white hover:bg-white/15 rounded-lg transition-colors cursor-pointer shrink-0"
            aria-label="Tutup editor rumus"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        <div className="p-5 space-y-4 overflow-y-auto flex-1">
          {/* Category tabs */}
          <div className="flex flex-wrap gap-1.5 bg-slate-100/90 p-1 rounded-xl">
            {FORMULA_CATEGORIES.map((cat) => (
              <button
                key={cat.id}
                type="button"
                onClick={() => setActiveCat(cat.id)}
                className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap ${
                  activeCat === cat.id
                    ? 'bg-indigo-600 text-white shadow-xs'
                    : 'text-slate-600 hover:bg-white hover:text-slate-900'
                }`}
              >
                {cat.title}
              </button>
            ))}
          </div>

          {/* Clickable KaTeX Equation Palette */}
          <div className="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 gap-2">
            {activeCategory.items.map((item) => (
              <button
                key={item.label}
                type="button"
                onClick={() => insertSnippetAtCursor(item.insert)}
                title={item.label}
                className="flex flex-col items-center justify-center gap-1 p-2.5 rounded-xl bg-white border border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/60 transition-colors cursor-pointer min-h-[58px]"
              >
                <span className="text-sm text-slate-900 pointer-events-none">
                  <MathFormulaView latex={item.preview} />
                </span>
                <span className="text-[10px] font-medium text-slate-500 text-center leading-tight line-clamp-1">
                  {item.label}
                </span>
              </button>
            ))}
          </div>

          {/* Formula input */}
          <div className="space-y-2">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <label className="text-xs font-semibold text-slate-700">
                Kode Rumus (LaTeX)
              </label>
              <div className="flex items-center gap-1.5 text-[11px]">
                <button
                  type="button"
                  onClick={() => setDisplayMode(false)}
                  className={`px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer ${
                    !displayMode
                      ? 'bg-indigo-50 border-indigo-300 text-indigo-800'
                      : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'
                  }`}
                >
                  Sebaris ($...$)
                </button>
                <button
                  type="button"
                  onClick={() => setDisplayMode(true)}
                  className={`px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer ${
                    displayMode
                      ? 'bg-indigo-50 border-indigo-300 text-indigo-800'
                      : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'
                  }`}
                >
                  Baris Baru ($$...$$)
                </button>
              </div>
            </div>
            <textarea
              ref={textareaRef}
              rows={3}
              value={latex}
              onChange={(e) => setLatex(e.target.value)}
              placeholder="Contoh: \frac{-b \pm \sqrt{b^2 - 4ac}}{2a}"
              className="w-full font-mono text-sm bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3.5 py-2.5 text-slate-900 outline-none"
            />
          </div>

          {/* Live equation preview */}
          <div className="bg-gradient-to-br from-indigo-50/60 via-white to-sky-50/60 border border-indigo-200/80 rounded-xl p-4 space-y-1.5">
            <div className="text-[11px] font-semibold text-indigo-700">
              Pratinjau Tampilan Equation
            </div>
            <div className="min-h-[52px] flex items-center justify-center text-lg md:text-xl text-slate-900 overflow-x-auto py-1">
              {latex.trim() ? (
                <MathFormulaView latex={latex.trim()} displayMode={displayMode} />
              ) : (
                <span className="text-xs text-slate-400">
                  Klik tombol simbol di atas atau ketik rumus untuk melihat tampilan equation.
                </span>
              )}
            </div>
          </div>
        </div>

        <div className="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-2">
          <button
            type="button"
            onClick={() => setLatex('')}
            className="text-xs font-medium text-slate-500 hover:text-rose-600 px-3 py-2 rounded-lg hover:bg-rose-50 transition-colors cursor-pointer"
          >
            Kosongkan
          </button>
          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={onClose}
              className="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70 rounded-xl transition-colors cursor-pointer"
            >
              Batal
            </button>
            <button
              type="button"
              onClick={handleConfirm}
              disabled={!latex.trim()}
              className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl transition-colors cursor-pointer disabled:opacity-50"
            >
              <Check className="w-3.5 h-3.5" /> Sisipkan Rumus
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};
