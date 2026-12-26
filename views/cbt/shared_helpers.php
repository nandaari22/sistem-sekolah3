<?php
declare(strict_types=1);

if (!function_exists('cbtRenderKopLine')) {
    function cbtRenderKopLine(?array $line): string
    {
        if (!$line || trim((string)($line['text'] ?? '')) === '') {
            return '';
        }
        $pt = round((((float)($line['fontSize'] ?? 12)) * 0.75) * 10) / 10;
        $fw = (($line['fontWeight'] ?? 'bold') === 'normal') ? 'font-normal' : 'font-bold';
        $fs = (($line['fontStyle'] ?? 'normal') === 'italic') ? 'italic' : 'not-italic';
        $mb = isset($line['spacingAfter']) ? (float)$line['spacingAfter'] : 0.5;
        return '<div style="font-size:' . $pt . 'pt;margin-bottom:' . $mb . 'mm" class="leading-[1.22] ' . $fw . ' ' . $fs . '">' . e((string)$line['text']) . '</div>';
    }

    function cbtRenderFullKop(array $ctx): string
    {
        $k = is_array($ctx['kop'] ?? null) ? $ctx['kop'] : [];
        $l4 = is_array($k['line4'] ?? null) ? $k['line4'] : [];
        $l4Html = '';
        if (trim((string)($l4['text'] ?? '')) !== '' || trim((string)($l4['secondaryText'] ?? '')) !== '') {
            $l4Pt = round((((float)($l4['fontSize'] ?? 11)) * 0.75) * 10) / 10;
            $l4Mb = isset($l4['spacingAfter']) ? (float)$l4['spacingAfter'] : 0.5;
            $l4Html = '<div style="font-size:' . $l4Pt . 'pt;margin-bottom:' . $l4Mb . 'mm" class="flex items-center justify-between gap-4 w-full max-w-[115mm] mx-auto leading-[1.22]"><span>' . e((string)($l4['text'] ?? '')) . '</span><span>' . e((string)($l4['secondaryText'] ?? '')) . '</span></div>';
        }
        $logoLeft = trim((string)($ctx['logoLeft'] ?? ''));
        $logoRight = trim((string)($ctx['logoRight'] ?? ''));
        $leftHtml = $logoLeft !== '' ? '<img src="' . e($logoLeft) . '" alt="Logo Sekolah" class="max-w-[19mm] max-h-[19mm] w-auto h-auto object-contain">' : '';
        $rightHtml = $logoRight !== '' ? '<img src="' . e($logoRight) . '" alt="Logo Kanan" class="max-w-[19mm] max-h-[19mm] w-auto h-auto object-contain">' : '';

        return '<header class="mb-5"><div class="flex items-center justify-between gap-4">' .
            '<div class="w-[19mm] h-[19mm] shrink-0 flex items-center justify-center">' . $leftHtml . '</div>' .
            '<div class="flex-1 text-center text-slate-900 leading-[1.22]">' .
            cbtRenderKopLine($k['line1'] ?? null) .
            cbtRenderKopLine($k['line2'] ?? null) .
            cbtRenderKopLine($k['line3'] ?? null) .
            $l4Html .
            cbtRenderKopLine($k['line5'] ?? null) .
            cbtRenderKopLine($k['line6'] ?? null) .
            '</div>' .
            '<div class="w-[19mm] h-[19mm] shrink-0 flex items-center justify-center">' . $rightHtml . '</div>' .
            '</div><div style="margin-top:1.8mm"><div class="border-t-2 border-slate-800"></div><div class="mt-[2px] border-t border-slate-600"></div></div></header>';
    }

    function cbtBuildFilterContext(array $kelasList, ?string $reqTingkat = null, ?string $reqKelas = null): array
    {
        $tingkatSet = [];
        foreach ($kelasList as $k) {
            $t = cbtGetClassTingkat($k);
            if (!in_array($t, $tingkatSet, true)) {
                $tingkatSet[] = $t;
            }
        }
        usort($tingkatSet, static fn(string $a, string $b): int => strnatcasecmp($a, $b));

        $reqT = trim((string)($reqTingkat ?? ''));
        $reqK = trim((string)($reqKelas ?? ''));
        $activeTingkat = ($reqT !== '' && in_array($reqT, $tingkatSet, true))
            ? $reqT
            : ($tingkatSet[0] ?? '');

        $kelasOptions = array_values(array_filter(
            $kelasList,
            static fn(array $k): bool => cbtGetClassTingkat($k) === $activeTingkat
        ));

        $activeKelas = '';
        foreach ($kelasOptions as $k) {
            if ((string)($k['XKodeKelas'] ?? '') === $reqK) {
                $activeKelas = $reqK;
                break;
            }
        }
        if ($activeKelas === '' && isset($kelasOptions[0])) {
            $activeKelas = (string)($kelasOptions[0]['XKodeKelas'] ?? '');
        }

        $selectedKelasObj = null;
        foreach ($kelasOptions as $k) {
            if ((string)($k['XKodeKelas'] ?? '') === $activeKelas) {
                $selectedKelasObj = $k;
                break;
            }
        }
        $selectedKelasLabel = $selectedKelasObj
            ? ((string)($selectedKelasObj['XNamaKelas'] ?? '') ?: (string)($selectedKelasObj['XKodeKelas'] ?? '-'))
            : ($activeKelas !== '' ? $activeKelas : '-');

        return [
            'tingkatList' => $tingkatSet,
            'activeTingkat' => $activeTingkat,
            'kelasOptions' => $kelasOptions,
            'activeKelas' => $activeKelas,
            'selectedKelasObj' => $selectedKelasObj,
            'selectedKelasLabel' => $selectedKelasLabel,
        ];
    }

    function cbtRenderTingkatKelasControls(array $filterCtx, string $labelTingkat = 'Tingkat Kelas'): string
    {
        $tingkatList = $filterCtx['tingkatList'] ?? [];
        $activeTingkat = (string)($filterCtx['activeTingkat'] ?? '');
        $kelasOptions = $filterCtx['kelasOptions'] ?? [];
        $activeKelas = (string)($filterCtx['activeKelas'] ?? '');

        $tOpts = '';
        if (count($tingkatList) === 0) {
            $tOpts = '<option value="" disabled selected>Belum ada tingkat</option>';
        } else {
            foreach ($tingkatList as $lvl) {
                $sel = ($lvl === $activeTingkat) ? ' selected' : '';
                $tOpts .= '<option value="' . e($lvl) . '"' . $sel . '>' . e($lvl) . '</option>';
            }
        }

        $kOpts = '';
        if (count($kelasOptions) === 0) {
            $kOpts = '<option value="" disabled selected>Belum ada kelas</option>';
        } else {
            foreach ($kelasOptions as $k) {
                $code = (string)($k['XKodeKelas'] ?? '');
                $name = (string)($k['XNamaKelas'] ?? $code);
                $sel = ($code === $activeKelas) ? ' selected' : '';
                $kOpts .= '<option value="' . e($code) . '"' . $sel . '>' . e($name) . '</option>';
            }
        }

        return '<div class="flex flex-wrap items-center gap-3">' .
            '<div class="flex items-center gap-2"><label for="cbtFilterTingkat" class="text-xs font-semibold text-slate-600">' . e($labelTingkat) . '</label>' .
            '<select id="cbtFilterTingkat" class="bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' .
            $tOpts .
            '</select></div>' .
            '<div class="flex items-center gap-2"><label for="cbtFilterKelas" class="text-xs font-semibold text-slate-600">Kelas</label>' .
            '<select id="cbtFilterKelas" class="bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' .
            $kOpts .
            '</select></div>' .
            '</div>';
    }

    function cbtRenderTargetKelasBadges($raw, array $kelasList): string
    {
        $list = cbtParseTargetKelas($raw);
        if (count($list) === 0) {
            return '<span class="text-slate-400">-</span>';
        }
        if (in_array('ALL', $list, true)) {
            return '<span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold">Semua Kelas</span>';
        }
        $badges = '';
        foreach ($list as $code) {
            $badges .= '<span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-medium whitespace-nowrap">' . e(cbtGetKelasName($code, $kelasList)) . '</span>';
        }
        return '<div class="flex flex-wrap gap-1 max-w-[200px]">' . $badges . '</div>';
    }

    function cbtRenderSyncBanner(string $label): string
    {
        return '<div class="mb-5 bg-sky-50/80 px-4 py-3 rounded-xl flex flex-wrap items-center justify-between gap-3">' .
            '<p class="text-sm text-sky-900">Tersinkronisasi otomatis dengan menu <strong class="font-semibold">' . e($label) . '</strong> aplikasi saat ini.</p>' .
            '<button type="button" id="cbtSyncBtn" class="inline-flex items-center gap-1.5 bg-white hover:bg-sky-100/70 text-sky-700 font-semibold text-xs px-3.5 py-2 rounded-lg shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60">' .
            '<i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Sinkronkan Sekarang</span></button>' .
            '</div>';
    }

    function cbtRenderTableHtml(array $headers, string $rowsHtml, string $emptyMsg): string
    {
        $ths = '';
        $total = count($headers);
        foreach ($headers as $idx => $h) {
            $round = $idx === 0 ? ' rounded-l-xl' : ($idx === $total - 1 ? ' rounded-r-xl text-right' : '');
            $ths .= '<th class="px-4 py-3' . $round . '">' . e((string)$h) . '</th>';
        }
        $body = $rowsHtml !== ''
            ? $rowsHtml
            : '<tr><td colspan="' . $total . '" class="px-4 py-10 text-center text-sm text-slate-500">' . e($emptyMsg) . '</td></tr>';

        return '<div class="overflow-x-auto"><table class="w-full text-sm text-left">' .
            '<thead class="bg-slate-50/90 text-slate-500 text-xs font-semibold"><tr>' . $ths . '</tr></thead>' .
            '<tbody class="divide-y divide-slate-100">' . $body . '</tbody></table></div>';
    }

    function cbtNormalizeMediaSrc(?string $raw): string
    {
        $u = trim((string)($raw ?? ''));
        if ($u === '') {
            return '';
        }
        return function_exists('normalizeMediaUrl') ? normalizeMediaUrl($u) : $u;
    }

    function cbtIsRenderableMediaUrl(?string $raw): bool
    {
        $u = cbtNormalizeMediaSrc($raw);
        if ($u === '') {
            return false;
        }
        if (preg_match('/^(javascript|vbscript|file):/i', $u)) {
            return false;
        }
        if (stripos($u, 'data:') === 0) {
            return (bool)preg_match('/^data:(image|audio|video)\/[a-z0-9.+-]+;base64,/i', $u);
        }
        if (preg_match('/^https?:\/\//i', $u)) {
            return true;
        }
        return !preg_match('/^[a-z][a-z0-9+.-]*:/i', $u);
    }

    function cbtRenderMediaBlockHtml(?string $rawUrl, string $kind = 'image', string $cls = 'max-h-72 max-w-full rounded-xl border border-slate-200 bg-white object-contain'): string
    {
        $url = cbtNormalizeMediaSrc($rawUrl);
        if ($url === '' || !cbtIsRenderableMediaUrl($url)) {
            return '';
        }
        if ($kind === 'audio') {
            return '<div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5"><audio controls preload="metadata" src="' . e($url) . '" class="w-full max-w-md h-9"></audio></div>';
        }
        if ($kind === 'video') {
            return '<div class="bg-slate-900 rounded-xl overflow-hidden max-w-xl"><video controls preload="metadata" src="' . e($url) . '" class="w-full max-h-80"></video></div>';
        }
        return '<img src="' . e($url) . '" alt="Lampiran soal" loading="lazy" referrerpolicy="no-referrer" class="' . e($cls) . '" onerror="this.style.display=\'none\';if(this.nextElementSibling)this.nextElementSibling.style.display=\'inline-flex\';">' .
            '<span style="display:none" class="items-center gap-1.5 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-lg text-xs text-slate-500 font-mono">' . e($url) . '</span>';
    }

    function cbtRenderMathSpan(?string $raw, string $class = 'cbt-math-content'): string
    {
        $s = (string)($raw ?? '');
        return '<span class="' . e($class) . '" data-math-raw="' . e($s) . '">' . e($s) . '</span>';
    }
}
?>
<script>
(function () {
  if (window.CBT_APP) return;

  function esc(v) {
    return String(v ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function refreshIcons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      try { window.lucide.createIcons(); } catch (_) {}
    }
  }

  function normalizeMediaUrlJs(raw) {
    const u = String(raw || '').trim();
    if (!u) return '';
    const mExp = u.match(/^(?:\.?\/)?(?:sekolahku\/)?api\/media-library\/drive\/([A-Za-z0-9_-]{10,120})$/i);
    if (mExp && mExp[1]) return 'api.php?action=media_drive_file&id=' + encodeURIComponent(mExp[1]);
    const mPhp = u.match(/^(?:\.?\/)?(?:sekolahku\/)?api\.php\?[^#]*action=media_drive_file&id=([A-Za-z0-9_-]{10,120})$/i);
    if (mPhp && mPhp[1]) return 'api.php?action=media_drive_file&id=' + encodeURIComponent(mPhp[1]);
    const mDrv = u.match(/^https?:\/\/(?:drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:[^#]*&)?id=|thumbnail\?(?:[^#]*&)?id=)|lh3\.googleusercontent\.com\/d\/)([A-Za-z0-9_-]{10,120})/i);
    if (mDrv && mDrv[1]) return 'api.php?action=media_drive_file&id=' + encodeURIComponent(mDrv[1]);
    return u;
  }

  function isSafeMediaUrl(raw) {
    const u = normalizeMediaUrlJs(raw);
    if (!u) return false;
    const low = u.toLowerCase();
    if (low.startsWith('javascript:') || low.startsWith('vbscript:') || low.startsWith('file:')) return false;
    if (low.startsWith('data:')) return /^data:(image|audio|video)\/[a-z0-9.+-]+;base64,/i.test(u);
    if (low.startsWith('http://') || low.startsWith('https://')) return true;
    return !/^[a-z][a-z0-9+.-]*:/i.test(u);
  }

  function renderMediaBlock(rawUrl, kind, cls) {
    const url = normalizeMediaUrlJs(rawUrl);
    if (!url || !isSafeMediaUrl(url)) return '';
    if (kind === 'audio') {
      return '<div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5"><audio controls preload="metadata" src="' + esc(url) + '" class="w-full max-w-md h-9"></audio></div>';
    }
    if (kind === 'video') {
      return '<div class="bg-slate-900 rounded-xl overflow-hidden max-w-xl"><video controls preload="metadata" src="' + esc(url) + '" class="w-full max-h-80"></video></div>';
    }
    return '<img src="' + esc(url) + '" alt="Lampiran soal" loading="lazy" referrerpolicy="no-referrer" class="' + (cls || 'max-h-72 max-w-full rounded-xl border border-slate-200 bg-white object-contain') + '" onerror="this.style.display=\'none\';if(this.nextElementSibling)this.nextElementSibling.style.display=\'inline-flex\';">' +
      '<span style="display:none" class="items-center gap-1.5 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-lg text-xs text-slate-500 font-mono">' + esc(url) + '</span>';
  }

  function renderMathText(input) {
    const src = String(input ?? '');
    if (!src) return '';
    const renderLatex = function (tex, displayMode) {
      if (window.katex && typeof window.katex.renderToString === 'function') {
        try {
          return window.katex.renderToString(tex, {
            displayMode: !!displayMode,
            throwOnError: false,
            strict: false,
            trust: false,
            output: 'html'
          });
        } catch (_) {}
      }
      return '<code>' + esc(displayMode ? '$$' + tex + '$$' : '$' + tex + '$') + '</code>';
    };
    const tokens = [];
    let i = 0;
    let buf = '';
    const flush = function () {
      if (buf) { tokens.push(esc(buf)); buf = ''; }
    };
    let foundDelimited = false;
    while (i < src.length) {
      if (src[i] === '$' && src[i + 1] === '$') {
        const end = src.indexOf('$$', i + 2);
        if (end !== -1 && end > i + 2) {
          flush();
          foundDelimited = true;
          tokens.push('<span class="block my-2 overflow-x-auto">' + renderLatex(src.slice(i + 2, end).trim(), true) + '</span>');
          i = end + 2;
          continue;
        }
      }
      if (src[i] === '\\' && src[i + 1] === '[') {
        const end = src.indexOf('\\]', i + 2);
        if (end !== -1 && end > i + 2) {
          flush();
          foundDelimited = true;
          tokens.push('<span class="block my-2 overflow-x-auto">' + renderLatex(src.slice(i + 2, end).trim(), true) + '</span>');
          i = end + 2;
          continue;
        }
      }
      if (src[i] === '\\' && src[i + 1] === '(') {
        const end = src.indexOf('\\)', i + 2);
        if (end !== -1 && end > i + 2) {
          flush();
          foundDelimited = true;
          tokens.push(renderLatex(src.slice(i + 2, end).trim(), false));
          i = end + 2;
          continue;
        }
      }
      if (src[i] === '$' && src[i + 1] !== '$' && src[i + 1] !== ' ' && src[i + 1] !== '\n') {
        let j = i + 1;
        while (j < src.length && src[j] !== '\n') {
          if (src[j] === '$' && src[j - 1] !== '\\') break;
          j++;
        }
        if (j < src.length && src[j] === '$' && src[j - 1] !== ' ' && j > i + 1) {
          const inner = src.slice(i + 1, j);
          const looksCurrency = /^\d+([.,]\d+)?\s+[a-zA-Z]/.test(inner);
          if (!looksCurrency) {
            flush();
            foundDelimited = true;
            tokens.push(renderLatex(inner, false));
            i = j + 1;
            continue;
          }
        }
      }
      buf += src[i];
      i++;
    }
    if (!foundDelimited && /\\(?:frac|dfrac|tfrac|sqrt|sum|prod|int|lim|sin|cos|tan|log|ln|times|div|cdot|pm|mp|le|ge|leq|geq|neq|approx|infty|alpha|beta|gamma|delta|theta|pi|sigma|Delta|Omega|angle|perp|parallel|triangle|vec|hat|bar|overline|underline|begin|left|right|rightarrow|Rightarrow|Leftrightarrow|in|cup|cap|emptyset|text|circ)\b/.test(src)) {
      return '<span class="inline-block align-middle">' + renderLatex(src.trim(), false) + '</span>';
    }
    flush();
    return tokens.join('');
  }

  function upgradePhpMathBlocks(root) {
    const scope = root || document;
    scope.querySelectorAll('.cbt-math-content[data-math-raw]').forEach(function (el) {
      const raw = el.getAttribute('data-math-raw') || '';
      if (raw !== '') {
        el.innerHTML = renderMathText(raw);
      }
    });
  }

  async function uploadCbtMediaFile(file) {
    const fd = new FormData();
    fd.append('file', file);
    const res = await fetch('api_cbt.php?action=upload_media', { method: 'POST', credentials: 'same-origin', body: fd });
    const json = await res.json();
    if (!res.ok) throw new Error(json.error || 'Gagal mengunggah media.');
    return json;
  }

  const MATH_PALETTE = [
    {
      name: 'Dasar & Pecahan',
      items: [
        { label: 'a/b', tex: '\\frac{a}{b}' }, { label: 'x²', tex: 'x^{2}' }, { label: 'xⁿ', tex: 'x^{n}' },
        { label: 'xᵢ', tex: 'x_{i}' }, { label: '√x', tex: '\\sqrt{x}' }, { label: 'ⁿ√x', tex: '\\sqrt[n]{x}' },
        { label: '(a/b)', tex: '\\left(\\frac{a}{b}\\right)' }, { label: '|x|', tex: '|x|' }
      ]
    },
    {
      name: 'Operasi & Relasi',
      items: [
        { label: '×', tex: '\\times' }, { label: '÷', tex: '\\div' }, { label: '±', tex: '\\pm' },
        { label: '≠', tex: '\\neq' }, { label: '≤', tex: '\\leq' }, { label: '≥', tex: '\\geq' },
        { label: '≈', tex: '\\approx' }, { label: '∞', tex: '\\infty' }, { label: '→', tex: '\\rightarrow' }, { label: '⇒', tex: '\\Rightarrow' }
      ]
    },
    {
      name: 'Aljabar & Kalkulus',
      items: [
        { label: '∑', tex: '\\sum_{i=1}^{n} x_{i}' }, { label: '∫', tex: '\\int_{a}^{b} f(x)\\,dx' },
        { label: 'lim', tex: '\\lim_{x \\to \\infty} f(x)' }, { label: 'log', tex: '\\log_{a}(b)' },
        { label: 'sin', tex: '\\sin(\\theta)' }, { label: 'cos', tex: '\\cos(\\theta)' }, { label: 'tan', tex: '\\tan(\\theta)' },
        { label: 'Matriks', tex: '\\begin{pmatrix} a & b \\\\ c & d \\end{pmatrix}' }
      ]
    },
    {
      name: 'Yunani & Geometri',
      items: [
        { label: 'π', tex: '\\pi' }, { label: 'θ', tex: '\\theta' }, { label: 'α', tex: '\\alpha' },
        { label: 'β', tex: '\\beta' }, { label: 'Δ', tex: '\\Delta' }, { label: 'λ', tex: '\\lambda' },
        { label: '°', tex: '^{\\circ}' }, { label: '∠', tex: '\\angle' }, { label: '△', tex: '\\triangle' }, { label: '⊥', tex: '\\perp' }, { label: '∥', tex: '\\parallel' }
      ]
    }
  ];

  function openMathEquationModal(targetEl, targetLabel) {
    if (!targetEl) return;
    const old = document.getElementById('cbtMathEqModal');
    if (old) old.remove();
    let activeCat = 0;
    let displayMode = false;
    const wrap = document.createElement('div');
    wrap.id = 'cbtMathEqModal';
    wrap.className = 'fixed inset-0 z-[120] bg-slate-900/50 backdrop-blur-[2px] flex items-center justify-center p-4';
    wrap.innerHTML =
      '<div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-xl w-full overflow-hidden">' +
      '<div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">' +
      '<div><h4 class="font-bold text-sm text-slate-900">Editor Rumus Matematika (LaTeX / KaTeX)</h4>' +
      '<p class="text-xs text-slate-500 mt-0.5">Target: ' + esc(targetLabel || 'Pertanyaan') + '</p></div>' +
      '<button type="button" id="cbtEqClose" class="text-slate-400 hover:text-slate-700 text-lg px-2 cursor-pointer">&times;</button></div>' +
      '<div class="p-5 space-y-4">' +
      '<div id="cbtEqTabs" class="flex flex-wrap gap-1.5"></div>' +
      '<div id="cbtEqPalette" class="grid grid-cols-4 sm:grid-cols-5 gap-1.5"></div>' +
      '<div><label class="block text-xs font-medium text-slate-600 mb-1">Kode LaTeX</label>' +
      '<textarea id="cbtEqInput" rows="2" placeholder="Contoh: \\frac{-b \\pm \\sqrt{b^2 - 4ac}}{2a}" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm font-mono outline-none"></textarea></div>' +
      '<div class="flex items-center gap-3 text-xs">' +
      '<label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="radio" name="cbtEqMode" value="inline" checked> Inline (<code>$...$</code>)</label>' +
      '<label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="radio" name="cbtEqMode" value="display"> Blok Tengah (<code>$$...$$</code>)</label>' +
      '</div>' +
      '<div class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 min-h-[56px] flex items-center justify-center text-base text-slate-900" id="cbtEqPreview"><span class="text-xs text-slate-400">Pratinjau rumus muncul di sini</span></div>' +
      '</div>' +
      '<div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">' +
      '<button type="button" id="cbtEqCancel" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70 rounded-xl cursor-pointer">Batal</button>' +
      '<button type="button" id="cbtEqInsert" class="px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl cursor-pointer">Sisipkan Rumus</button>' +
      '</div></div>';
    document.body.appendChild(wrap);
    const inp = wrap.querySelector('#cbtEqInput');
    const prev = wrap.querySelector('#cbtEqPreview');
    const tabs = wrap.querySelector('#cbtEqTabs');
    const pal = wrap.querySelector('#cbtEqPalette');
    const updatePreview = function () {
      const val = inp.value.trim();
      if (!val) {
        prev.innerHTML = '<span class="text-xs text-slate-400">Pratinjau rumus muncul di sini</span>';
        return;
      }
      prev.innerHTML = renderMathText(displayMode ? '$$' + val + '$$' : '$' + val + '$');
    };
    const renderPalette = function () {
      tabs.innerHTML = MATH_PALETTE.map(function (c, idx) {
        return '<button type="button" data-eq-cat="' + idx + '" class="px-2.5 py-1 text-xs font-semibold rounded-lg cursor-pointer ' + (idx === activeCat ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200') + '">' + esc(c.name) + '</button>';
      }).join('');
      pal.innerHTML = MATH_PALETTE[activeCat].items.map(function (it) {
        return '<button type="button" data-eq-tex="' + esc(it.tex) + '" class="px-2 py-2 bg-slate-50 hover:bg-indigo-50 border border-slate-200 hover:border-indigo-300 rounded-xl text-xs font-semibold text-slate-800 cursor-pointer">' + esc(it.label) + '</button>';
      }).join('');
      tabs.querySelectorAll('[data-eq-cat]').forEach(function (b) {
        b.onclick = function () { activeCat = Number(b.dataset.eqCat) || 0; renderPalette(); };
      });
      pal.querySelectorAll('[data-eq-tex]').forEach(function (b) {
        b.onclick = function () {
          const s = inp.selectionStart ?? inp.value.length;
          const e = inp.selectionEnd ?? inp.value.length;
          const tex = b.dataset.eqTex || '';
          inp.value = inp.value.slice(0, s) + tex + inp.value.slice(e);
          inp.focus();
          inp.setSelectionRange(s + tex.length, s + tex.length);
          updatePreview();
        };
      });
    };
    renderPalette();
    inp.oninput = updatePreview;
    wrap.querySelectorAll('input[name="cbtEqMode"]').forEach(function (r) {
      r.onchange = function () { displayMode = r.value === 'display'; updatePreview(); };
    });
    const close = function () { wrap.remove(); };
    wrap.querySelector('#cbtEqClose').onclick = close;
    wrap.querySelector('#cbtEqCancel').onclick = close;
    wrap.querySelector('#cbtEqInsert').onclick = function () {
      const tex = inp.value.trim();
      if (!tex) { close(); return; }
      const snippet = displayMode ? '$$' + tex + '$$' : '$' + tex + '$';
      const s = targetEl.selectionStart ?? targetEl.value.length;
      const e = targetEl.selectionEnd ?? targetEl.value.length;
      targetEl.value = targetEl.value.slice(0, s) + snippet + targetEl.value.slice(e);
      targetEl.dispatchEvent(new Event('input', { bubbles: true }));
      targetEl.focus();
      close();
    };
    inp.focus();
  }

  async function cbtApi(action, opts) {
    const reqOpts = Object.assign({ credentials: 'same-origin' }, opts || {});
    const isFormData = (typeof FormData !== 'undefined') && (reqOpts.body instanceof FormData);
    reqOpts.headers = Object.assign(
      { 'Accept': 'application/json' },
      isFormData ? {} : { 'Content-Type': 'application/json' },
      reqOpts.headers || {}
    );
    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
    const timeoutMs = reqOpts.timeoutMs || 25000;
    let timerId = null;
    if (controller && !reqOpts.signal) {
      reqOpts.signal = controller.signal;
      timerId = setTimeout(function () { controller.abort(); }, timeoutMs);
    }
    delete reqOpts.timeoutMs;

    let res;
    try {
      const rawAction = String(action || '').replace(/^\?/, '');
      const sepMatch = rawAction.match(/[&?]/);
      const actionName = sepMatch ? rawAction.slice(0, sepMatch.index) : rawAction;
      const rawQuery = sepMatch ? rawAction.slice(sepMatch.index + 1) : '';
      const apiUrl = 'api_cbt.php?action=' + encodeURIComponent(actionName) + (rawQuery ? '&' + rawQuery : '');
      res = await fetch(apiUrl, reqOpts);
    } catch (netErr) {
      if (timerId) clearTimeout(timerId);
      const isAbort = netErr && netErr.name === 'AbortError';
      const err = new Error(isAbort ? 'Permintaan ke server CBT terlalu lama. Silakan coba lagi.' : 'Tidak dapat terhubung ke server CBT. Periksa koneksi lalu coba lagi.');
      err.status = 0;
      throw err;
    }
    if (timerId) clearTimeout(timerId);

    const rawText = await res.text();
    let json = null;
    if (rawText) {
      try { json = JSON.parse(rawText); } catch (_) { json = null; }
    }
    if (!res.ok) {
      const fallbackMsg = res.status === 401
        ? 'Sesi login telah berakhir. Silakan login kembali.'
        : (res.status === 403
          ? 'Akun Anda tidak memiliki akses ke halaman CBT ini.'
          : 'Permintaan CBT gagal (HTTP ' + res.status + ').');
      const err = new Error((json && json.error) ? String(json.error) : fallbackMsg);
      err.status = res.status;
      err.isAuthError = res.status === 401;
      throw err;
    }
    if (json === null) {
      const err = new Error('Respon server CBT tidak valid. Kemungkinan sesi berakhir atau terjadi gangguan server.');
      err.status = res.status;
      throw err;
    }
    return json;
  }

  function cbtFlash(msg, type) {
    const tone = type === 'error' ? 'error' : 'success';
    if (window.SKSD && typeof window.SKSD.toast === 'function') {
      window.SKSD.toast(msg, tone);
      return;
    }
    const existing = document.getElementById('cbtInlineToast');
    if (existing) existing.remove();
    const div = document.createElement('div');
    div.id = 'cbtInlineToast';
    div.className = 'fixed bottom-5 right-5 z-[110] text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-lg ' +
      (tone === 'error' ? 'bg-rose-600' : 'bg-emerald-600');
    div.textContent = msg;
    document.body.appendChild(div);
    setTimeout(function () { if (div.parentNode) div.remove(); }, 3500);
  }

  function cbtReloadWithFlash(msg, tone, targetUrl) {
    try {
      sessionStorage.setItem('sksd_cbt_flash', JSON.stringify({ msg: String(msg || ''), tone: tone || 'success' }));
    } catch (_) {}
    if (targetUrl) {
      window.location.href = targetUrl;
    } else {
      window.location.reload();
    }
  }

  function cbtShowConfirmModal(opts) {
    const existing = document.getElementById('cbtDynamicConfirmModal');
    if (existing) existing.remove();
    const wrap = document.createElement('div');
    wrap.id = 'cbtDynamicConfirmModal';
    wrap.className = 'fixed inset-0 z-[100] bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4';
    wrap.innerHTML =
      '<div class="w-full max-w-md bg-white border border-slate-200 rounded-2xl shadow-2xl overflow-hidden">' +
      '<div class="px-6 pt-6 pb-4 flex items-start justify-between gap-4">' +
      '<div class="flex items-start gap-3.5">' +
      '<div class="w-11 h-11 rounded-xl bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center shrink-0 font-bold text-lg">!</div>' +
      '<div><h3 class="text-base font-bold text-slate-900 leading-snug">' + esc(opts.title || 'Konfirmasi Penghapusan Data') + '</h3>' +
      '<p class="text-xs text-slate-500 mt-0.5">Pemberitahuan sebelum data terhapus</p></div>' +
      '</div></div>' +
      '<div class="px-6 pb-5 space-y-3">' +
      '<p class="text-sm text-slate-700 leading-relaxed">' + esc(opts.message || 'Apakah Anda yakin ingin menghapus data ini?') + '</p>' +
      (opts.itemName ? '<div class="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 break-words">' + esc(opts.itemName) + '</div>' : '') +
      '<div class="px-3.5 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 leading-relaxed">' + esc(opts.warningText || 'Pastikan Anda sudah memeriksa kembali. Data yang dihapus akan hilang dari daftar aktif.') + '</div>' +
      '</div>' +
      '<div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">' +
      '<button type="button" id="cbtDynCancelBtn" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-xl cursor-pointer">Batal</button>' +
      '<button type="button" id="cbtDynConfirmBtn" class="px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-xs cursor-pointer">' + esc(opts.confirmLabel || 'Ya, Hapus') + '</button>' +
      '</div></div>';
    document.body.appendChild(wrap);
    document.getElementById('cbtDynCancelBtn').onclick = function () { wrap.remove(); };
    wrap.onclick = function (ev) { if (ev.target === wrap) wrap.remove(); };
    const okBtn = document.getElementById('cbtDynConfirmBtn');
    okBtn.onclick = async function () {
      okBtn.disabled = true;
      okBtn.textContent = 'Memproses...';
      try {
        await opts.onConfirm();
        wrap.remove();
      } catch (err) {
        cbtFlash((err && err.message) ? err.message : 'Gagal memproses permintaan.', 'error');
        okBtn.disabled = false;
        okBtn.textContent = opts.confirmLabel || 'Ya, Hapus';
      }
    };
  }

  function bindSyncBtn() {
    const sb = document.getElementById('cbtSyncBtn');
    if (sb) {
      sb.onclick = async function () {
        sb.disabled = true;
        sb.innerHTML = '<i data-lucide="refresh-cw" class="w-3.5 h-3.5 animate-spin"></i><span>Menyinkronkan...</span>';
        refreshIcons();
        try {
          const res = await cbtApi('sync_master', { method: 'POST' });
          const counts = (res && res.counts) || {};
          cbtReloadWithFlash('Data tersinkron (' + (counts.kelas ?? 0) + ' kelas, ' + (counts.mapel ?? 0) + ' mapel, ' + (counts.siswa ?? 0) + ' siswa).');
        } catch (err) {
          cbtFlash((err && err.message) ? err.message : 'Gagal menyinkronkan data CBT.', 'error');
          sb.disabled = false;
          sb.innerHTML = '<i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Sinkronkan Sekarang</span>';
          refreshIcons();
        }
      };
    }
  }

  function bindTingkatKelasNav(opts) {
    const cfg = opts || {};
    const selT = document.getElementById('cbtFilterTingkat');
    const selK = document.getElementById('cbtFilterKelas');
    if (selT) {
      selT.onchange = function () {
        const url = new URL(window.location.href);
        if (selT.value) url.searchParams.set('tingkat', selT.value);
        else url.searchParams.delete('tingkat');
        url.searchParams.delete('kelas');
        if (typeof cfg.beforeNavigate === 'function') cfg.beforeNavigate(url);
        window.location.href = url.toString();
      };
    }
    if (selK) {
      selK.onchange = function () {
        const url = new URL(window.location.href);
        if (selT && selT.value) url.searchParams.set('tingkat', selT.value);
        if (selK.value) url.searchParams.set('kelas', selK.value);
        else url.searchParams.delete('kelas');
        if (typeof cfg.beforeNavigate === 'function') cfg.beforeNavigate(url);
        window.location.href = url.toString();
      };
    }
  }

  async function copyText(text) {
    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
      await navigator.clipboard.writeText(text);
      return;
    }
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); } finally { ta.remove(); }
  }

  window.CBT_APP = {
    esc: esc,
    refreshIcons: refreshIcons,
    normalizeMediaUrl: normalizeMediaUrlJs,
    isSafeMediaUrl: isSafeMediaUrl,
    renderMediaBlock: renderMediaBlock,
    renderMathText: renderMathText,
    upgradePhpMathBlocks: upgradePhpMathBlocks,
    uploadCbtMediaFile: uploadCbtMediaFile,
    openMathEquationModal: openMathEquationModal,
    cbtApi: cbtApi,
    cbtFlash: cbtFlash,
    cbtReloadWithFlash: cbtReloadWithFlash,
    cbtShowConfirmModal: cbtShowConfirmModal,
    bindSyncBtn: bindSyncBtn,
    bindTingkatKelasNav: bindTingkatKelasNav,
    copyText: copyText
  };

  document.addEventListener('DOMContentLoaded', function () {
    upgradePhpMathBlocks(document);
    refreshIcons();
    try {
      const rawFlash = sessionStorage.getItem('sksd_cbt_flash');
      if (rawFlash) {
        sessionStorage.removeItem('sksd_cbt_flash');
        const parsed = JSON.parse(rawFlash);
        if (parsed && parsed.msg) {
          cbtFlash(parsed.msg, parsed.tone || 'success');
        }
      }
    } catch (_) {}
  });
})();
</script>
