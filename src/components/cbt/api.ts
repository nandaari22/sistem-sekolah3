export async function apiFetch<T = any>(url: string, options?: RequestInit): Promise<T> {
  const prefixedUrl = url.startsWith('/api/cbt/')
    ? url
    : url.startsWith('/api/')
    ? `/api/cbt/${url.slice('/api/'.length)}`
    : url;

  const isFormData = typeof FormData !== 'undefined' && options?.body instanceof FormData;
  const headers: HeadersInit = {
    Accept: 'application/json',
    ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
    ...(options?.headers || {}),
  };

  let res: Response;
  try {
    res = await fetch(prefixedUrl, {
      credentials: 'same-origin',
      ...options,
      headers,
    });
  } catch {
    throw new Error('Tidak dapat terhubung ke server CBT. Periksa koneksi lalu coba lagi.');
  }

  const rawText = await res.text();
  let data: any = null;
  if (rawText) {
    try {
      data = JSON.parse(rawText);
    } catch {
      data = null;
    }
  }

  if (!res.ok) {
    throw new Error(data?.error || `Permintaan gagal (${res.status})`);
  }
  if (data === null && rawText.trim().length > 0) {
    throw new Error('Respon server CBT tidak valid.');
  }
  return (data ?? {}) as T;
}
