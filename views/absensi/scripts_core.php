<script>
const ABS_CLASSES = <?= json_encode($classes, JSON_UNESCAPED_UNICODE) ?>;
const ABS_STUDENTS = <?= json_encode($students, JSON_UNESCAPED_UNICODE) ?>;
let ABS_ABSENCES = <?= json_encode($absences, JSON_UNESCAPED_UNICODE) ?>;
let ABS_FULL = <?= json_encode($fullAttendance, JSON_UNESCAPED_UNICODE) ?>;
let ABS_TRUANCY = <?= json_encode($truancies, JSON_UNESCAPED_UNICODE) ?>;
const ABS_TODAY = <?= json_encode($today) ?>;
const ABS_DEFAULT_GRADE = <?= json_encode($defaultGrade) ?>;
const ABS_DEFAULT_ENTRY_DATE = <?= json_encode($defaultEntryDate) ?>;
const ABS_STATUS_DATE = <?= json_encode($statusDate) ?>;
const ABS_FILTER_GRADE = <?= json_encode($filterGrade) ?>;
const ABS_FILTER_CLASS = <?= json_encode($filterClassId) ?>;
const ABS_FILTER_STATUS = <?= json_encode($filterStatus) ?>;
const ABS_FILTER_DATE = <?= json_encode($filterDate) ?>;
const ABS_LOCK_CLASS = <?= $isLockClass ? 'true' : 'false' ?>;
const ABS_LOCKED_CLASS_ID = <?= json_encode($lockedClassId) ?>;
const ABS_IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
const ABS_CAN_MANAGE = <?= $canManage ? 'true' : 'false' ?>;
const ABS_SELECTED_MONTH = <?= json_encode($selectedMonth) ?>;
const ABS_MONTH_LABEL = <?= json_encode($formatMonthLabel($selectedMonth)) ?>;
const ABS_SELECTED_AY = <?= json_encode($selectedAy) ?>;
const ABS_SEMESTER_FILTER = <?= json_encode($semesterFilter) ?>;
const ABS_SECTION = <?= json_encode($absSection) ?>;
const ABS_EDIT_ABSENCE_ID = <?= json_encode($editAbsenceId) ?>;
const ABS_EDIT_FULL_ID = <?= json_encode($editFullId) ?>;
const ABS_EDIT_MBOLOS_ID = <?= json_encode($editMbolosId) ?>;
const ABS_PRESELECT_GRADE = <?= json_encode($gradeParamProvided ? $rawGradeParam : '') ?>;
const ABS_PRESELECT_CLASS = <?= json_encode($classParamProvided ? $rawClassParam : '') ?>;
const ABS_GRADE_LEVELS = <?= json_encode($gradeLevels, JSON_UNESCAPED_UNICODE) ?>;

const ABS_CAL_HOLIDAYS_INIT = <?= json_encode(
    ($absSection === 'kalender' && isset($holidayData)) ? $holidayData : ['year' => (int)date('Y'), 'holidays' => [], 'source' => 'Offline'],
    JSON_UNESCAPED_UNICODE
) ?>;

function escHtml(str) {
  return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function getClassesForGrade(grade) {
  let list = (!grade || grade === 'ALL')
    ? ABS_CLASSES.slice()
    : ABS_CLASSES.filter(c => c.gradeLevel === grade);
  if (ABS_LOCK_CLASS && ABS_LOCKED_CLASS_ID) {
    const onlyLocked = list.filter(c => c.id === ABS_LOCKED_CLASS_ID);
    if (onlyLocked.length > 0) return onlyLocked;
  }
  return list;
}

function populateClassSelectOptions(selectEl, grade, includeAllOption, selectedValue) {
  if (!selectEl) return;
  const list = getClassesForGrade(grade);
  let html = '';
  if (includeAllOption && !ABS_LOCK_CLASS) {
    const allLabel = (!grade || grade === 'ALL') ? 'Semua Kelas' : ('Semua Kelas (' + grade + ')');
    html += `<option value="ALL">${escHtml(allLabel)}</option>`;
  }
  if (list.length === 0 && !includeAllOption) {
    html += '<option value="">-- Tidak ada kelas --</option>';
  }
  list.forEach(c => {
    html += `<option value="${escHtml(c.id)}">${escHtml(c.name)}</option>`;
  });
  selectEl.innerHTML = html;
  if (selectedValue && Array.from(selectEl.options).some(o => o.value === selectedValue)) {
    selectEl.value = selectedValue;
  } else if (selectEl.options.length > 0) {
    selectEl.selectedIndex = 0;
  }
}

function showMsg(id, ok, text) {
  const box = document.getElementById(id);
  if (!box) return;
  box.className = ok
    ? 'text-xs rounded-lg p-3 bg-emerald-50 border border-emerald-200 text-emerald-800'
    : 'text-xs rounded-lg p-3 bg-rose-50 border border-rose-200 text-rose-800';
  box.textContent = text;
  box.classList.remove('hidden');
}

function refreshIcons() {
  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }
}

// ---------- TOP FILTER BAR ----------
function onTopGradeChange() {
  const gradeEl = document.getElementById('top-grade-level');
  const classEl = document.getElementById('top-class-id');
  if (gradeEl && classEl && !ABS_LOCK_CLASS) {
    const allLabel = gradeEl.value === 'ALL' ? 'Semua Kelas' : ('Semua Kelas (' + gradeEl.value + ')');
    let opt = classEl.querySelector('option[value="ALL"]');
    if (!opt) {
      opt = document.createElement('option');
      opt.value = 'ALL';
      classEl.prepend(opt);
    }
    opt.textContent = allLabel;
    classEl.value = 'ALL';
  }
  document.getElementById('abs-top-filter-form')?.submit();
}

// ---------- ABSENSI KETIDAKHADIRAN FORM ----------
const ABS_NOTE_PRESETS = {
  Sakit: ['Surat Keterangan Dokter', 'Sakit demam (izin orang tua)', 'Rawat jalan / kontrol'],
  Izin: ['Izin acara keluarga', 'Kepentingan mendesak orang tua', 'Dispensasi kegiatan sekolah'],
  Alpha: ['Tanpa keterangan', 'Belum ada konfirmasi orang tua'],
};

function renderAbsNotePresets(st) {
  const wrap = document.getElementById('abs-note-presets');
  if (!wrap) return;
  const presets = ABS_NOTE_PRESETS[st] || ABS_NOTE_PRESETS.Sakit;
  const currentNote = (document.getElementById('abs-note')?.value || '').trim();
  let html = '<span class="text-[11px] text-slate-500 mr-0.5">Isi cepat:</span>';
  presets.forEach((p, idx) => {
    const active = currentNote === p;
    const cls = active
      ? 'bg-amber-600 text-white border-amber-600'
      : 'bg-white text-amber-800 border-amber-200 hover:bg-amber-50';
    html += `<button type="button" onclick="applyAbsNotePreset('${escHtml(st)}', ${idx})" class="px-2 py-0.5 text-[11px] font-semibold rounded-md border transition-colors cursor-pointer whitespace-nowrap shrink-0 ${cls}">${escHtml(p)}</button>`;
  });
  wrap.innerHTML = html;
}

function applyAbsNotePreset(st, idx) {
  const presets = ABS_NOTE_PRESETS[st] || ABS_NOTE_PRESETS.Sakit;
  const val = presets[idx] || '';
  const noteEl = document.getElementById('abs-note');
  if (noteEl && val) {
    noteEl.value = val;
    renderAbsNotePresets(st);
  }
}

function setAbsStatusBtn(st) {
  const input = document.getElementById('abs-status');
  if (input) input.value = st;
  const activeCfg = {
    Sakit: {
      btn: 'bg-gradient-to-br from-sky-500 to-blue-600 border-sky-600 text-white shadow-sm ring-2 ring-sky-300/70',
      icon: 'bg-white/20 text-white',
      desc: 'text-sky-100',
      labelCls: 'text-sky-700',
    },
    Izin: {
      btn: 'bg-gradient-to-br from-amber-500 to-orange-600 border-amber-600 text-white shadow-sm ring-2 ring-amber-300/70',
      icon: 'bg-white/20 text-white',
      desc: 'text-amber-100',
      labelCls: 'text-amber-700',
    },
    Alpha: {
      btn: 'bg-gradient-to-br from-rose-600 to-red-600 border-rose-600 text-white shadow-sm ring-2 ring-rose-300/70',
      icon: 'bg-white/20 text-white',
      desc: 'text-rose-100',
      labelCls: 'text-rose-700',
    },
  };
  const idleCfg = {
    Sakit: {
      btn: 'bg-gradient-to-br from-sky-50/80 via-white to-blue-50/60 border-sky-200 text-sky-900 hover:border-sky-400',
      icon: 'bg-sky-100 text-sky-700',
      desc: 'text-sky-700/80',
    },
    Izin: {
      btn: 'bg-gradient-to-br from-amber-50/80 via-white to-orange-50/60 border-amber-200 text-amber-900 hover:border-amber-400',
      icon: 'bg-amber-100 text-amber-700',
      desc: 'text-amber-700/80',
    },
    Alpha: {
      btn: 'bg-gradient-to-br from-rose-50/80 via-white to-red-50/60 border-rose-200 text-rose-900 hover:border-rose-400',
      icon: 'bg-rose-100 text-rose-700',
      desc: 'text-rose-700/80',
    },
  };
  document.querySelectorAll('.abs-status-btn').forEach(btn => {
    const key = btn.getAttribute('data-abs-status');
    const isSelected = key === st;
    const cfg = isSelected ? activeCfg[key] : idleCfg[key];
    btn.className = 'abs-status-btn flex items-center gap-2.5 p-2.5 rounded-xl border text-left transition-all duration-150 cursor-pointer ' + cfg.btn;
    const iconEl = btn.querySelector('.abs-status-icon');
    if (iconEl) iconEl.className = 'abs-status-icon p-2 rounded-lg shrink-0 transition-colors ' + cfg.icon;
    const descEl = btn.querySelector('.abs-status-desc');
    if (descEl) descEl.className = 'abs-status-desc text-[11px] truncate ' + cfg.desc;
    const chkEl = btn.querySelector('.abs-status-check');
    if (chkEl) chkEl.classList.toggle('hidden', !isSelected);
  });
  const activeLbl = document.getElementById('abs-status-active-label');
  if (activeLbl && activeCfg[st]) {
    activeLbl.textContent = st;
    activeLbl.className = activeCfg[st].labelCls;
  }
  renderAbsNotePresets(st);
}

function renderAbsDateKpis() {
  const dateStr = document.getElementById('abs-date')?.value || ABS_DEFAULT_ENTRY_DATE;
  let sakit = 0;
  let izin = 0;
  let alpha = 0;
  ABS_ABSENCES.forEach(a => {
    if (a.date !== dateStr) return;
    if (a.status === 'Sakit') sakit++;
    else if (a.status === 'Izin') izin++;
    else if (a.status === 'Alpha') alpha++;
  });
  const totalAbsent = sakit + izin + alpha;
  const fullClassSet = new Set(ABS_FULL.filter(f => f.date === dateStr).map(f => f.classId));
  const fullCount = fullClassSet.size;
  const totalClasses = ABS_CLASSES.length;

  const setText = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.textContent = String(val);
  };
  const setWidth = (id, pct) => {
    const el = document.getElementById(id);
    if (el) el.style.width = pct + '%';
  };
  setText('abs-hero-date-absent', `${totalAbsent} tidak hadir (${dateStr})`);
  setText('abs-hero-date-full', `${fullCount} kelas 100%`);
  setText('abs-kpi-sakit-label', `Sakit (${dateStr})`);
  setText('abs-kpi-izin-label', `Izin (${dateStr})`);
  setText('abs-kpi-alpha-label', `Alpha (${dateStr})`);
  setText('abs-kpi-full-label', `Masuk Semua (${dateStr})`);
  setText('abs-kpi-sakit', sakit);
  setText('abs-kpi-izin', izin);
  setText('abs-kpi-alpha', alpha);
  setText('abs-kpi-full', fullCount);

  setWidth('abs-kpi-bar-sakit', totalAbsent > 0 ? Math.max(12, Math.round((sakit / totalAbsent) * 100)) : 8);
  setWidth('abs-kpi-bar-izin', totalAbsent > 0 ? Math.max(12, Math.round((izin / totalAbsent) * 100)) : 8);
  setWidth('abs-kpi-bar-alpha', totalAbsent > 0 ? Math.max(12, Math.round((alpha / totalAbsent) * 100)) : 8);
  setWidth('abs-kpi-bar-full', totalClasses > 0 ? Math.max(8, Math.round((fullCount / Math.max(1, totalClasses)) * 100)) : 8);
}

function populateAbsClassDropdown() {
  const gradeEl = document.getElementById('abs-grade');
  const classEl = document.getElementById('abs-class');
  if (!gradeEl || !classEl) return;
  const list = getClassesForGrade(gradeEl.value);
  const prev = classEl.value;
  classEl.innerHTML = list.length === 0
    ? '<option value="">-- Tidak ada kelas --</option>'
    : list.map(c => `<option value="${escHtml(c.id)}">${escHtml(c.name)}</option>`).join('');
  if (ABS_LOCK_CLASS && ABS_LOCKED_CLASS_ID) {
    classEl.value = ABS_LOCKED_CLASS_ID;
  } else if (list.some(c => c.id === prev)) {
    classEl.value = prev;
  } else if (ABS_PRESELECT_CLASS && list.some(c => c.id === ABS_PRESELECT_CLASS)) {
    classEl.value = ABS_PRESELECT_CLASS;
  } else if (ABS_FILTER_CLASS && ABS_FILTER_CLASS !== 'ALL' && list.some(c => c.id === ABS_FILTER_CLASS)) {
    classEl.value = ABS_FILTER_CLASS;
  }
  populateAbsStudentDropdown();
}

function populateAbsStudentDropdown() {
  const classEl = document.getElementById('abs-class');
  const stuEl = document.getElementById('abs-student');
  if (!classEl || !stuEl) return;
  const cid = classEl.value;
  const list = ABS_STUDENTS.filter(s => s.classId === cid && s.status === 'Aktif');
  const prev = stuEl.value;
  stuEl.innerHTML = list.length === 0
    ? '<option value="">-- Tidak ada siswa aktif --</option>'
    : list.map(s => `<option value="${escHtml(s.id)}">${escHtml(s.name)} (${escHtml(s.nis)})</option>`).join('');
  if (list.some(s => s.id === prev)) {
    stuEl.value = prev;
  }
  checkAbsDuplicateState();
}

function checkAbsDuplicateState() {
  const stuId = document.getElementById('abs-student')?.value || '';
  const dateStr = document.getElementById('abs-date')?.value || '';
  const clsId = document.getElementById('abs-class')?.value || '';
  const replaceId = document.getElementById('abs-replace-id')?.value || '';
  const statusVal = document.getElementById('abs-status')?.value || 'Sakit';
  const banner = document.getElementById('abs-overwrite-banner');
  const textEl = document.getElementById('abs-overwrite-text');
  const loadBtn = document.getElementById('abs-load-existing-btn');
  const cancelBtn = document.getElementById('abs-cancel-edit-btn');
  const submitLabel = document.getElementById('abs-submit-label');
  const submitBtn = document.getElementById('abs-submit-btn');

  if (banner && textEl && submitLabel && submitBtn) {
    const existing = ABS_ABSENCES.find(a => a.studentId === stuId && a.date === dateStr);
    const fullConflict = ABS_FULL.find(f => f.classId === clsId && f.date === dateStr);

    if (existing || replaceId || fullConflict) {
      banner.classList.remove('hidden');
      if (replaceId) {
        textEl.innerHTML = '<span class="font-semibold">Mode Perbaikan / Kirim Ulang:</span> Mengirim ulang akan mengganti catatan lama yang dipilih dengan data terbaru.';
        loadBtn?.classList.add('hidden');
        cancelBtn?.classList.remove('hidden');
      } else if (existing) {
        const stu = ABS_STUDENTS.find(s => s.id === stuId);
        textEl.innerHTML = `<span class="font-semibold">Data sudah tersimpan:</span> ${escHtml(stu ? stu.name : 'Siswa')} sudah tercatat <strong>${escHtml(existing.status)}</strong> pada tanggal <span class="font-mono tabular-nums">${escHtml(dateStr)}</span>${existing.note ? ' (' + escHtml(existing.note) + ')' : ''}. Mengirim ulang akan langsung menimpa data lama.`;
        loadBtn?.classList.remove('hidden');
        cancelBtn?.classList.add('hidden');
      } else if (fullConflict) {
        textEl.innerHTML = `<span class="font-semibold">Data sudah tersimpan:</span> Kelas ini tercatat <strong>Masuk Semua (100%)</strong> pada tanggal <span class="font-mono tabular-nums">${escHtml(dateStr)}</span>. Mengirim ketidakhadiran akan langsung menimpa status Masuk Semua.`;
        loadBtn?.classList.add('hidden');
        cancelBtn?.classList.add('hidden');
      }
      submitLabel.textContent = 'Kirim Ulang & Timpa Data';
      submitBtn.className = 'w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-gradient-to-r from-indigo-600 to-amber-600 hover:from-indigo-700 hover:to-amber-700 disabled:opacity-50 rounded-xl shadow-sm transition-all whitespace-nowrap shrink-0 cursor-pointer';
    } else {
      banner.classList.add('hidden');
      loadBtn?.classList.add('hidden');
      cancelBtn?.classList.add('hidden');
      submitLabel.textContent = 'Simpan Ketidakhadiran';
      submitBtn.className = 'w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-gradient-to-r from-amber-600 via-orange-600 to-rose-600 hover:from-amber-700 hover:via-orange-700 hover:to-rose-700 disabled:opacity-50 rounded-xl shadow-sm transition-all whitespace-nowrap shrink-0 cursor-pointer';
    }
  }

  renderAbsNotePresets(statusVal);
  renderAbsDateKpis();
}

function loadExistingAbsenceIntoForm() {
  const stuId = document.getElementById('abs-student')?.value || '';
  const dateStr = document.getElementById('abs-date')?.value || '';
  const ex = ABS_ABSENCES.find(a => a.studentId === stuId && a.date === dateStr);
  if (!ex) return;
  editAbsenceRow(ex);
}

function editAbsenceRow(item) {
  if (!item) return;
  const cls = ABS_CLASSES.find(c => c.id === item.classId);
  if (cls) {
    document.getElementById('abs-grade').value = cls.gradeLevel;
    populateAbsClassDropdown();
    document.getElementById('abs-class').value = cls.id;
    populateAbsStudentDropdown();
  }
  document.getElementById('abs-student').value = item.studentId;
  document.getElementById('abs-date').value = item.date;
  document.getElementById('abs-note').value = item.note || '';
  document.getElementById('abs-replace-id').value = item.id;
  setAbsStatusBtn(item.status || 'Sakit');
  checkAbsDuplicateState();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function cancelEditAbsence() {
  document.getElementById('abs-replace-id').value = '';
  document.getElementById('abs-note').value = '';
  checkAbsDuplicateState();
}

document.getElementById('abs-grade')?.addEventListener('change', populateAbsClassDropdown);
document.getElementById('abs-class')?.addEventListener('change', populateAbsStudentDropdown);
document.getElementById('abs-form')?.addEventListener('submit', async function (ev) {
  ev.preventDefault();
  const btn = document.getElementById('abs-submit-btn');
  const dateStr = document.getElementById('abs-date').value;
  const classId = document.getElementById('abs-class').value;
  const studentId = document.getElementById('abs-student').value;
  const status = document.getElementById('abs-status').value;
  const note = document.getElementById('abs-note').value.trim();
  const replaceId = document.getElementById('abs-replace-id').value;
  if (!classId || !studentId) {
    showMsg('abs-msg', false, 'Pilih kelas dan siswa yang valid.');
    return;
  }
  btn.disabled = true;
  try {
    const res = await SKSD.post('absences_create', { date: dateStr, classId, studentId, status, note, replaceId });
    SKSD.toast(res.replaced ? 'Catatan ketidakhadiran berhasil dikirim ulang & ditimpa.' : 'Catatan ketidakhadiran berhasil disimpan.', 'success');
    const qs = ABS_EDIT_ABSENCE_ID ? 'index.php?menu=absensi-daftar-tidak-hadir' : window.location.href;
    setTimeout(() => { window.location.href = qs; }, 280);
  } catch (err) {
    showMsg('abs-msg', false, err.message);
    btn.disabled = false;
  }
});

// ---------- FORMULIR CATAT SAKIT, IZIN, ATAU ALPHA HARI INI ----------
function renderTodayAbsNotePresets(st) {
  const wrap = document.getElementById('today-abs-note-presets');
  if (!wrap) return;
  const presets = ABS_NOTE_PRESETS[st] || ABS_NOTE_PRESETS.Sakit;
  const currentNote = (document.getElementById('today-abs-note')?.value || '').trim();
  let html = '<span class="text-[11px] text-slate-500 mr-0.5">Isi cepat:</span>';
  presets.forEach((p, idx) => {
    const active = currentNote === p;
    const cls = active
      ? 'bg-orange-600 text-white border-orange-600'
      : 'bg-white text-orange-800 border-orange-200 hover:bg-orange-50';
    html += `<button type="button" onclick="applyTodayAbsNotePreset('${escHtml(st)}', ${idx})" class="px-2 py-0.5 text-[11px] font-semibold rounded-md border transition-colors cursor-pointer whitespace-nowrap shrink-0 ${cls}">${escHtml(p)}</button>`;
  });
  wrap.innerHTML = html;
}

function applyTodayAbsNotePreset(st, idx) {
  const presets = ABS_NOTE_PRESETS[st] || ABS_NOTE_PRESETS.Sakit;
  const val = presets[idx] || '';
  const noteEl = document.getElementById('today-abs-note');
  if (noteEl && val) {
    noteEl.value = val;
    renderTodayAbsNotePresets(st);
  }
}

function setTodayAbsStatusBtn(st) {
  const input = document.getElementById('today-abs-status');
  if (input) input.value = st;
  const activeCfg = {
    Sakit: {
      btn: 'bg-gradient-to-br from-sky-500 to-blue-600 border-sky-600 text-white shadow-sm ring-2 ring-sky-300/70',
      icon: 'bg-white/20 text-white',
      desc: 'text-sky-100',
      labelCls: 'text-sky-700',
    },
    Izin: {
      btn: 'bg-gradient-to-br from-amber-500 to-orange-600 border-amber-600 text-white shadow-sm ring-2 ring-amber-300/70',
      icon: 'bg-white/20 text-white',
      desc: 'text-amber-100',
      labelCls: 'text-amber-700',
    },
    Alpha: {
      btn: 'bg-gradient-to-br from-rose-600 to-red-600 border-rose-600 text-white shadow-sm ring-2 ring-rose-300/70',
      icon: 'bg-white/20 text-white',
      desc: 'text-rose-100',
      labelCls: 'text-rose-700',
    },
  };
  const idleCfg = {
    Sakit: {
      btn: 'bg-gradient-to-br from-sky-50/80 via-white to-blue-50/60 border-sky-200 text-sky-900 hover:border-sky-400',
      icon: 'bg-sky-100 text-sky-700',
      desc: 'text-sky-700/80',
    },
    Izin: {
      btn: 'bg-gradient-to-br from-amber-50/80 via-white to-orange-50/60 border-amber-200 text-amber-900 hover:border-amber-400',
      icon: 'bg-amber-100 text-amber-700',
      desc: 'text-amber-700/80',
    },
    Alpha: {
      btn: 'bg-gradient-to-br from-rose-50/80 via-white to-red-50/60 border-rose-200 text-rose-900 hover:border-rose-400',
      icon: 'bg-rose-100 text-rose-700',
      desc: 'text-rose-700/80',
    },
  };
  document.querySelectorAll('.today-abs-status-btn').forEach(btn => {
    const key = btn.getAttribute('data-today-abs-status');
    const isSelected = key === st;
    const cfg = isSelected ? activeCfg[key] : idleCfg[key];
    btn.className = 'today-abs-status-btn flex items-center gap-2.5 p-2.5 rounded-xl border text-left transition-all duration-150 cursor-pointer ' + cfg.btn;
    const iconEl = btn.querySelector('.today-abs-status-icon');
    if (iconEl) iconEl.className = 'today-abs-status-icon p-2 rounded-lg shrink-0 transition-colors ' + cfg.icon;
    const descEl = btn.querySelector('.today-abs-status-desc');
    if (descEl) descEl.className = 'today-abs-status-desc text-[11px] truncate ' + cfg.desc;
    const chkEl = btn.querySelector('.today-abs-status-check');
    if (chkEl) chkEl.classList.toggle('hidden', !isSelected);
  });
  const activeLbl = document.getElementById('today-abs-status-active-label');
  if (activeLbl && activeCfg[st]) {
    activeLbl.textContent = st;
    activeLbl.className = activeCfg[st].labelCls;
  }
  renderTodayAbsNotePresets(st);
}

function populateTodayAbsClassDropdown() {
  const gradeEl = document.getElementById('today-abs-grade');
  const classEl = document.getElementById('today-abs-class');
  if (!gradeEl || !classEl) return;
  const list = getClassesForGrade(gradeEl.value);
  const prev = classEl.value;
  classEl.innerHTML = list.length === 0
    ? '<option value="">-- Tidak ada kelas --</option>'
    : list.map(c => `<option value="${escHtml(c.id)}">${escHtml(c.name)}</option>`).join('');
  if (ABS_LOCK_CLASS && ABS_LOCKED_CLASS_ID) {
    classEl.value = ABS_LOCKED_CLASS_ID;
  } else if (list.some(c => c.id === prev)) {
    classEl.value = prev;
  } else if (ABS_PRESELECT_CLASS && list.some(c => c.id === ABS_PRESELECT_CLASS)) {
    classEl.value = ABS_PRESELECT_CLASS;
  } else if (ABS_FILTER_CLASS && ABS_FILTER_CLASS !== 'ALL' && list.some(c => c.id === ABS_FILTER_CLASS)) {
    classEl.value = ABS_FILTER_CLASS;
  }
  populateTodayAbsStudentDropdown();
}

function populateTodayAbsStudentDropdown() {
  const classEl = document.getElementById('today-abs-class');
  const stuEl = document.getElementById('today-abs-student');
  if (!classEl || !stuEl) return;
  const cid = classEl.value;
  const list = ABS_STUDENTS.filter(s => s.classId === cid && s.status === 'Aktif');
  const prev = stuEl.value;
  stuEl.innerHTML = list.length === 0
    ? '<option value="">-- Tidak ada siswa aktif --</option>'
    : list.map(s => `<option value="${escHtml(s.id)}">${escHtml(s.name)} (${escHtml(s.nis)})</option>`).join('');
  if (list.some(s => s.id === prev)) {
    stuEl.value = prev;
  }
  checkTodayAbsDuplicateState();
}

function checkTodayAbsDuplicateState() {
  const stuId = document.getElementById('today-abs-student')?.value || '';
  const clsId = document.getElementById('today-abs-class')?.value || '';
  const replaceId = document.getElementById('today-abs-replace-id')?.value || '';
  const statusVal = document.getElementById('today-abs-status')?.value || 'Sakit';
  const banner = document.getElementById('today-abs-overwrite-banner');
  const textEl = document.getElementById('today-abs-overwrite-text');
  const loadBtn = document.getElementById('today-abs-load-existing-btn');
  const cancelBtn = document.getElementById('today-abs-cancel-edit-btn');
  const submitLabel = document.getElementById('today-abs-submit-label');
  const submitBtn = document.getElementById('today-abs-submit-btn');

  if (banner && textEl && submitLabel && submitBtn) {
    const existing = ABS_ABSENCES.find(a => a.studentId === stuId && a.date === ABS_TODAY);
    const fullConflict = ABS_FULL.find(f => f.classId === clsId && f.date === ABS_TODAY);

    if (existing || replaceId || fullConflict) {
      banner.classList.remove('hidden');
      if (replaceId) {
        textEl.innerHTML = '<span class="font-semibold">Mode Perbaikan Hari Ini:</span> Menyimpan akan memperbarui catatan ketidakhadiran hari ini yang dipilih.';
        loadBtn?.classList.add('hidden');
        cancelBtn?.classList.remove('hidden');
      } else if (existing) {
        const stu = ABS_STUDENTS.find(s => s.id === stuId);
        textEl.innerHTML = `<span class="font-semibold">Data hari ini sudah tersimpan:</span> ${escHtml(stu ? stu.name : 'Siswa')} tercatat <strong>${escHtml(existing.status)}</strong> (${escHtml(ABS_TODAY)})${existing.note ? ' — ' + escHtml(existing.note) : ''}. Menyimpan ulang akan menimpa data lama.`;
        loadBtn?.classList.remove('hidden');
        cancelBtn?.classList.add('hidden');
      } else if (fullConflict) {
        textEl.innerHTML = `<span class="font-semibold">Data hari ini sudah tersimpan:</span> Kelas ini tercatat <strong>Masuk Semua (100%)</strong> pada <span class="font-mono tabular-nums">${escHtml(ABS_TODAY)}</span>. Menyimpan ketidakhadiran akan menimpa status Masuk Semua.`;
        loadBtn?.classList.add('hidden');
        cancelBtn?.classList.add('hidden');
      }
      submitLabel.textContent = 'Perbarui & Timpa Data Hari Ini';
      submitBtn.className = 'w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-gradient-to-r from-indigo-600 to-orange-600 hover:from-indigo-700 hover:to-orange-700 disabled:opacity-50 rounded-xl shadow-sm transition-all whitespace-nowrap shrink-0 cursor-pointer';
    } else {
      banner.classList.add('hidden');
      loadBtn?.classList.add('hidden');
      cancelBtn?.classList.add('hidden');
      submitLabel.textContent = 'Simpan Ketidakhadiran Hari Ini';
      submitBtn.className = 'w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-gradient-to-r from-orange-600 via-amber-600 to-rose-600 hover:from-orange-700 hover:via-amber-700 hover:to-rose-700 disabled:opacity-50 rounded-xl shadow-sm transition-all whitespace-nowrap shrink-0 cursor-pointer';
    }
  }
  renderTodayAbsNotePresets(statusVal);
}

function renderTodayAbsSummaryAndList() {
  const todayRows = ABS_ABSENCES.filter(a => a.date === ABS_TODAY);
  let s = 0, i = 0, al = 0;
  todayRows.forEach(a => {
    if (a.status === 'Sakit') s++;
    else if (a.status === 'Izin') i++;
    else if (a.status === 'Alpha') al++;
  });
  const sumEl = document.getElementById('today-abs-summary');
  if (sumEl) {
    sumEl.innerHTML = `<span class="text-sky-700">S:${s}</span><span class="text-slate-300">&middot;</span><span class="text-amber-700">I:${i}</span><span class="text-slate-300">&middot;</span><span class="text-rose-700">A:${al}</span>`;
  }
  const wrap = document.getElementById('today-abs-list-wrap');
  if (!wrap) return;
  if (todayRows.length === 0) {
    wrap.innerHTML = `<div class="px-3.5 py-2.5 text-[11px] text-slate-600 flex items-center justify-between gap-2"><span>Belum ada catatan Sakit, Izin, atau Alpha untuk hari ini (<span class="font-mono tabular-nums">${escHtml(ABS_TODAY)}</span>).</span></div>`;
    return;
  }
  const badgeMap = {
    Sakit: 'bg-sky-100 text-sky-800 border-sky-200',
    Izin: 'bg-amber-100 text-amber-800 border-amber-200',
    Alpha: 'bg-rose-100 text-rose-800 border-rose-200',
  };
  let rowsHtml = todayRows.map(a => {
    const stu = ABS_STUDENTS.find(x => x.id === a.studentId);
    const cls = ABS_CLASSES.find(c => c.id === a.classId);
    const stCls = badgeMap[a.status] || 'bg-slate-100 text-slate-700 border-slate-200';
    return `<tr class="bg-white hover:bg-orange-50/40 transition-colors">
      <td class="px-3 py-2 font-semibold text-slate-900 whitespace-nowrap">${escHtml(stu ? stu.name : a.studentId)}</td>
      <td class="px-3 py-2 text-slate-600 whitespace-nowrap">${escHtml(cls ? cls.name : '-')}</td>
      <td class="px-3 py-2 text-center whitespace-nowrap"><span class="inline-block px-2 py-0.5 rounded-md border text-[11px] font-bold ${stCls}">${escHtml(a.status)}</span></td>
      <td class="px-3 py-2 text-slate-600 max-w-[220px] truncate">${escHtml(a.note || '—')}</td>
      <td class="px-3 py-2 text-right whitespace-nowrap space-x-1">
        <button type="button" onclick="editTodayAbsenceById('${escHtml(a.id)}')" class="px-2 py-1 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-md cursor-pointer">Edit</button>
        <button type="button" onclick="deleteTodayAbsenceById('${escHtml(a.id)}')" class="px-2 py-1 text-[11px] font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-md cursor-pointer">Hapus</button>
      </td>
    </tr>`;
  }).join('');
  wrap.innerHTML = `<div class="px-3.5 py-2 bg-orange-50/80 border-b border-orange-100 flex items-center justify-between gap-2 text-[11px] font-bold text-orange-950">
    <span>Catatan Tercatat Hari Ini (${todayRows.length} siswa)</span>
    <span class="font-mono tabular-nums text-orange-800">${escHtml(ABS_TODAY)}</span>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-xs">
      <thead class="bg-white/90 text-slate-500 border-b border-orange-100">
        <tr>
          <th class="px-3 py-2 text-left font-semibold">Nama Siswa</th>
          <th class="px-3 py-2 text-left font-semibold">Kelas</th>
          <th class="px-3 py-2 text-center font-semibold">Status</th>
          <th class="px-3 py-2 text-left font-semibold">Keterangan</th>
          <th class="px-3 py-2 text-right font-semibold">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-orange-100/70">${rowsHtml}</tbody>
    </table>
  </div>`;
}

function loadExistingTodayAbsenceIntoForm() {
  const stuId = document.getElementById('today-abs-student')?.value || '';
  const ex = ABS_ABSENCES.find(a => a.studentId === stuId && a.date === ABS_TODAY);
  if (!ex) return;
  editTodayAbsenceById(ex.id);
}

function editTodayAbsenceById(id) {
  const item = ABS_ABSENCES.find(a => a.id === id);
  if (!item) return;
  const cls = ABS_CLASSES.find(c => c.id === item.classId);
  if (cls) {
    document.getElementById('today-abs-grade').value = cls.gradeLevel;
    populateTodayAbsClassDropdown();
    document.getElementById('today-abs-class').value = cls.id;
    populateTodayAbsStudentDropdown();
  }
  document.getElementById('today-abs-student').value = item.studentId;
  document.getElementById('today-abs-note').value = item.note || '';
  document.getElementById('today-abs-replace-id').value = item.id;
  setTodayAbsStatusBtn(item.status || 'Sakit');
  checkTodayAbsDuplicateState();
  document.getElementById('today-abs-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function cancelEditTodayAbsence() {
  document.getElementById('today-abs-replace-id').value = '';
  document.getElementById('today-abs-note').value = '';
  checkTodayAbsDuplicateState();
}

async function deleteTodayAbsenceById(id) {
  if (!id) return;
  try {
    await SKSD.post('absences_delete', { id });
    ABS_ABSENCES = ABS_ABSENCES.filter(a => a.id !== id);
    renderTodayAbsSummaryAndList();
    checkTodayAbsDuplicateState();
    renderAbsDateKpis();
    SKSD.toast('Catatan ketidakhadiran hari ini berhasil dihapus.', 'success');
  } catch (err) {
    showMsg('today-abs-msg', false, err.message || 'Gagal menghapus catatan hari ini.');
  }
}

document.getElementById('today-abs-grade')?.addEventListener('change', populateTodayAbsClassDropdown);
document.getElementById('today-abs-class')?.addEventListener('change', populateTodayAbsStudentDropdown);
document.getElementById('today-abs-form')?.addEventListener('submit', async function (ev) {
  ev.preventDefault();
  const btn = document.getElementById('today-abs-submit-btn');
  const classId = document.getElementById('today-abs-class').value;
  const studentId = document.getElementById('today-abs-student').value;
  const status = document.getElementById('today-abs-status').value;
  const note = document.getElementById('today-abs-note').value.trim();
  const replaceId = document.getElementById('today-abs-replace-id').value;
  if (!classId || !studentId) {
    showMsg('today-abs-msg', false, 'Pilih kelas dan siswa yang valid.');
    return;
  }
  btn.disabled = true;
  try {
    const res = await SKSD.post('absences_create', { date: ABS_TODAY, classId, studentId, status, note, replaceId });
    SKSD.toast(res.replaced ? 'Catatan ketidakhadiran hari ini berhasil diperbarui & ditimpa.' : 'Catatan ketidakhadiran hari ini berhasil disimpan.', 'success');
    setTimeout(() => { window.location.href = window.location.href; }, 280);
  } catch (err) {
    showMsg('today-abs-msg', false, err.message);
    btn.disabled = false;
  }
});

// ---------- DAFTAR SISWA TIDAK HADIR (LIVE FILTER + CHIPS) ----------
function initListAbsSection() {
  const gradeEl = document.getElementById('list-abs-grade');
  const classEl = document.getElementById('list-abs-class');
  if (!gradeEl || !classEl) return;
  populateClassSelectOptions(classEl, gradeEl.value, true, ABS_FILTER_CLASS);
  applyListAbsFilter(false);
}

function handleListAbsGradeChange() {
  const gradeEl = document.getElementById('list-abs-grade');
  const classEl = document.getElementById('list-abs-class');
  if (!gradeEl || !classEl) return;
  populateClassSelectOptions(classEl, gradeEl.value, true, 'ALL');
  applyListAbsFilter(true);
}

function applyListAbsFilter(syncUrl = true) {
  const grade = document.getElementById('list-abs-grade')?.value || ABS_DEFAULT_GRADE;
  const classId = document.getElementById('list-abs-class')?.value || 'ALL';
  const status = document.getElementById('list-abs-status')?.value || 'ALL';
  const dateStr = document.getElementById('list-abs-date')?.value || '';
  const query = (document.getElementById('list-abs-search')?.value || '').trim().toLowerCase();

  const allowedClassIds = new Set(getClassesForGrade(grade).map(c => c.id));
  const rows = Array.from(document.querySelectorAll('#list-abs-tbody tr.list-abs-row'));
  let shown = 0;
  rows.forEach(tr => {
    const rCid = tr.dataset.classId || '';
    const rStatus = tr.dataset.status || '';
    const rDate = tr.dataset.date || '';
    const rSearch = tr.dataset.search || '';
    const okGrade = grade === 'ALL' ? allowedClassIds.has(rCid) : (tr.dataset.grade === grade || allowedClassIds.has(rCid));
    const okClass = classId === 'ALL' || rCid === classId;
    const okStatus = status === 'ALL' || rStatus === status;
    const okDate = !dateStr || rDate === dateStr;
    const okSearch = !query || rSearch.includes(query);
    const vis = okGrade && okClass && okStatus && okDate && okSearch;
    tr.classList.toggle('hidden', !vis);
    if (vis) shown++;
  });

  document.getElementById('list-abs-empty-row')?.classList.toggle('hidden', shown > 0);
  const subEl = document.getElementById('list-abs-subtitle');
  if (subEl) subEl.textContent = `Menampilkan ${shown} catatan ketidakhadiran`;

  const hasReset = ABS_LOCK_CLASS
    ? (status !== 'ALL' || dateStr !== '' || query !== '')
    : (grade !== ABS_DEFAULT_GRADE || classId !== 'ALL' || status !== 'ALL' || dateStr !== '' || query !== '');
  document.getElementById('list-abs-reset-btn')?.classList.toggle('hidden', !hasReset);

  // Active chips
  const chipsWrap = document.getElementById('list-abs-active-chips');
  if (chipsWrap) {
    const chips = [];
    if (!ABS_LOCK_CLASS && grade !== 'ALL') {
      chips.push(`<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-amber-200 text-amber-800 font-medium">Tingkat: ${escHtml(grade)} <button type="button" onclick="clearListAbsChip('grade')" class="hover:text-amber-950 font-bold cursor-pointer">&times;</button></span>`);
    }
    if (!ABS_LOCK_CLASS && classId !== 'ALL') {
      const cName = ABS_CLASSES.find(c => c.id === classId)?.name || classId;
      chips.push(`<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-amber-200 text-amber-800 font-medium">Kelas: ${escHtml(cName)} <button type="button" onclick="clearListAbsChip('classId')" class="hover:text-amber-950 font-bold cursor-pointer">&times;</button></span>`);
    }
    if (status !== 'ALL') {
      chips.push(`<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-amber-200 text-amber-800 font-medium">Status: ${escHtml(status)} <button type="button" onclick="clearListAbsChip('status')" class="hover:text-amber-950 font-bold cursor-pointer">&times;</button></span>`);
    }
    if (dateStr) {
      chips.push(`<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-amber-200 text-amber-800 font-medium font-mono">Tanggal: ${escHtml(dateStr)} <button type="button" onclick="clearListAbsChip('date')" class="hover:text-amber-950 font-bold cursor-pointer">&times;</button></span>`);
    }
    if (query) {
      chips.push(`<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-amber-200 text-amber-800 font-medium">Pencarian: &ldquo;${escHtml(query)}&rdquo; <button type="button" onclick="clearListAbsChip('q')" class="hover:text-amber-950 font-bold cursor-pointer">&times;</button></span>`);
    }
    if (chips.length > 0) {
      chipsWrap.innerHTML = `<span class="text-slate-500 font-medium">Filter aktif:</span>` + chips.join('') +
        `<button type="button" onclick="resetListAbsFilter()" class="ml-auto text-xs font-semibold text-rose-600 hover:underline cursor-pointer">Hapus Semua Filter</button>`;
      chipsWrap.classList.remove('hidden');
    } else {
      chipsWrap.classList.add('hidden');
      chipsWrap.innerHTML = '';
    }
  }

  if (syncUrl && window.history && typeof window.history.replaceState === 'function') {
    const u = new URL(window.location.href);
    u.searchParams.set('menu', 'absensi-daftar-tidak-hadir');
    u.searchParams.set('grade', grade);
    u.searchParams.set('classId', classId);
    if (status !== 'ALL') u.searchParams.set('status', status); else u.searchParams.delete('status');
    if (dateStr) u.searchParams.set('date', dateStr); else u.searchParams.delete('date');
    if (query) u.searchParams.set('q', query); else u.searchParams.delete('q');
    window.history.replaceState({}, '', u.toString());
  }
}

function clearListAbsChip(key) {
  if (key === 'grade') {
    document.getElementById('list-abs-grade').value = 'ALL';
    handleListAbsGradeChange();
    return;
  }
  if (key === 'classId') document.getElementById('list-abs-class').value = 'ALL';
  if (key === 'status') document.getElementById('list-abs-status').value = 'ALL';
  if (key === 'date') document.getElementById('list-abs-date').value = '';
  if (key === 'q') document.getElementById('list-abs-search').value = '';
  applyListAbsFilter(true);
}

function resetListAbsFilter() {
  if (!ABS_LOCK_CLASS) {
    document.getElementById('list-abs-grade').value = ABS_DEFAULT_GRADE;
    populateClassSelectOptions(document.getElementById('list-abs-class'), ABS_DEFAULT_GRADE, true, 'ALL');
  }
  document.getElementById('list-abs-status').value = 'ALL';
  document.getElementById('list-abs-date').value = '';
  document.getElementById('list-abs-search').value = '';
  applyListAbsFilter(true);
}

function confirmDeleteAbsence(id, studentName, status, dateStr) {
  SKSD.confirmModal({
    title: 'Hapus Catatan Ketidakhadiran',
    messageHtml: `Hapus catatan <strong>${escHtml(status)}</strong> untuk <strong>${escHtml(studentName)}</strong> pada tanggal <strong>${escHtml(dateStr)}</strong>?`,
    confirmText: 'Ya, Hapus',
    onConfirm: async () => {
      await SKSD.post('absences_delete', { id });
      SKSD.toast('Catatan ketidakhadiran berhasil dihapus.', 'success');
      window.location.reload();
    },
  });
}

function toggleDeleteAllAbsBanner(show) {
  document.getElementById('confirm-delete-all-abs-banner')?.classList.toggle('hidden', !show);
}

async function executeDeleteAllAbsences() {
  const btn = document.getElementById('btn-confirm-delete-all-abs');
  if (btn) btn.disabled = true;
  try {
    await SKSD.post('absences_delete_all', {});
    SKSD.toast('Seluruh catatan ketidakhadiran berhasil dihapus dan dipindahkan ke arsip sementara.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message, 'error');
    if (btn) btn.disabled = false;
  }
}

// ---------- KELAS MASUK SEMUA (CEK CEPAT + FORM) ----------
function renderFullDateKpis() {
  const dateStr = document.getElementById('full-date')?.value || ABS_DEFAULT_ENTRY_DATE;
  const fullClassSet = new Set(ABS_FULL.filter(f => f.date === dateStr).map(f => f.classId));
  const absClassSet = new Set(ABS_ABSENCES.filter(a => a.date === dateStr).map(a => a.classId));
  let fullCount = 0;
  let withAbsCount = 0;
  let pendingCount = 0;
  ABS_CLASSES.forEach(cls => {
    if (fullClassSet.has(cls.id)) fullCount++;
    else if (absClassSet.has(cls.id)) withAbsCount++;
    else pendingCount++;
  });
  const totalClasses = ABS_CLASSES.length;
  const denom = Math.max(1, totalClasses);
  const setText = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.textContent = String(val);
  };
  const setWidth = (id, pct) => {
    const el = document.getElementById(id);
    if (el) el.style.width = pct + '%';
  };
  setText('full-hero-date-full', `${fullCount} kelas 100% (${dateStr})`);
  setText('full-kpi-full-label', `Kelas 100% (${dateStr})`);
  setText('full-kpi-abs-label', `Ada Absen (${dateStr})`);
  setText('full-kpi-pending-label', `Belum Dicatat (${dateStr})`);
  setText('full-kpi-full', fullCount);
  setText('full-kpi-abs', withAbsCount);
  setText('full-kpi-pending', pendingCount);
  setText('full-kpi-archive', ABS_FULL.length);

  setWidth('full-kpi-bar-full', totalClasses > 0 ? Math.max(8, Math.round((fullCount / denom) * 100)) : 8);
  setWidth('full-kpi-bar-abs', totalClasses > 0 ? Math.max(8, Math.round((withAbsCount / denom) * 100)) : 8);
  setWidth('full-kpi-bar-pending', totalClasses > 0 ? Math.max(8, Math.round((pendingCount / denom) * 100)) : 8);
}

function populateQuickClassDropdown() {
  const gEl = document.getElementById('quick-grade-level');
  const cEl = document.getElementById('quick-class-choice');
  if (!gEl || !cEl) return;
  const g = gEl.value;
  if (ABS_LOCK_CLASS && ABS_LOCKED_CLASS_ID) {
    populateClassSelectOptions(cEl, g, false, ABS_LOCKED_CLASS_ID);
  } else {
    populateClassSelectOptions(cEl, g, true, cEl.value || 'ALL');
  }
  renderQuickFullGrid();
}

function renderQuickFullGrid() {
  const grid = document.getElementById('quick-full-grid');
  const counter = document.getElementById('quick-full-counter');
  if (!grid || !counter) return;

  const g = document.getElementById('quick-grade-level')?.value || 'ALL';
  const cChoice = document.getElementById('quick-class-choice')?.value || 'ALL';
  let list = getClassesForGrade(g);
  if (cChoice !== 'ALL') {
    list = list.filter(c => c.id === cChoice);
  }

  const fullFilteredCount = list.filter(c => ABS_FULL.some(f => f.classId === c.id && f.date === ABS_TODAY)).length;
  counter.textContent = `${fullFilteredCount} / ${list.length} kelas 100%`;

  if (list.length === 0) {
    grid.innerHTML = '<div class="sm:col-span-2 lg:col-span-3 text-center py-8 text-xs text-slate-500 border border-dashed border-emerald-200 rounded-xl bg-emerald-50/30">Tidak ada kelas yang sesuai dengan filter tingkat atau kelas pilihan.</div>';
    return;
  }

  grid.innerHTML = list.map(cls => {
    const activeCount = ABS_STUDENTS.filter(s => s.classId === cls.id && s.status === 'Aktif').length;
    const isFull = ABS_FULL.find(f => f.classId === cls.id && f.date === ABS_TODAY);
    const absToday = ABS_ABSENCES.filter(a => a.classId === cls.id && a.date === ABS_TODAY);

    const cardClass = isFull
      ? 'bg-gradient-to-br from-emerald-50 via-teal-50/80 to-cyan-50/70 border-emerald-300/90 shadow-xs'
      : (absToday.length > 0
        ? 'bg-gradient-to-br from-amber-50/90 via-white to-orange-50/70 border-amber-300/80'
        : 'bg-gradient-to-br from-sky-50/70 via-white to-indigo-50/60 border-sky-200/80 hover:border-emerald-300');
    const iconWrapClass = isFull
      ? 'bg-gradient-to-br from-emerald-500 to-teal-600'
      : (absToday.length > 0
        ? 'bg-gradient-to-br from-amber-500 to-orange-600'
        : 'bg-gradient-to-br from-sky-500 to-indigo-600');
    const iconName = isFull ? 'check-circle-2' : (absToday.length > 0 ? 'alert-triangle' : 'school');
    const subClass = isFull
      ? 'text-emerald-800'
      : (absToday.length > 0 ? 'text-amber-800' : 'text-slate-500');
    const subText = isFull
      ? `${activeCount} siswa · Tercatat 100%`
      : (absToday.length > 0
        ? `${absToday.length} siswa tidak hadir`
        : `${activeCount} siswa · Belum dicatat`);

    let actionHtml = '';
    if (ABS_CAN_MANAGE) {
      if (isFull) {
        actionHtml = `
          <div class="flex items-center gap-1.5 shrink-0">
            <span class="text-xs font-bold text-emerald-700 font-mono tabular-nums">100%</span>
            <button type="button" onclick="submitQuickFull(${escHtml(JSON.stringify(cls.id))})" class="px-2.5 py-1.5 text-[11px] font-semibold text-emerald-800 bg-white hover:bg-emerald-100 border border-emerald-300 rounded-lg whitespace-nowrap shrink-0 cursor-pointer transition-colors">Kirim Ulang</button>
          </div>
        `;
      } else {
        const btnLabel = absToday.length > 0 ? 'Timpa 100%' : 'Masuk Semua';
        const btnStyle = absToday.length > 0
          ? 'bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700'
          : 'bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700';
        actionHtml = `<button type="button" onclick="submitQuickFull(${escHtml(JSON.stringify(cls.id))})" class="px-3 py-1.5 text-xs font-semibold text-white rounded-lg shadow-xs whitespace-nowrap shrink-0 cursor-pointer transition-all ${btnStyle}">${btnLabel}</button>`;
      }
    } else if (isFull) {
      actionHtml = '<span class="text-xs font-bold text-emerald-700 font-mono tabular-nums shrink-0">100%</span>';
    }

    return `
      <div class="rounded-xl p-3.5 border transition-all flex items-center justify-between gap-3 ${cardClass}">
        <div class="min-w-0">
          <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 text-white shadow-2xs ${iconWrapClass}">
              <i data-lucide="${iconName}" class="w-3.5 h-3.5"></i>
            </span>
            <div class="min-w-0">
              <div class="flex items-center gap-1.5">
                <span class="text-sm font-bold text-slate-900 truncate">${escHtml(cls.name)}</span>
                <span class="text-[11px] font-semibold text-slate-500 shrink-0">&middot; ${escHtml(cls.gradeLevel || '')}</span>
              </div>
              <div class="text-[11px] font-medium mt-0.5 font-mono tabular-nums ${subClass}">${escHtml(subText)}</div>
            </div>
          </div>
        </div>
        ${actionHtml}
      </div>
    `;
  }).join('');
  refreshIcons();
}

async function submitQuickFull(classId) {
  try {
    await SKSD.post('full_attendance_create', { date: ABS_TODAY, classId, note: 'Kehadiran penuh 100% sesuai absen hari ini' });
    SKSD.toast('Kehadiran penuh 100% berhasil disimpan.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message, 'error');
  }
}

function populateFullFormClasses(selectedClsId) {
  const gEl = document.getElementById('full-grade-level');
  const cEl = document.getElementById('full-class-select');
  if (!gEl || !cEl) return;
  const g = gEl.value;
  if (ABS_LOCK_CLASS && ABS_LOCKED_CLASS_ID) {
    cEl.disabled = true;
    const lockedObj = ABS_CLASSES.find(c => c.id === ABS_LOCKED_CLASS_ID);
    cEl.innerHTML = lockedObj ? `<option value="${escHtml(lockedObj.id)}">${escHtml(lockedObj.name)}</option>` : '<option value="">-- Terkunci --</option>';
    if (lockedObj) cEl.value = lockedObj.id;
    checkFullDuplicateState();
    return;
  }
  if (!g) {
    cEl.innerHTML = '<option value="">-- Pilih Tingkat Terlebih Dahulu --</option>';
    cEl.disabled = true;
    checkFullDuplicateState();
    return;
  }
  cEl.disabled = false;
  const list = getClassesForGrade(g);
  cEl.innerHTML = '<option value="">-- Pilih Kelas --</option>' +
    list.map(c => `<option value="${escHtml(c.id)}">${escHtml(c.name)}</option>`).join('');
  if (selectedClsId && list.some(c => c.id === selectedClsId)) {
    cEl.value = selectedClsId;
  }
  checkFullDuplicateState();
}

function checkFullDuplicateState() {
  const cEl = document.getElementById('full-class-select');
  const dEl = document.getElementById('full-date');
  const replaceEl = document.getElementById('full-replace-id');
  const banner = document.getElementById('full-overwrite-banner');
  const textEl = document.getElementById('full-overwrite-text');
  const loadBtn = document.getElementById('full-load-existing-btn');
  const cancelBtn = document.getElementById('full-cancel-edit-btn');
  const submitBtn = document.getElementById('full-submit-btn');
  const submitLabel = document.getElementById('full-submit-label');
  if (!cEl || !dEl || !submitBtn || !submitLabel) return;

  const classId = cEl.value;
  const dateStr = dEl.value;
  const replaceId = replaceEl?.value || '';
  submitBtn.disabled = !classId;

  const existingFull = classId ? ABS_FULL.find(f => f.classId === classId && f.date === dateStr) : null;
  const absConflicts = classId ? ABS_ABSENCES.filter(a => a.classId === classId && a.date === dateStr) : [];

  if (existingFull || replaceId || absConflicts.length > 0) {
    banner?.classList.remove('hidden');
    if (replaceId) {
      textEl.innerHTML = '<span class="font-bold">Mode Kirim Ulang / Edit Kelas Masuk Semua:</span> Catatan lama akan ditimpa dengan data terbaru.';
      loadBtn?.classList.add('hidden');
      cancelBtn?.classList.remove('hidden');
    } else if (existingFull) {
      textEl.innerHTML = `<span class="font-bold">Kelas sudah tercatat Masuk Semua</span> pada <span class="font-mono tabular-nums">${escHtml(dateStr)}</span>. Mengirim ulang akan menimpa data sebelumnya.`;
      loadBtn?.classList.remove('hidden');
      cancelBtn?.classList.add('hidden');
    } else if (absConflicts.length > 0) {
      textEl.innerHTML = `<span class="font-bold">Bentrok ${absConflicts.length} Catatan Tidak Hadir:</span> Menyimpan Masuk Semua (100%) akan otomatis menimpa/menghapus catatan Sakit/Izin/Alpha kelas tersebut pada <span class="font-mono tabular-nums">${escHtml(dateStr)}</span>.`;
      loadBtn?.classList.add('hidden');
      cancelBtn?.classList.add('hidden');
    }
    submitLabel.textContent = 'Timpa 100%';
    submitBtn.className = 'w-full inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 disabled:opacity-50 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer';
  } else {
    banner?.classList.add('hidden');
    loadBtn?.classList.add('hidden');
    cancelBtn?.classList.add('hidden');
    submitLabel.textContent = 'Simpan 100%';
    submitBtn.className = 'w-full inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 disabled:opacity-50 rounded-xl shadow-xs transition-all whitespace-nowrap shrink-0 cursor-pointer';
  }
}

function loadExistingFullIntoForm() {
  const cEl = document.getElementById('full-class-select');
  const dEl = document.getElementById('full-date');
  const ex = ABS_FULL.find(f => f.classId === cEl.value && f.date === dEl.value);
  if (ex) editFullRow(ex);
}

function editFullRow(item) {
  if (!item) return;
  const cls = ABS_CLASSES.find(c => c.id === item.classId);
  if (cls) {
    document.getElementById('full-grade-level').value = cls.gradeLevel;
    populateFullFormClasses(cls.id);
  }
  document.getElementById('full-date').value = item.date;
  document.getElementById('full-replace-id').value = item.id;
  renderFullDateKpis();
  checkFullDuplicateState();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function cancelEditFull() {
  document.getElementById('full-replace-id').value = '';
  checkFullDuplicateState();
}

document.getElementById('quick-grade-level')?.addEventListener('change', populateQuickClassDropdown);
document.getElementById('quick-class-choice')?.addEventListener('change', renderQuickFullGrid);
document.getElementById('full-grade-level')?.addEventListener('change', () => populateFullFormClasses(''));
document.getElementById('full-form')?.addEventListener('submit', async function (ev) {
  ev.preventDefault();
  const btn = document.getElementById('full-submit-btn');
  const classId = document.getElementById('full-class-select').value;
  const dateStr = document.getElementById('full-date').value;
  const replaceId = document.getElementById('full-replace-id').value;
  if (!classId) {
    showMsg('full-msg', false, 'Pilih kelas terlebih dahulu.');
    return;
  }
  btn.disabled = true;
  try {
    await SKSD.post('full_attendance_create', { date: dateStr, classId, note: 'Kehadiran penuh 100% sesuai absen hari ini', replaceId });
    SKSD.toast('Catatan kelas masuk semua berhasil disimpan.', 'success');
    const qs = ABS_EDIT_FULL_ID ? 'index.php?menu=absensi-data-masuk-semua' : window.location.href;
    setTimeout(() => { window.location.href = qs; }, 280);
  } catch (err) {
    showMsg('full-msg', false, err.message);
    btn.disabled = false;
  }
});

// ---------- DATA KELAS MASUK SEMUA (LIVE FILTER + CHIPS) ----------
function initListFullSection() {
  const gradeEl = document.getElementById('list-full-grade');
  const classEl = document.getElementById('list-full-class');
  if (!gradeEl || !classEl) return;
  populateClassSelectOptions(classEl, gradeEl.value, true, ABS_FILTER_CLASS);
  applyListFullFilter(false);
}

function handleListFullGradeChange() {
  const gradeEl = document.getElementById('list-full-grade');
  const classEl = document.getElementById('list-full-class');
  if (!gradeEl || !classEl) return;
  populateClassSelectOptions(classEl, gradeEl.value, true, 'ALL');
  applyListFullFilter(true);
}

function applyListFullFilter(syncUrl = true) {
  const grade = document.getElementById('list-full-grade')?.value || ABS_DEFAULT_GRADE;
  const classId = document.getElementById('list-full-class')?.value || 'ALL';
  const dateStr = document.getElementById('list-full-date')?.value || '';
  const query = (document.getElementById('list-full-search')?.value || '').trim().toLowerCase();

  const allowedClassIds = new Set(getClassesForGrade(grade).map(c => c.id));
  const rows = Array.from(document.querySelectorAll('#list-full-tbody tr.list-full-row'));
  let shown = 0;
  rows.forEach(tr => {
    const rCid = tr.dataset.classId || '';
    const rDate = tr.dataset.date || '';
    const rSearch = tr.dataset.search || '';
    const okGrade = grade === 'ALL' ? allowedClassIds.has(rCid) : (tr.dataset.grade === grade || allowedClassIds.has(rCid));
    const okClass = classId === 'ALL' || rCid === classId;
    const okDate = !dateStr || rDate === dateStr;
    const okSearch = !query || rSearch.includes(query);
    const vis = okGrade && okClass && okDate && okSearch;
    tr.classList.toggle('hidden', !vis);
    if (vis) shown++;
  });

  document.getElementById('list-full-empty-row')?.classList.toggle('hidden', shown > 0);
  const badge = document.getElementById('list-full-count-badge');
  if (badge) badge.textContent = `${shown} catatan`;

  const hasReset = ABS_LOCK_CLASS
    ? (dateStr !== '' || query !== '')
    : (grade !== ABS_DEFAULT_GRADE || classId !== 'ALL' || dateStr !== '' || query !== '');
  document.getElementById('list-full-reset-btn')?.classList.toggle('hidden', !hasReset);

  const chipsWrap = document.getElementById('list-full-active-chips');
  if (chipsWrap) {
    const chips = [];
    if (!ABS_LOCK_CLASS && grade !== 'ALL') {
      chips.push(`<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-emerald-200 text-emerald-800 font-medium">Tingkat: ${escHtml(grade)} <button type="button" onclick="clearListFullChip('grade')" class="hover:text-emerald-950 font-bold cursor-pointer">&times;</button></span>`);
    }
    if (!ABS_LOCK_CLASS && classId !== 'ALL') {
      const cName = ABS_CLASSES.find(c => c.id === classId)?.name || classId;
      chips.push(`<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-emerald-200 text-emerald-800 font-medium">Kelas: ${escHtml(cName)} <button type="button" onclick="clearListFullChip('classId')" class="hover:text-emerald-950 font-bold cursor-pointer">&times;</button></span>`);
    }
    if (dateStr) {
      chips.push(`<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-emerald-200 text-emerald-800 font-medium font-mono">Tanggal: ${escHtml(dateStr)} <button type="button" onclick="clearListFullChip('date')" class="hover:text-emerald-950 font-bold cursor-pointer">&times;</button></span>`);
    }
    if (query) {
      chips.push(`<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-emerald-200 text-emerald-800 font-medium">Pencarian: &ldquo;${escHtml(query)}&rdquo; <button type="button" onclick="clearListFullChip('q')" class="hover:text-emerald-950 font-bold cursor-pointer">&times;</button></span>`);
    }
    if (chips.length > 0) {
      chipsWrap.innerHTML = `<span class="text-slate-500 font-medium">Filter aktif:</span>` + chips.join('') +
        `<button type="button" onclick="resetListFullFilter()" class="ml-auto text-xs font-semibold text-rose-600 hover:underline cursor-pointer">Hapus Semua Filter</button>`;
      chipsWrap.classList.remove('hidden');
    } else {
      chipsWrap.classList.add('hidden');
      chipsWrap.innerHTML = '';
    }
  }

  if (syncUrl && window.history && typeof window.history.replaceState === 'function') {
    const u = new URL(window.location.href);
    u.searchParams.set('menu', 'absensi-data-masuk-semua');
    u.searchParams.set('grade', grade);
    u.searchParams.set('classId', classId);
    if (dateStr) u.searchParams.set('date', dateStr); else u.searchParams.delete('date');
    if (query) u.searchParams.set('q', query); else u.searchParams.delete('q');
    window.history.replaceState({}, '', u.toString());
  }
}

function clearListFullChip(key) {
  if (key === 'grade') {
    document.getElementById('list-full-grade').value = 'ALL';
    handleListFullGradeChange();
    return;
  }
  if (key === 'classId') document.getElementById('list-full-class').value = 'ALL';
  if (key === 'date') document.getElementById('list-full-date').value = '';
  if (key === 'q') document.getElementById('list-full-search').value = '';
  applyListFullFilter(true);
}

function resetListFullFilter() {
  if (!ABS_LOCK_CLASS) {
    document.getElementById('list-full-grade').value = ABS_DEFAULT_GRADE;
    populateClassSelectOptions(document.getElementById('list-full-class'), ABS_DEFAULT_GRADE, true, 'ALL');
  }
  document.getElementById('list-full-date').value = '';
  document.getElementById('list-full-search').value = '';
  applyListFullFilter(true);
}

function confirmDeleteFull(id, className, dateStr) {
  SKSD.confirmModal({
    title: 'Hapus Catatan Kelas Masuk Semua',
    messageHtml: `Hapus catatan kelas <strong>${escHtml(className)}</strong> Masuk Semua (100%) tanggal <strong>${escHtml(dateStr)}</strong>?`,
    confirmText: 'Ya, Hapus',
    onConfirm: async () => {
      await SKSD.post('full_attendance_delete', { id });
      SKSD.toast('Catatan kelas masuk semua berhasil dihapus.', 'success');
      window.location.reload();
    },
  });
}

function toggleDeleteAllFullBanner(show) {
  document.getElementById('confirm-delete-all-full-banner')?.classList.toggle('hidden', !show);
}

async function executeDeleteAllFull() {
  const btn = document.getElementById('btn-confirm-delete-all-full');
  if (btn) btn.disabled = true;
  try {
    await SKSD.post('full_attendance_delete_all', {});
    SKSD.toast('Seluruh arsip kelas masuk semua berhasil dihapus.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message, 'error');
    if (btn) btn.disabled = false;
  }
}

// ---------- SISWA MBOLOS FORM & RIWAYAT ----------
function populateMbolosClassDropdown() {
  const gradeEl = document.getElementById('mbolos-grade');
  const classEl = document.getElementById('mbolos-class');
  if (!gradeEl || !classEl) return;
  const list = getClassesForGrade(gradeEl.value);
  const prev = classEl.value;
  classEl.innerHTML = list.length === 0
    ? '<option value="">-- Tidak ada kelas --</option>'
    : list.map(c => `<option value="${escHtml(c.id)}">${escHtml(c.name)}</option>`).join('');
  if (ABS_LOCK_CLASS && ABS_LOCKED_CLASS_ID) {
    classEl.value = ABS_LOCKED_CLASS_ID;
  } else if (list.some(c => c.id === prev)) {
    classEl.value = prev;
  } else if (ABS_FILTER_CLASS && ABS_FILTER_CLASS !== 'ALL' && list.some(c => c.id === ABS_FILTER_CLASS)) {
    classEl.value = ABS_FILTER_CLASS;
  }
  populateMbolosStudentDropdown();
}

function populateMbolosStudentDropdown() {
  const classEl = document.getElementById('mbolos-class');
  const stuEl = document.getElementById('mbolos-student');
  if (!classEl || !stuEl) return;
  const cid = classEl.value;
  const list = ABS_STUDENTS.filter(s => s.classId === cid && s.status === 'Aktif');
  const prev = stuEl.value;
  stuEl.innerHTML = list.length === 0
    ? '<option value="">-- Tidak ada siswa aktif --</option>'
    : list.map(s => `<option value="${escHtml(s.id)}">${escHtml(s.name)} (${escHtml(s.nis)})</option>`).join('');
  if (list.some(s => s.id === prev)) {
    stuEl.value = prev;
  }
  checkMbolosDuplicateState();
}

function renderMbolosDateKpis() {
  const dateStr = document.getElementById('mbolos-date')?.value || ABS_DEFAULT_ENTRY_DATE;
  const list = ABS_TRUANCY.filter(t => t.date === dateStr);
  const totalEvents = list.length;
  const uniqueStudents = new Set(list.map(t => t.studentId)).size;
  const uniqueClasses = new Set(list.map(t => t.classId)).size;
  const subjCounts = {};
  list.forEach(t => {
    const s = (t.subject || '').trim() || 'Tidak disebut';
    subjCounts[s] = (subjCounts[s] || 0) + 1;
  });
  let topSubj = '—';
  let topSubjCnt = 0;
  for (const s in subjCounts) {
    if (subjCounts[s] > topSubjCnt) {
      topSubjCnt = subjCounts[s];
      topSubj = s;
    }
  }

  const setText = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.textContent = String(val);
  };
  const setWidth = (id, pct) => {
    const el = document.getElementById(id);
    if (el) el.style.width = pct + '%';
  };

  setText('mbolos-hero-date-events', `${totalEvents} kejadian (${dateStr})`);
  setText('mbolos-hero-date-students', `${uniqueStudents} siswa`);
  setText('mbolos-kpi-events-label', `Total Kejadian (${dateStr})`);
  setText('mbolos-kpi-students-label', `Siswa Terlibat (${dateStr})`);
  setText('mbolos-kpi-classes-label', `Kelas Terdampak (${dateStr})`);
  setText('mbolos-kpi-subject-label', `Mapel Terbanyak (${dateStr})`);

  setText('mbolos-kpi-events', totalEvents);
  setText('mbolos-kpi-students', uniqueStudents);
  setText('mbolos-kpi-classes', uniqueClasses);
  setText('mbolos-kpi-subject', topSubjCnt > 0 ? `${topSubj} (${topSubjCnt}x)` : '—');

  const maxEv = Math.max(10, totalEvents);
  setWidth('mbolos-kpi-bar-events', Math.min(100, Math.max(12, Math.round((totalEvents / maxEv) * 100))));
  setWidth('mbolos-kpi-bar-students', Math.min(100, Math.max(12, Math.round((uniqueStudents / Math.max(1, maxEv)) * 100))));
  setWidth('mbolos-kpi-bar-classes', Math.min(100, Math.max(12, Math.round((uniqueClasses / Math.max(1, ABS_CLASSES.length)) * 100))));
  setWidth('mbolos-kpi-bar-subject', topSubjCnt > 0 ? 85 : 15);
}

function updateMbolosPresetButtons() {
  const val = (document.getElementById('mbolos-hour-slot')?.value || '').trim().toLowerCase();
  document.querySelectorAll('.mbolos-preset-btn').forEach(btn => {
    const p = (btn.getAttribute('data-mbolos-preset') || '').trim().toLowerCase();
    btn.className = 'mbolos-preset-btn px-2.5 py-1 text-[11px] font-semibold rounded-lg border transition-colors cursor-pointer ' +
      (p === val ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50/70 text-rose-800 border-rose-200 hover:bg-rose-100');
  });
}

function setMbolosHourPreset(val) {
  const inp = document.getElementById('mbolos-hour-slot');
  if (inp) inp.value = val;
  updateMbolosPresetButtons();
  checkMbolosDuplicateState();
}

function checkMbolosDuplicateState() {
  const stuId = document.getElementById('mbolos-student')?.value || '';
  const dateStr = document.getElementById('mbolos-date')?.value || '';
  const hourSlot = (document.getElementById('mbolos-hour-slot')?.value || '').trim().toLowerCase();
  const replaceId = document.getElementById('mbolos-replace-id')?.value || '';
  const banner = document.getElementById('mbolos-overwrite-banner');
  const textEl = document.getElementById('mbolos-overwrite-text');
  const loadBtn = document.getElementById('mbolos-load-existing-btn');
  const cancelBtn = document.getElementById('mbolos-cancel-edit-btn');
  const submitLabel = document.getElementById('mbolos-submit-label');
  const submitBtn = document.getElementById('mbolos-submit-btn');
  const headingEl = document.getElementById('mbolos-form-heading');
  if (!banner || !textEl || !submitLabel || !submitBtn) return;

  const existing = ABS_TRUANCY.find(t => t.studentId === stuId && t.date === dateStr && (t.hourSlot || '').trim().toLowerCase() === hourSlot);
  if (headingEl) {
    headingEl.textContent = replaceId ? 'Edit Catatan Siswa Mbolos' : 'Catat Siswa Mbolos Jam Pelajaran';
  }
  if (replaceId || existing) {
    banner.classList.remove('hidden');
    if (replaceId) {
      textEl.innerHTML = '<span class="font-semibold">Mode Edit Catatan Mbolos:</span> Catatan siswa mbolos lama akan diperbarui sesuai formulir ini.';
      loadBtn?.classList.add('hidden');
      cancelBtn?.classList.remove('hidden');
      submitLabel.textContent = 'Perbarui Catatan Mbolos';
      submitBtn.className = 'w-full inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-gradient-to-r from-indigo-600 to-rose-600 hover:from-indigo-700 hover:to-rose-700 disabled:opacity-50 rounded-xl shadow-xs transition-all whitespace-nowrap cursor-pointer';
    } else {
      const stu = ABS_STUDENTS.find(s => s.id === stuId);
      textEl.innerHTML = `<span class="font-semibold">Catatan jam ini sudah ada:</span> ${escHtml(stu ? stu.name : 'Siswa')} sudah tercatat mbolos pada ${escHtml(dateStr)} (${escHtml(existing.hourSlot)}). Mengirim ulang akan <strong>menimpa catatan tersebut</strong>.`;
      loadBtn?.classList.remove('hidden');
      cancelBtn?.classList.add('hidden');
      submitLabel.textContent = 'Kirim Ulang & Timpa Data';
      submitBtn.className = 'w-full inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-gradient-to-r from-indigo-600 to-rose-600 hover:from-indigo-700 hover:to-rose-700 disabled:opacity-50 rounded-xl shadow-xs transition-all whitespace-nowrap cursor-pointer';
    }
  } else {
    banner.classList.add('hidden');
    loadBtn?.classList.add('hidden');
    cancelBtn?.classList.add('hidden');
    submitLabel.textContent = 'Simpan Siswa Mbolos';
    submitBtn.className = 'w-full inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 disabled:opacity-50 rounded-xl shadow-xs transition-all whitespace-nowrap cursor-pointer';
  }
}

function loadExistingMbolosIntoForm() {
  const stuId = document.getElementById('mbolos-student')?.value || '';
  const dateStr = document.getElementById('mbolos-date')?.value || '';
  const hourSlot = (document.getElementById('mbolos-hour-slot')?.value || '').trim().toLowerCase();
  const ex = ABS_TRUANCY.find(t => t.studentId === stuId && t.date === dateStr && (t.hourSlot || '').trim().toLowerCase() === hourSlot);
  if (ex) editMbolosRow(ex);
}

function editMbolosRow(item) {
  if (!item) return;
  const cls = ABS_CLASSES.find(c => c.id === item.classId);
  if (cls) {
    document.getElementById('mbolos-grade').value = cls.gradeLevel;
    populateMbolosClassDropdown();
    document.getElementById('mbolos-class').value = cls.id;
    populateMbolosStudentDropdown();
  }
  document.getElementById('mbolos-student').value = item.studentId;
  document.getElementById('mbolos-date').value = item.date;
  document.getElementById('mbolos-hour-slot').value = item.hourSlot || 'Jam ke 1-2';
  const subjSelect = document.getElementById('mbolos-subject');
  if (subjSelect) {
    const subjVal = String(item.subject || '');
    if (subjVal && !Array.from(subjSelect.options).some(o => o.value === subjVal)) {
      const opt = document.createElement('option');
      opt.value = subjVal;
      opt.textContent = subjVal + ' (Catatan Sebelumnya)';
      subjSelect.appendChild(opt);
    }
    subjSelect.value = subjVal;
  }
  document.getElementById('mbolos-recorded-by').value = item.recordedBy || '';
  document.getElementById('mbolos-note').value = item.note || '';
  document.getElementById('mbolos-replace-id').value = item.id;
  updateMbolosPresetButtons();
  checkMbolosDuplicateState();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function cancelEditMbolos() {
  document.getElementById('mbolos-replace-id').value = '';
  document.getElementById('mbolos-note').value = '';
  document.getElementById('mbolos-recorded-by').value = '';
  if (document.getElementById('mbolos-subject')) document.getElementById('mbolos-subject').value = '';
  checkMbolosDuplicateState();
}

document.getElementById('mbolos-grade')?.addEventListener('change', populateMbolosClassDropdown);
document.getElementById('mbolos-class')?.addEventListener('change', populateMbolosStudentDropdown);
document.getElementById('mbolos-form')?.addEventListener('submit', async function (ev) {
  ev.preventDefault();
  const btn = document.getElementById('mbolos-submit-btn');
  const dateStr = document.getElementById('mbolos-date').value;
  const classId = document.getElementById('mbolos-class').value;
  const studentId = document.getElementById('mbolos-student').value;
  const hourSlot = document.getElementById('mbolos-hour-slot').value.trim();
  const subject = document.getElementById('mbolos-subject').value;
  const recordedBy = document.getElementById('mbolos-recorded-by').value.trim();
  const note = document.getElementById('mbolos-note').value.trim();
  const replaceId = document.getElementById('mbolos-replace-id').value;
  if (!classId || !studentId || !hourSlot) {
    showMsg('mbolos-msg', false, 'Lengkapi kelas, nama siswa, dan jam pelajaran.');
    return;
  }
  btn.disabled = true;
  try {
    const res = await SKSD.post('truancies_create', { date: dateStr, classId, studentId, hourSlot, subject, note, recordedBy, replaceId });
    SKSD.toast(res.replaced ? 'Catatan siswa mbolos berhasil diperbarui.' : 'Catatan siswa mbolos berhasil disimpan.', 'success');
    const qs = ABS_EDIT_MBOLOS_ID ? 'index.php?menu=absensi-mbolos-riwayat' : window.location.href;
    setTimeout(() => { window.location.href = qs; }, 280);
  } catch (err) {
    showMsg('mbolos-msg', false, err.message);
    btn.disabled = false;
  }
});

// ---------- RIWAYAT MBOLOS (LIVE FILTER + CHIPS) ----------
function initListMbolosSection() {
  const gradeEl = document.getElementById('list-mbolos-grade');
  const classEl = document.getElementById('list-mbolos-class');
  if (!gradeEl || !classEl) return;
  populateClassSelectOptions(classEl, gradeEl.value, true, ABS_FILTER_CLASS);
  applyListMbolosFilter(false);
}

function handleListMbolosGradeChange() {
  const gradeEl = document.getElementById('list-mbolos-grade');
  const classEl = document.getElementById('list-mbolos-class');
  if (!gradeEl || !classEl) return;
  populateClassSelectOptions(classEl, gradeEl.value, true, 'ALL');
  applyListMbolosFilter(true);
}

function applyListMbolosFilter(syncUrl = true) {
  const grade = document.getElementById('list-mbolos-grade')?.value || ABS_DEFAULT_GRADE;
  const classId = document.getElementById('list-mbolos-class')?.value || 'ALL';
  const dateStr = document.getElementById('list-mbolos-date')?.value || '';
  const query = (document.getElementById('list-mbolos-search')?.value || '').trim().toLowerCase();

  const allowedClassIds = new Set(getClassesForGrade(grade).map(c => c.id));
  const rows = Array.from(document.querySelectorAll('#list-mbolos-tbody tr.list-mbolos-row'));
  let shown = 0;
  rows.forEach(tr => {
    const rCid = tr.dataset.classId || '';
    const rDate = tr.dataset.date || '';
    const rSearch = tr.dataset.search || '';
    const okGrade = grade === 'ALL' ? allowedClassIds.has(rCid) : (tr.dataset.grade === grade || allowedClassIds.has(rCid));
    const okClass = classId === 'ALL' || rCid === classId;
    const okDate = !dateStr || rDate === dateStr;
    const okSearch = !query || rSearch.includes(query);
    const vis = okGrade && okClass && okDate && okSearch;
    tr.classList.toggle('hidden', !vis);
    if (vis) shown++;
  });

  document.getElementById('list-mbolos-empty-row')?.classList.toggle('hidden', shown > 0);
  const subEl = document.getElementById('list-mbolos-subtitle');
  if (subEl) subEl.textContent = `Menampilkan ${shown} catatan kejadian mbolos jam pelajaran`;

  const hasReset = ABS_LOCK_CLASS
    ? (dateStr !== '' || query !== '')
    : (grade !== ABS_DEFAULT_GRADE || classId !== 'ALL' || dateStr !== '' || query !== '');
  document.getElementById('list-mbolos-reset-btn')?.classList.toggle('hidden', !hasReset);

  const chipsWrap = document.getElementById('list-mbolos-active-chips');
  if (chipsWrap) {
    const chips = [];
    if (!ABS_LOCK_CLASS && grade !== 'ALL') {
      chips.push(`<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-rose-200 text-rose-800 font-medium">Tingkat: ${escHtml(grade)} <button type="button" onclick="clearListMbolosChip('grade')" class="hover:text-rose-950 font-bold cursor-pointer">&times;</button></span>`);
    }
    if (!ABS_LOCK_CLASS && classId !== 'ALL') {
      const cName = ABS_CLASSES.find(c => c.id === classId)?.name || classId;
      chips.push(`<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-rose-200 text-rose-800 font-medium">Kelas: ${escHtml(cName)} <button type="button" onclick="clearListMbolosChip('classId')" class="hover:text-rose-950 font-bold cursor-pointer">&times;</button></span>`);
    }
    if (dateStr) {
      chips.push(`<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-rose-200 text-rose-800 font-medium font-mono">Tanggal: ${escHtml(dateStr)} <button type="button" onclick="clearListMbolosChip('date')" class="hover:text-rose-950 font-bold cursor-pointer">&times;</button></span>`);
    }
    if (query) {
      chips.push(`<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-rose-200 text-rose-800 font-medium">Pencarian: &ldquo;${escHtml(query)}&rdquo; <button type="button" onclick="clearListMbolosChip('q')" class="hover:text-rose-950 font-bold cursor-pointer">&times;</button></span>`);
    }
    if (chips.length > 0) {
      chipsWrap.innerHTML = `<span class="text-slate-500 font-medium">Filter aktif:</span>` + chips.join('') +
        `<button type="button" onclick="resetListMbolosFilter()" class="ml-auto text-xs font-semibold text-rose-600 hover:underline cursor-pointer">Hapus Semua Filter</button>`;
      chipsWrap.classList.remove('hidden');
    } else {
      chipsWrap.classList.add('hidden');
      chipsWrap.innerHTML = '';
    }
  }

  if (syncUrl && window.history && typeof window.history.replaceState === 'function') {
    const u = new URL(window.location.href);
    u.searchParams.set('menu', 'absensi-mbolos-riwayat');
    u.searchParams.set('grade', grade);
    u.searchParams.set('classId', classId);
    if (dateStr) u.searchParams.set('date', dateStr); else u.searchParams.delete('date');
    if (query) u.searchParams.set('q', query); else u.searchParams.delete('q');
    window.history.replaceState({}, '', u.toString());
  }
}

function clearListMbolosChip(key) {
  if (key === 'grade') {
    document.getElementById('list-mbolos-grade').value = 'ALL';
    handleListMbolosGradeChange();
    return;
  }
  if (key === 'classId') document.getElementById('list-mbolos-class').value = 'ALL';
  if (key === 'date') document.getElementById('list-mbolos-date').value = '';
  if (key === 'q') document.getElementById('list-mbolos-search').value = '';
  applyListMbolosFilter(true);
}

function resetListMbolosFilter() {
  if (!ABS_LOCK_CLASS) {
    document.getElementById('list-mbolos-grade').value = ABS_DEFAULT_GRADE;
    populateClassSelectOptions(document.getElementById('list-mbolos-class'), ABS_DEFAULT_GRADE, true, 'ALL');
  }
  document.getElementById('list-mbolos-date').value = '';
  document.getElementById('list-mbolos-search').value = '';
  applyListMbolosFilter(true);
}

function confirmDeleteMbolos(id, studentName, hourSlot, dateStr) {
  SKSD.confirmModal({
    title: 'Hapus Catatan Siswa Mbolos',
    messageHtml: `Hapus catatan mbolos <strong>${escHtml(studentName)}</strong> (${escHtml(hourSlot)}) tanggal <strong>${escHtml(dateStr)}</strong>?`,
    confirmText: 'Ya, Hapus',
    onConfirm: async () => {
      await SKSD.post('truancies_delete', { id });
      SKSD.toast('Catatan siswa mbolos berhasil dihapus.', 'success');
      window.location.reload();
    },
  });
}

function toggleDeleteAllMbolosBanner(show) {
  document.getElementById('confirm-delete-all-mbolos-banner')?.classList.toggle('hidden', !show);
}

async function executeDeleteAllMbolos() {
  const btn = document.getElementById('btn-confirm-delete-all-mbolos');
  if (btn) btn.disabled = true;
  try {
    await SKSD.post('truancies_delete_all', {});
    SKSD.toast('Seluruh catatan siswa mbolos berhasil dihapus.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message, 'error');
    if (btn) btn.disabled = false;
  }
}

// ---------- LIVE SEARCH FILTERING FOR RECAP TABLES ----------
function resetTopRecapSearch() {
  const inp = document.getElementById('top-search-input');
  if (inp) {
    inp.value = '';
    filterRecapRowsLive();
  }
}

function filterRecapRowsLive() {
  const inp = document.getElementById('top-search-input');
  const q = (inp?.value || '').trim().toLowerCase();
  document.getElementById('top-search-clear-btn')?.classList.toggle('hidden', !q);

  const onlyCb = document.getElementById('mbolos-only-incidents-cb');
  const onlyIncidents = Boolean(onlyCb && onlyCb.checked);
  const rows = Array.from(document.querySelectorAll('.recap-student-row'));
  let visibleIdx = 0;
  let sumS = 0, sumI = 0, sumA = 0, sumT = 0;
  let totalIncidentsShown = 0;

  rows.forEach(tr => {
    const hay = tr.dataset.search || '';
    const matchSearch = !q || hay.includes(q);
    const incVal = Number(tr.dataset.incidents ?? '1');
    const matchInc = (!onlyCb || !onlyIncidents || incVal > 0);
    const show = matchSearch && matchInc;
    tr.classList.toggle('hidden', !show);
    if (show) {
      visibleIdx++;
      if (onlyCb) totalIncidentsShown += incVal;
      const noCell = tr.querySelector('.recap-no');
      if (noCell) noCell.textContent = String(visibleIdx);
      if (tr.dataset.s !== undefined) {
        sumS += Number(tr.dataset.s || 0);
        sumI += Number(tr.dataset.i || 0);
        sumA += Number(tr.dataset.a || 0);
        sumT += Number(tr.dataset.t || 0);
      }
    }
  });

  document.getElementById('recap-empty-row')?.classList.toggle('hidden', visibleIdx > 0);
  document.getElementById('mbolos-recap-empty-row')?.classList.toggle('hidden', visibleIdx > 0);

  if (document.getElementById('recap-tot-s')) {
    document.getElementById('recap-tot-s').textContent = String(sumS);
    document.getElementById('recap-tot-i').textContent = String(sumI);
    document.getElementById('recap-tot-a').textContent = String(sumA);
    document.getElementById('recap-tot-all').textContent = String(sumT);
  }

  const mbolosSub = document.getElementById('mbolos-recap-subtitle');
  if (mbolosSub) {
    if (ABS_SECTION === 'mbolos-harian') {
      mbolosSub.textContent = `${visibleIdx} kejadian tercatat pada tanggal pantauan ini`;
    } else if (ABS_SECTION === 'mbolos-bulanan') {
      mbolosSub.textContent = `Menampilkan ${visibleIdx} siswa • ${totalIncidentsShown} total kejadian`;
    } else if (ABS_SECTION === 'mbolos-tahunan') {
      mbolosSub.textContent = `Menampilkan ${visibleIdx} siswa terlibat mbolos`;
    }
  }
}

// ---------- EXPORTS (EXCEL / CSV) ----------
function getVisibleRecapRows() {
  return Array.from(document.querySelectorAll('.recap-student-row')).filter(tr => !tr.classList.contains('hidden'));
}

function exportRecapExcelXlsx() {
  const rows = getVisibleRecapRows().map((tr, i) => [
    i + 1,
    tr.dataset.nis || '',
    tr.dataset.name || '',
    tr.dataset.class || '',
    Number(tr.dataset.s || 0),
    Number(tr.dataset.i || 0),
    Number(tr.dataset.a || 0),
    Number(tr.dataset.t || 0),
  ]);
  const totS = rows.reduce((s, r) => s + r[4], 0);
  const totI = rows.reduce((s, r) => s + r[5], 0);
  const totA = rows.reduce((s, r) => s + r[6], 0);
  const totT = rows.reduce((s, r) => s + r[7], 0);
  rows.push(['', '', 'TOTAL KESELURUHAN', '', totS, totI, totA, totT]);
  SKSD.exportExcelXlsx(
    `Rekap_Absensi_Siswa_${ABS_TODAY}.xlsx`,
    'Rekap Absensi',
    ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Sakit', 'Izin', 'Alpha', 'Total Tidak Hadir'],
    rows,
    [6, 14, 28, 16, 10, 10, 10, 18]
  );
  SKSD.toast('File Excel Rekap Absensi berhasil diunduh.', 'success');
}

function exportMonthlyCsv() {
  const rows = getVisibleRecapRows().map((tr, i) => [
    i + 1,
    tr.dataset.nis || '',
    tr.dataset.name || '',
    tr.dataset.class || '',
    tr.dataset.s || '0',
    tr.dataset.i || '0',
    tr.dataset.a || '0',
    tr.dataset.t || '0',
  ]);
  SKSD.exportCsv(`Rekap_Absensi_Bulanan_${ABS_SELECTED_MONTH}.csv`, ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Sakit', 'Izin', 'Alpha', 'Total Tidak Hadir'], rows);
}

function exportYearlyCsv() {
  const rows = getVisibleRecapRows().map((tr, i) => {
    const d = JSON.parse(tr.dataset.yearly || '[]');
    if (ABS_SEMESTER_FILTER === 'sem1') return [i + 1, d[0], d[1], d[2], d[3], d[4], d[5], d[6]];
    if (ABS_SEMESTER_FILTER === 'sem2') return [i + 1, d[0], d[1], d[2], d[7], d[8], d[9], d[10]];
    return [i + 1, ...d];
  });
  let hdr = ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Sem1 Sakit', 'Sem1 Izin', 'Sem1 Alpha', 'Sem1 Total', 'Sem2 Sakit', 'Sem2 Izin', 'Sem2 Alpha', 'Sem2 Total', 'Tahun Sakit', 'Tahun Izin', 'Tahun Alpha', 'Total Tahunan'];
  if (ABS_SEMESTER_FILTER === 'sem1') hdr = ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Sem1 Sakit', 'Sem1 Izin', 'Sem1 Alpha', 'Sem1 Total'];
  if (ABS_SEMESTER_FILTER === 'sem2') hdr = ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Sem2 Sakit', 'Sem2 Izin', 'Sem2 Alpha', 'Sem2 Total'];
  SKSD.exportCsv(`Rekap_Absensi_Tahunan_${ABS_SELECTED_AY.replace('/', '-')}.csv`, hdr, rows);
}

function exportMbolosDailyCsv() {
  const rows = getVisibleRecapRows().map((tr, i) => [i + 1, ...JSON.parse(tr.dataset.export || '[]')]);
  SKSD.exportCsv(`Rekap_Siswa_Mbolos_Harian_${ABS_STATUS_DATE}.csv`, ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Jam Pelajaran', 'Mata Pelajaran', 'Keterangan', 'Pelapor'], rows);
}

function exportMbolosDailyExcel() {
  const rows = getVisibleRecapRows().map((tr, i) => [i + 1, ...JSON.parse(tr.dataset.export || '[]')]);
  SKSD.exportExcelXlsx(`Rekap_Siswa_Mbolos_Harian_${ABS_STATUS_DATE}.xlsx`, 'Mbolos Harian', ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Jam Pelajaran', 'Mata Pelajaran', 'Keterangan', 'Pelapor'], rows, [6, 14, 28, 16, 18, 22, 28, 20]);
}

function exportMbolosMonthlyCsv() {
  const rows = getVisibleRecapRows().map((tr, i) => [i + 1, ...JSON.parse(tr.dataset.export || '[]')]);
  SKSD.exportCsv(`Rekap_Siswa_Mbolos_Bulanan_${ABS_SELECTED_MONTH}.csv`, ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Jumlah Kejadian', 'Jumlah Hari', 'Rincian'], rows);
}

function exportMbolosMonthlyExcel() {
  const rows = getVisibleRecapRows().map((tr, i) => [i + 1, ...JSON.parse(tr.dataset.export || '[]')]);
  SKSD.exportExcelXlsx(`Rekap_Siswa_Mbolos_Bulanan_${ABS_SELECTED_MONTH}.xlsx`, 'Mbolos Bulanan', ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Jumlah Kejadian', 'Jumlah Hari', 'Rincian'], rows, [6, 14, 28, 16, 16, 14, 48]);
}

function exportMbolosYearlyCsv() {
  const rows = getVisibleRecapRows().map((tr, i) => [i + 1, ...JSON.parse(tr.dataset.export || '[]')]);
  SKSD.exportCsv(`Rekap_Siswa_Mbolos_Tahunan_${ABS_SELECTED_AY.replace('/', '-')}.csv`, ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Semester 1', 'Semester 2', 'Total Setahun', 'Hari Berbeda'], rows);
}

function exportMbolosYearlyExcel() {
  const rows = getVisibleRecapRows().map((tr, i) => [i + 1, ...JSON.parse(tr.dataset.export || '[]')]);
  SKSD.exportExcelXlsx(`Rekap_Siswa_Mbolos_Tahunan_${ABS_SELECTED_AY.replace('/', '-')}.xlsx`, 'Mbolos Tahunan', ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Semester 1', 'Semester 2', 'Total Setahun', 'Hari Berbeda'], rows, [6, 14, 28, 16, 14, 14, 14, 14]);
}
</script>
