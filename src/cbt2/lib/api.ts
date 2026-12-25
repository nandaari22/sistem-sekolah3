import * as XLSX from 'xlsx';

let currentAuthToken: string | null = null;
let currentRoleHint: 'admin' | 'guru' | 'siswa' = 'admin';
let currentUsernameHint: string | undefined;
let currentStudentIdHint: string | undefined;
let currentIsClassAccount = false;

export function setCbt2RoleHint(role: 'admin' | 'guru' | 'siswa'): void {
  currentRoleHint = role;
}

export function setCbt2UserContext(ctx: {
  role: 'admin' | 'guru' | 'siswa';
  username?: string;
  studentId?: string;
  isClassAccount?: boolean;
}): void {
  currentRoleHint = ctx.role;
  currentUsernameHint = ctx.username;
  currentStudentIdHint = ctx.studentId;
  currentIsClassAccount = Boolean(ctx.isClassAccount);
}

export function getAuthToken(): string | null {
  return currentAuthToken;
}

export function setAuthToken(token: string | null): void {
  currentAuthToken = token;
}

export function resolveCbt2ApiUrl(url: string): string {
  if (url.startsWith('/api/cbt2/')) return url;
  if (url.startsWith('/api/')) return `/api/cbt2/${url.slice('/api/'.length)}`;
  return url;
}

const TAB_SESSION_STORAGE_KEY = 'cbt2.tabSessionId';
let fallbackTabSessionId: string | null = null;

export function getCbt2TabSessionId(): string {
  if (typeof window === 'undefined') return 'server';
  try {
    const existing = window.sessionStorage.getItem(TAB_SESSION_STORAGE_KEY);
    if (existing) return existing;
    const generated =
      typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
        ? crypto.randomUUID()
        : `tab-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
    window.sessionStorage.setItem(TAB_SESSION_STORAGE_KEY, generated);
    return generated;
  } catch {
    if (!fallbackTabSessionId) {
      fallbackTabSessionId = `tab-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
    }
    return fallbackTabSessionId;
  }
}

export function getCbt2Headers(extra?: Record<string, string>): Record<string, string> {
  const token = getAuthToken();
  const headers: Record<string, string> = {
    'x-cbt2-role': currentRoleHint,
    'x-cbt2-tab-id': getCbt2TabSessionId(),
    ...(extra || {}),
  };
  if (currentUsernameHint) {
    headers['x-cbt2-username'] = currentUsernameHint;
  }
  if (currentStudentIdHint) {
    headers['x-cbt2-student-id'] = currentStudentIdHint;
  }
  if (currentIsClassAccount) {
    headers['x-cbt2-class-account'] = '1';
  }
  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }
  return headers;
}

export async function apiFetch<T = unknown>(url: string, options: RequestInit = {}): Promise<T> {
  const headers = getCbt2Headers({
    'Content-Type': 'application/json',
    ...((options.headers as Record<string, string> | undefined) || {}),
  });
  const res = await fetch(resolveCbt2ApiUrl(url), { ...options, headers });
  if (!res.ok) {
    let msg = `Request failed (${res.status})`;
    try {
      const err = await res.json();
      if (err?.error) msg = err.error;
    } catch {
      // ignore
    }
    throw new Error(msg);
  }
  const ct = res.headers.get('content-type') || '';
  if (ct.includes('application/json')) {
    return res.json() as Promise<T>;
  }
  return res.text() as unknown as T;
}

export function exportRowsToExcel(filename: string, sheetName: string, rows: Record<string, unknown>[]) {
  const ws = XLSX.utils.json_to_sheet(rows);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, sheetName.slice(0, 31));
  XLSX.writeFile(wb, filename);
}

export async function parseExcelFile(file: File): Promise<Record<string, unknown>[]> {
  const buf = await file.arrayBuffer();
  const wb = XLSX.read(buf, { type: 'array' });
  const firstSheet = wb.SheetNames[0];
  if (!firstSheet) return [];
  const ws = wb.Sheets[firstSheet];
  return XLSX.utils.sheet_to_json<Record<string, unknown>>(ws, { defval: '' });
}

export function calcPredikat(nilai: number, kkm: number): string {
  const interval = (100 - kkm) / 3;
  if (nilai >= 100 - interval) return 'A';
  if (nilai >= 100 - interval * 2) return 'B';
  if (nilai >= kkm) return 'C';
  return 'D';
}
