import React, { useCallback, useEffect, useLayoutEffect, useRef, useState } from 'react';
import { Link2, Plus, RotateCcw, Sigma, Trash2, Unlink } from 'lucide-react';
import { MathText, hasMathFormula } from '../../components/cbt/MathText';
import { MathRichContent } from './CbtMathText';

const LINE_COLORS = [
  '#0d9488', // teal-600
  '#4f46e5', // indigo-600
  '#d97706', // amber-600
  '#e11d48', // rose-600
  '#0284c7', // sky-600
  '#7c3aed', // violet-600
  '#059669', // emerald-600
  '#db2777', // pink-600
];

interface Pt {
  x: number;
  y: number;
}

interface LineGeom {
  key: string;
  kIdx: number;
  rIdx: number;
  x1: number;
  y1: number;
  x2: number;
  y2: number;
  color: string;
}

interface DragState {
  fromSide: 'left' | 'right';
  fromIdx: number;
  startX: number;
  startY: number;
  curX: number;
  curY: number;
  moved: boolean;
}

export interface MenjodohkanLineBoardProps {
  mode: 'exam' | 'editor';
  kiri: string[];
  kanan: string[];
  /** Map from String(kIdx) -> String(rIdx)[] */
  valueMap: Record<string, string[]>;
  allowMulti?: boolean;
  onChangeMap: (nextMap: Record<string, string[]>) => void;
  onChangeKiri?: (nextKiri: string[]) => void;
  onChangeKanan?: (nextKanan: string[]) => void;
  onOpenMath?: (side: 'kiri' | 'kanan', idx: number) => void;
}

export const MenjodohkanLineBoard: React.FC<MenjodohkanLineBoardProps> = ({
  mode,
  kiri,
  kanan,
  valueMap,
  allowMulti = false,
  onChangeMap,
  onChangeKiri,
  onChangeKanan,
  onOpenMath,
}) => {
  const boardRef = useRef<HTMLDivElement>(null);
  const leftDotRefs = useRef<(HTMLButtonElement | null)[]>([]);
  const rightDotRefs = useRef<(HTMLButtonElement | null)[]>([]);
  const leftCardRefs = useRef<(HTMLDivElement | null)[]>([]);
  const rightCardRefs = useRef<(HTMLDivElement | null)[]>([]);

  const [lines, setLines] = useState<LineGeom[]>([]);
  const [svgSize, setSvgSize] = useState<{ w: number; h: number }>({ w: 0, h: 0 });
  const [activePick, setActivePick] = useState<{ side: 'left' | 'right'; idx: number } | null>(null);
  const [hoverTarget, setHoverTarget] = useState<{ side: 'left' | 'right'; idx: number } | null>(null);
  const [dragState, setDragState] = useState<DragState | null>(null);

  const dragRef = useRef<DragState | null>(null);
  dragRef.current = dragState;

  const toggleOrConnect = useCallback(
    (kIdx: number, rIdx: number) => {
      const kKey = String(kIdx);
      const rKey = String(rIdx);
      const prevRow = Array.isArray(valueMap[kKey]) ? valueMap[kKey] : [];
      const nextMap: Record<string, string[]> = { ...valueMap };

      if (allowMulti) {
        if (prevRow.includes(rKey)) {
          const filtered = prevRow.filter((v) => v !== rKey);
          if (filtered.length > 0) nextMap[kKey] = filtered;
          else delete nextMap[kKey];
        } else {
          nextMap[kKey] = [...prevRow, rKey];
        }
      } else {
        if (prevRow.length === 1 && prevRow[0] === rKey) {
          delete nextMap[kKey];
        } else {
          nextMap[kKey] = [rKey];
        }
      }
      onChangeMap(nextMap);
    },
    [allowMulti, onChangeMap, valueMap]
  );

  const disconnectLine = useCallback(
    (kIdx: number, rIdx: number) => {
      const kKey = String(kIdx);
      const rKey = String(rIdx);
      const prevRow = Array.isArray(valueMap[kKey]) ? valueMap[kKey] : [];
      const filtered = prevRow.filter((v) => v !== rKey);
      const nextMap: Record<string, string[]> = { ...valueMap };
      if (filtered.length > 0) nextMap[kKey] = filtered;
      else delete nextMap[kKey];
      onChangeMap(nextMap);
    },
    [onChangeMap, valueMap]
  );

  const recomputeLines = useCallback(() => {
    const board = boardRef.current;
    if (!board) return;
    const br = board.getBoundingClientRect();
    if (br.width <= 0 || br.height <= 0) return;
    setSvgSize({ w: br.width, h: br.height });

    const nextLines: LineGeom[] = [];
    kiri.forEach((_, kIdx) => {
      const targets = Array.isArray(valueMap[String(kIdx)]) ? valueMap[String(kIdx)] : [];
      const leftDot = leftDotRefs.current[kIdx];
      if (!leftDot) return;
      const lr = leftDot.getBoundingClientRect();
      const x1 = lr.left + lr.width / 2 - br.left;
      const y1 = lr.top + lr.height / 2 - br.top;

      targets.forEach((rStr) => {
        const rIdx = Number(rStr);
        if (!Number.isInteger(rIdx) || rIdx < 0 || rIdx >= kanan.length) return;
        const rightDot = rightDotRefs.current[rIdx];
        if (!rightDot) return;
        const rr = rightDot.getBoundingClientRect();
        const x2 = rr.left + rr.width / 2 - br.left;
        const y2 = rr.top + rr.height / 2 - br.top;
        nextLines.push({
          key: `${kIdx}-${rIdx}`,
          kIdx,
          rIdx,
          x1,
          y1,
          x2,
          y2,
          color: LINE_COLORS[kIdx % LINE_COLORS.length],
        });
      });
    });
    setLines(nextLines);
  }, [kanan.length, kiri, valueMap]);

  useLayoutEffect(() => {
    recomputeLines();
    const raf = window.requestAnimationFrame(recomputeLines);
    const t = window.setTimeout(recomputeLines, 160);
    return () => {
      window.cancelAnimationFrame(raf);
      window.clearTimeout(t);
    };
  }, [recomputeLines, kiri, kanan, valueMap]);

  useEffect(() => {
    const board = boardRef.current;
    window.addEventListener('resize', recomputeLines);
    let ro: ResizeObserver | null = null;
    if (typeof ResizeObserver !== 'undefined') {
      ro = new ResizeObserver(() => {
        window.requestAnimationFrame(recomputeLines);
      });
      if (board) ro.observe(board);
      leftCardRefs.current.forEach((el) => {
        if (el) ro?.observe(el);
      });
      rightCardRefs.current.forEach((el) => {
        if (el) ro?.observe(el);
      });
    }
    return () => {
      window.removeEventListener('resize', recomputeLines);
      if (ro) ro.disconnect();
    };
  }, [recomputeLines, kiri.length, kanan.length]);

  const getDotCenter = (side: 'left' | 'right', idx: number): Pt | null => {
    const board = boardRef.current;
    const dot = side === 'left' ? leftDotRefs.current[idx] : rightDotRefs.current[idx];
    if (!board || !dot) return null;
    const br = board.getBoundingClientRect();
    const dr = dot.getBoundingClientRect();
    return {
      x: dr.left + dr.width / 2 - br.left,
      y: dr.top + dr.height / 2 - br.top,
    };
  };

  const handleCardOrDotClick = useCallback(
    (side: 'left' | 'right', idx: number) => {
      if (!activePick) {
        setActivePick({ side, idx });
        return;
      }
      if (activePick.side === side && activePick.idx === idx) {
        setActivePick(null);
        return;
      }
      if (activePick.side === side) {
        setActivePick({ side, idx });
        return;
      }
      const kIdx = activePick.side === 'left' ? activePick.idx : idx;
      const rIdx = activePick.side === 'right' ? activePick.idx : idx;
      toggleOrConnect(kIdx, rIdx);
      setActivePick(null);
    },
    [activePick, toggleOrConnect]
  );

  useEffect(() => {
    if (!dragState) return;

    const handleMove = (ev: PointerEvent) => {
      const board = boardRef.current;
      const cur = dragRef.current;
      if (!board || !cur) return;
      const br = board.getBoundingClientRect();
      const curX = ev.clientX - br.left;
      const curY = ev.clientY - br.top;
      const dist = Math.hypot(curX - cur.startX, curY - cur.startY);
      setDragState((prev) =>
        prev ? { ...prev, curX, curY, moved: prev.moved || dist > 6 } : null
      );

      const under = document.elementFromPoint(ev.clientX, ev.clientY);
      const targetEl = under?.closest?.('[data-jodoh-side][data-jodoh-idx]') as HTMLElement | null;
      if (targetEl) {
        const tSide = targetEl.getAttribute('data-jodoh-side') as 'left' | 'right';
        const tIdx = Number(targetEl.getAttribute('data-jodoh-idx'));
        if (tSide !== cur.fromSide && Number.isInteger(tIdx)) {
          setHoverTarget({ side: tSide, idx: tIdx });
          return;
        }
      }
      setHoverTarget(null);
    };

    const handleUp = (ev: PointerEvent) => {
      const cur = dragRef.current;
      setDragState(null);
      setHoverTarget(null);
      if (!cur) return;

      if (!cur.moved) {
        handleCardOrDotClick(cur.fromSide, cur.fromIdx);
        return;
      }

      const under = document.elementFromPoint(ev.clientX, ev.clientY);
      const targetEl = under?.closest?.('[data-jodoh-side][data-jodoh-idx]') as HTMLElement | null;
      if (targetEl) {
        const tSide = targetEl.getAttribute('data-jodoh-side') as 'left' | 'right';
        const tIdx = Number(targetEl.getAttribute('data-jodoh-idx'));
        if (tSide !== cur.fromSide && Number.isInteger(tIdx)) {
          const kIdx = cur.fromSide === 'left' ? cur.fromIdx : tIdx;
          const rIdx = cur.fromSide === 'right' ? cur.fromIdx : tIdx;
          const kKey = String(kIdx);
          const rKey = String(rIdx);
          const prevRow = Array.isArray(valueMap[kKey]) ? valueMap[kKey] : [];
          if (allowMulti) {
            if (!prevRow.includes(rKey)) {
              onChangeMap({ ...valueMap, [kKey]: [...prevRow, rKey] });
            }
          } else {
            onChangeMap({ ...valueMap, [kKey]: [rKey] });
          }
          setActivePick(null);
        }
      }
    };

    const handleCancel = () => {
      setDragState(null);
      setHoverTarget(null);
    };

    window.addEventListener('pointermove', handleMove);
    window.addEventListener('pointerup', handleUp);
    window.addEventListener('pointercancel', handleCancel);
    return () => {
      window.removeEventListener('pointermove', handleMove);
      window.removeEventListener('pointerup', handleUp);
      window.removeEventListener('pointercancel', handleCancel);
    };
  }, [allowMulti, dragState, handleCardOrDotClick, onChangeMap, valueMap]);

  const startDrag = (ev: React.PointerEvent, side: 'left' | 'right', idx: number) => {
    if (ev.button !== 0 && ev.pointerType === 'mouse') return;
    ev.preventDefault();
    const center = getDotCenter(side, idx);
    const board = boardRef.current;
    if (!center || !board) return;
    const br = board.getBoundingClientRect();
    setDragState({
      fromSide: side,
      fromIdx: idx,
      startX: center.x,
      startY: center.y,
      curX: ev.clientX - br.left,
      curY: ev.clientY - br.top,
      moved: false,
    });
  };

  const makeCurve = (x1: number, y1: number, x2: number, y2: number) => {
    const dx = Math.max(28, Math.abs(x2 - x1) * 0.5);
    return `M ${x1} ${y1} C ${x1 + dx} ${y1}, ${x2 - dx} ${y2}, ${x2} ${y2}`;
  };

  const makePreviewCurve = (ds: DragState) => {
    if (ds.fromSide === 'left') {
      const dx = Math.max(24, Math.abs(ds.curX - ds.startX) * 0.45);
      return `M ${ds.startX} ${ds.startY} C ${ds.startX + dx} ${ds.startY}, ${ds.curX - dx} ${ds.curY}, ${ds.curX} ${ds.curY}`;
    }
    const dx = Math.max(24, Math.abs(ds.startX - ds.curX) * 0.45);
    return `M ${ds.startX} ${ds.startY} C ${ds.startX - dx} ${ds.startY}, ${ds.curX + dx} ${ds.curY}, ${ds.curX} ${ds.curY}`;
  };

  const totalConnections = Object.values(valueMap).reduce(
    (acc, arr) => acc + (Array.isArray(arr) ? arr.length : 0),
    0
  );

  const rightConnectedColors = new Map<number, string>();
  kiri.forEach((_, kIdx) => {
    const arr = Array.isArray(valueMap[String(kIdx)]) ? valueMap[String(kIdx)] : [];
    arr.forEach((rStr) => {
      const rIdx = Number(rStr);
      if (Number.isInteger(rIdx) && !rightConnectedColors.has(rIdx)) {
        rightConnectedColors.set(rIdx, LINE_COLORS[kIdx % LINE_COLORS.length]);
      }
    });
  });

  const handleDeleteLeft = (idx: number) => {
    if (!onChangeKiri || kiri.length <= 1) return;
    const nextKiri = kiri.filter((_, i) => i !== idx);
    const nextMap: Record<string, string[]> = {};
    Object.entries(valueMap).forEach(([kStr, rArr]) => {
      const kNum = Number(kStr);
      if (kNum === idx) return;
      const shiftedK = kNum > idx ? kNum - 1 : kNum;
      if (Array.isArray(rArr) && rArr.length > 0) {
        nextMap[String(shiftedK)] = rArr;
      }
    });
    onChangeKiri(nextKiri);
    onChangeMap(nextMap);
    setActivePick(null);
  };

  const handleDeleteRight = (idx: number) => {
    if (!onChangeKanan || kanan.length <= 1) return;
    const nextKanan = kanan.filter((_, i) => i !== idx);
    const nextMap: Record<string, string[]> = {};
    Object.entries(valueMap).forEach(([kStr, rArr]) => {
      if (!Array.isArray(rArr)) return;
      const shifted = rArr
        .map((rStr) => Number(rStr))
        .filter((rNum) => Number.isInteger(rNum) && rNum !== idx)
        .map((rNum) => String(rNum > idx ? rNum - 1 : rNum));
      if (shifted.length > 0) {
        nextMap[kStr] = shifted;
      }
    });
    onChangeKanan(nextKanan);
    onChangeMap(nextMap);
    setActivePick(null);
  };

  return (
    <div
      className={
        mode === 'editor'
          ? 'p-3.5 bg-amber-50/70 border border-amber-200 rounded-xl space-y-3'
          : 'p-3.5 bg-slate-50/80 border border-slate-200 rounded-xl space-y-3'
      }
    >
      {/* Header Toolbar */}
      <div className="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-amber-200/70">
        <div className="space-y-0.5 min-w-0">
          <div
            className={`text-xs font-bold flex items-center gap-1.5 ${
              mode === 'editor' ? 'text-amber-900' : 'text-slate-800'
            }`}
          >
            <Link2 className="w-3.5 h-3.5 text-teal-600 shrink-0" />
            <span>
              {mode === 'editor'
                ? 'Pasangan Pernyataan & Tarik Garis Kunci Jawaban'
                : 'Tarik Garis Menjodohkan'}
            </span>
            <span className="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-md bg-white border border-amber-200 text-[10px] font-mono font-bold text-amber-800 tabular-nums">
              {totalConnections} garis
            </span>
          </div>
          <p className="text-[11px] text-slate-600">
            {mode === 'editor'
              ? 'Tarik garis dari titik kiri ke kanan atau klik titik bergantian. Gunakan tombol Σ Rumus untuk equation.'
              : 'Tarik garis dari titik kiri ke kanan atau klik titik secara bergantian. Klik garis untuk memutus.'}
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-1.5 shrink-0">
          {mode === 'editor' && (
            <button
              type="button"
              onClick={() => {
                const straight: Record<string, string[]> = {};
                const count = Math.min(kiri.length, kanan.length);
                for (let i = 0; i < count; i++) {
                  straight[String(i)] = [String(i)];
                }
                onChangeMap(straight);
                setActivePick(null);
              }}
              className="px-2.5 py-1 text-[11px] font-semibold bg-white hover:bg-amber-50 text-amber-800 border border-amber-300 rounded-lg inline-flex items-center gap-1 cursor-pointer transition-colors"
            >
              <Link2 className="w-3 h-3" />
              <span>Hubungkan 1↔1</span>
            </button>
          )}
          {totalConnections > 0 && (
            <button
              type="button"
              onClick={() => {
                onChangeMap({});
                setActivePick(null);
              }}
              className="px-2.5 py-1 text-[11px] font-semibold bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg inline-flex items-center gap-1 cursor-pointer transition-colors"
            >
              <RotateCcw className="w-3 h-3" />
              <span>Reset Garis</span>
            </button>
          )}
        </div>
      </div>

      {/* Matching Board with SVG Overlay */}
      <div
        ref={boardRef}
        className="relative grid grid-cols-2 gap-x-8 sm:gap-x-20 items-start select-none"
      >
        <svg
          width={svgSize.w || undefined}
          height={svgSize.h || undefined}
          viewBox={svgSize.w && svgSize.h ? `0 0 ${svgSize.w} ${svgSize.h}` : undefined}
          className="pointer-events-none absolute inset-0 w-full h-full overflow-visible z-10"
        >
          {lines.map((ln) => {
            const pathD = makeCurve(ln.x1, ln.y1, ln.x2, ln.y2);
            return (
              <g key={ln.key} className="group">
                <path
                  d={pathD}
                  fill="none"
                  stroke="transparent"
                  strokeWidth={14}
                  strokeLinecap="round"
                  style={{ pointerEvents: dragState ? 'none' : 'stroke', cursor: 'pointer' }}
                  onClick={() => disconnectLine(ln.kIdx, ln.rIdx)}
                >
                  <title>Klik garis untuk memutuskan pasangan</title>
                </path>
                <path
                  d={pathD}
                  fill="none"
                  stroke={ln.color}
                  strokeWidth={3}
                  strokeLinecap="round"
                  className="transition-opacity group-hover:opacity-65"
                />
                <circle cx={ln.x1} cy={ln.y1} r={4} fill={ln.color} />
                <circle cx={ln.x2} cy={ln.y2} r={4} fill={ln.color} />
              </g>
            );
          })}

          {dragState && dragState.moved && (
            <path
              d={makePreviewCurve(dragState)}
              fill="none"
              stroke={
                dragState.fromSide === 'left'
                  ? LINE_COLORS[dragState.fromIdx % LINE_COLORS.length]
                  : '#0d9488'
              }
              strokeWidth={3}
              strokeDasharray="6 4"
              strokeLinecap="round"
            />
          )}
        </svg>

        {/* LEFT COLUMN: Pernyataan Kiri */}
        <div className="space-y-2.5 z-20 min-w-0">
          <div className="text-[11px] font-bold uppercase tracking-wide text-slate-600 px-1">
            Pernyataan Kiri
          </div>
          {kiri.map((kVal, kIdx) => {
            const color = LINE_COLORS[kIdx % LINE_COLORS.length];
            const linkedTargets = Array.isArray(valueMap[String(kIdx)]) ? valueMap[String(kIdx)] : [];
            const isLinked = linkedTargets.length > 0;
            const isPicked = activePick?.side === 'left' && activePick.idx === kIdx;
            const isHovered = hoverTarget?.side === 'left' && hoverTarget.idx === kIdx;
            const showMathPreview = hasMathFormula(kVal);

            return (
              <div
                key={`left-${kIdx}`}
                ref={(el) => {
                  leftCardRefs.current[kIdx] = el;
                }}
                data-jodoh-side="left"
                data-jodoh-idx={kIdx}
                onPointerDown={mode === 'exam' ? (e) => startDrag(e, 'left', kIdx) : undefined}
                style={{
                  touchAction: mode === 'exam' ? 'none' : undefined,
                  borderColor: isPicked || isHovered || isLinked ? color : undefined,
                }}
                className={`relative rounded-xl border bg-white p-2.5 transition-all shadow-xs flex items-center justify-between gap-2 min-w-0 ${
                  mode === 'exam' ? 'cursor-grab active:cursor-grabbing hover:shadow-sm' : ''
                } ${isPicked || isHovered ? 'ring-2 ring-teal-500/40 bg-teal-50/40' : 'border-slate-200'}`}
              >
                <div className="min-w-0 flex-1 space-y-1.5">
                  <div className="flex flex-wrap items-center justify-between gap-1">
                    <span
                      className="inline-flex items-center justify-center w-5 h-5 rounded-md text-[10px] font-mono font-bold text-white shrink-0"
                      style={{ backgroundColor: color }}
                    >
                      {kIdx + 1}
                    </span>

                    {mode === 'exam' && isLinked && (
                      <button
                        type="button"
                        onPointerDown={(e) => e.stopPropagation()}
                        onClick={(e) => {
                          e.stopPropagation();
                          const next = { ...valueMap };
                          delete next[String(kIdx)];
                          onChangeMap(next);
                        }}
                        className="px-1.5 py-0.5 text-[10px] font-semibold text-rose-600 hover:bg-rose-50 rounded inline-flex items-center gap-0.5 cursor-pointer"
                        title="Putuskan garis"
                      >
                        <Unlink className="w-2.5 h-2.5" />
                        <span>Putus</span>
                      </button>
                    )}

                    {mode === 'editor' && (
                      <div className="flex items-center gap-1 ml-auto">
                        {onOpenMath && (
                          <button
                            type="button"
                            onClick={() => onOpenMath('kiri', kIdx)}
                            className="px-1.5 py-0.5 text-[10px] font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 rounded-md hover:bg-indigo-100 inline-flex items-center gap-0.5 cursor-pointer transition-colors"
                            title={`Sisipkan rumus ke Pernyataan ${kIdx + 1}`}
                          >
                            <Sigma className="w-3 h-3" />
                            <span>Rumus</span>
                          </button>
                        )}
                        {kiri.length > 1 && onChangeKiri && (
                          <button
                            type="button"
                            onClick={() => handleDeleteLeft(kIdx)}
                            className="p-1 text-rose-600 hover:bg-rose-50 rounded-md cursor-pointer"
                            title="Hapus pernyataan kiri"
                          >
                            <Trash2 className="w-3 h-3" />
                          </button>
                        )}
                      </div>
                    )}
                  </div>

                  {mode === 'editor' ? (
                    <>
                      <input
                        type="text"
                        value={kVal}
                        onChange={(e) => {
                          if (!onChangeKiri) return;
                          const next = [...kiri];
                          next[kIdx] = e.target.value;
                          onChangeKiri(next);
                        }}
                        placeholder={`Pernyataan ${kIdx + 1}... (gunakan $...$ untuk rumus)`}
                        className="w-full px-2.5 py-1.5 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-amber-400 rounded-lg outline-none"
                      />
                      {showMathPreview && (
                        <div className="px-2.5 py-1.5 text-xs bg-indigo-50/70 border border-indigo-200/80 rounded-lg text-slate-900 overflow-x-auto max-w-full">
                          <div className="text-[9px] font-bold uppercase tracking-wide text-indigo-600 mb-0.5">
                            Pratinjau Equation
                          </div>
                          <MathText text={kVal} />
                        </div>
                      )}
                    </>
                  ) : (
                    <div className="text-xs sm:text-sm font-medium text-slate-900 leading-snug pt-0.5 overflow-x-auto max-w-full break-words">
                      <MathRichContent content={kVal} />
                    </div>
                  )}
                </div>

                <button
                  type="button"
                  ref={(el) => {
                    leftDotRefs.current[kIdx] = el;
                  }}
                  data-jodoh-side="left"
                  data-jodoh-idx={kIdx}
                  onPointerDown={(e) => {
                    e.stopPropagation();
                    startDrag(e, 'left', kIdx);
                  }}
                  style={{
                    touchAction: 'none',
                    borderColor: color,
                    backgroundColor: isLinked || isPicked ? color : '#ffffff',
                  }}
                  className="w-5 h-5 sm:w-6 sm:h-6 rounded-full border-2 shrink-0 flex items-center justify-center shadow-xs hover:scale-110 transition-transform cursor-crosshair"
                  title="Tarik garis atau klik untuk menghubungkan"
                >
                  <span
                    className={`w-2 h-2 rounded-full ${
                      isLinked || isPicked ? 'bg-white' : 'bg-slate-300'
                    }`}
                  />
                </button>
              </div>
            );
          })}

          {mode === 'editor' && onChangeKiri && (
            <button
              type="button"
              onClick={() => onChangeKiri([...kiri, `Pernyataan ${kiri.length + 1}`])}
              className="w-full py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100/70 bg-white border border-dashed border-amber-300 rounded-xl inline-flex items-center justify-center gap-1 cursor-pointer transition-colors"
            >
              <Plus className="w-3.5 h-3.5" /> Tambah Kiri
            </button>
          )}
        </div>

        {/* RIGHT COLUMN: Pasangan Kanan */}
        <div className="space-y-2.5 z-20 min-w-0">
          <div className="text-[11px] font-bold uppercase tracking-wide text-slate-600 px-1 text-right">
            Pasangan Kanan
          </div>
          {kanan.map((rVal, rIdx) => {
            const matchedColor = rightConnectedColors.get(rIdx);
            const isPicked = activePick?.side === 'right' && activePick.idx === rIdx;
            const isHovered = hoverTarget?.side === 'right' && hoverTarget.idx === rIdx;
            const showMathPreview = hasMathFormula(rVal);
            const letter = String.fromCharCode(65 + (rIdx % 26));

            return (
              <div
                key={`right-${rIdx}`}
                ref={(el) => {
                  rightCardRefs.current[rIdx] = el;
                }}
                data-jodoh-side="right"
                data-jodoh-idx={rIdx}
                onPointerDown={mode === 'exam' ? (e) => startDrag(e, 'right', rIdx) : undefined}
                style={{
                  touchAction: mode === 'exam' ? 'none' : undefined,
                  borderColor: isPicked || isHovered ? '#0d9488' : matchedColor,
                }}
                className={`relative rounded-xl border bg-white p-2.5 transition-all shadow-xs flex items-center justify-between gap-2 min-w-0 ${
                  mode === 'exam' ? 'cursor-grab active:cursor-grabbing hover:shadow-sm' : ''
                } ${isPicked || isHovered ? 'ring-2 ring-teal-500/40 bg-teal-50/40' : 'border-slate-200'}`}
              >
                <button
                  type="button"
                  ref={(el) => {
                    rightDotRefs.current[rIdx] = el;
                  }}
                  data-jodoh-side="right"
                  data-jodoh-idx={rIdx}
                  onPointerDown={(e) => {
                    e.stopPropagation();
                    startDrag(e, 'right', rIdx);
                  }}
                  style={{
                    touchAction: 'none',
                    borderColor: matchedColor || '#0d9488',
                    backgroundColor: matchedColor || isPicked ? (matchedColor || '#0d9488') : '#ffffff',
                  }}
                  className="w-5 h-5 sm:w-6 sm:h-6 rounded-full border-2 shrink-0 flex items-center justify-center shadow-xs hover:scale-110 transition-transform cursor-crosshair"
                  title="Tarik atau klik untuk memasangkan"
                >
                  <span
                    className={`w-2 h-2 rounded-full ${
                      matchedColor || isPicked ? 'bg-white' : 'bg-slate-300'
                    }`}
                  />
                </button>

                <div className="min-w-0 flex-1 space-y-1.5">
                  <div className="flex flex-wrap items-center justify-between gap-1">
                    <span className="inline-flex items-center justify-center px-1.5 h-5 rounded-md text-[10px] font-mono font-bold bg-slate-100 text-slate-700 shrink-0">
                      {letter}
                    </span>

                    {mode === 'editor' && (
                      <div className="flex items-center gap-1 ml-auto">
                        {onOpenMath && (
                          <button
                            type="button"
                            onClick={() => onOpenMath('kanan', rIdx)}
                            className="px-1.5 py-0.5 text-[10px] font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 rounded-md hover:bg-indigo-100 inline-flex items-center gap-0.5 cursor-pointer transition-colors"
                            title={`Sisipkan rumus ke Pasangan ${letter}`}
                          >
                            <Sigma className="w-3 h-3" />
                            <span>Rumus</span>
                          </button>
                        )}
                        {kanan.length > 1 && onChangeKanan && (
                          <button
                            type="button"
                            onClick={() => handleDeleteRight(rIdx)}
                            className="p-1 text-rose-600 hover:bg-rose-50 rounded-md cursor-pointer"
                            title="Hapus pasangan kanan"
                          >
                            <Trash2 className="w-3 h-3" />
                          </button>
                        )}
                      </div>
                    )}
                  </div>

                  {mode === 'editor' ? (
                    <>
                      <input
                        type="text"
                        value={rVal}
                        onChange={(e) => {
                          if (!onChangeKanan) return;
                          const next = [...kanan];
                          next[rIdx] = e.target.value;
                          onChangeKanan(next);
                        }}
                        placeholder={`Pasangan ${letter}... (gunakan $...$ untuk rumus)`}
                        className="w-full px-2.5 py-1.5 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-amber-400 rounded-lg outline-none"
                      />
                      {showMathPreview && (
                        <div className="px-2.5 py-1.5 text-xs bg-indigo-50/70 border border-indigo-200/80 rounded-lg text-slate-900 overflow-x-auto max-w-full">
                          <div className="text-[9px] font-bold uppercase tracking-wide text-indigo-600 mb-0.5">
                            Pratinjau Equation
                          </div>
                          <MathText text={rVal} />
                        </div>
                      )}
                    </>
                  ) : (
                    <div className="text-xs sm:text-sm font-medium text-slate-900 leading-snug pt-0.5 overflow-x-auto max-w-full break-words">
                      <MathRichContent content={rVal} />
                    </div>
                  )}
                </div>
              </div>
            );
          })}

          {mode === 'editor' && onChangeKanan && (
            <button
              type="button"
              onClick={() => onChangeKanan([...kanan, `Pasangan ${String.fromCharCode(65 + (kanan.length % 26))}`])}
              className="w-full py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100/70 bg-white border border-dashed border-amber-300 rounded-xl inline-flex items-center justify-center gap-1 cursor-pointer transition-colors"
            >
              <Plus className="w-3.5 h-3.5" /> Tambah Kanan
            </button>
          )}
        </div>
      </div>

      {activePick && (
        <div className="text-[11px] font-medium text-teal-800 bg-teal-50 border border-teal-200 rounded-lg px-2.5 py-1.5">
          {activePick.side === 'left'
            ? `Pernyataan #${activePick.idx + 1} dipilih — sekarang klik pasangan di sisi kanan untuk menarik garis.`
            : `Pasangan ${String.fromCharCode(65 + (activePick.idx % 26))} dipilih — sekarang klik pernyataan di sisi kiri untuk menarik garis.`}
        </div>
      )}
    </div>
  );
};
