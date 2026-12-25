import { Document, HeadingLevel, Packer, Paragraph, TextRun } from 'docx';
import { getCbt2Headers, resolveCbt2ApiUrl } from './api';

function triggerBlobDownload(blob: Blob, filename: string): void {
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
  setTimeout(() => URL.revokeObjectURL(url), 1500);
}

/**
 * Generates a .docx question template locally in the browser using Packer.toBlob,
 * matching the reliable legacy CBT template download without network/iframe issues.
 */
export async function downloadTemplateDokumenCbt(bankKode?: string): Promise<void> {
  const safeKode = (bankKode || 'CBT').replace(/[^A-Za-z0-9_-]+/g, '_');
  const doc = new Document({
    sections: [
      {
        properties: {},
        children: [
          new Paragraph({
            text: `TEMPLATE DOKUMEN SOAL - PAKET ${safeKode}`,
            heading: HeadingLevel.HEADING_1,
          }),
          new Paragraph({
            children: [
              new TextRun({
                text: 'Cara Pengisian: Awali tiap soal dengan nomor (1., 2., ...), opsi A. sampai E. untuk Pilihan Ganda, dan baris Kunci: A/B/C/D/E. Gunakan [ESAI] untuk soal uraian atau [ISIAN] untuk isian singkat. Pisahkan antar soal dengan satu baris kosong.',
                italics: true,
              }),
            ],
          }),
          new Paragraph({ text: '' }),
          new Paragraph({ text: '1. [PG] Ibukota Provinsi Jawa Timur adalah...' }),
          new Paragraph({ text: 'A. Malang' }),
          new Paragraph({ text: 'B. Surabaya' }),
          new Paragraph({ text: 'C. Kediri' }),
          new Paragraph({ text: 'D. Tulungagung' }),
          new Paragraph({ text: 'E. Blitar' }),
          new Paragraph({ text: 'Kunci: B' }),
          new Paragraph({ text: '' }),
          new Paragraph({ text: '2. [PG] Hasil dari 12 x 5 adalah...' }),
          new Paragraph({ text: 'A. 50' }),
          new Paragraph({ text: 'B. 55' }),
          new Paragraph({ text: 'C. 60' }),
          new Paragraph({ text: 'D. 65' }),
          new Paragraph({ text: 'Kunci: C' }),
          new Paragraph({ text: '' }),
          new Paragraph({
            text: '3. [ESAI] Jelaskan secara singkat manfaat menjaga kebersihan lingkungan sekolah!',
          }),
          new Paragraph({ text: 'Kunci: Menjaga kesehatan dan kenyamanan belajar bersama.' }),
        ],
      },
    ],
  });

  const blob = await Packer.toBlob(doc);
  triggerBlobDownload(blob, `Template_Soal_${safeKode}.docx`);
}

/**
 * Downloads the CBT2 .docx format files via fetch + Blob to avoid iframe navigation errors.
 */
export async function downloadCbt2FormatDoc(kind: 'akm' | 'pg'): Promise<void> {
  const filename = kind === 'akm' ? 'format_soal_akm.docx' : 'format_soal.docx';
  const apiUrl = resolveCbt2ApiUrl(`/api/cbt/format-doc/${kind}`);

  const tryFetch = async (url: string, headers?: Record<string, string>) => {
    const res = await fetch(url, headers ? { headers } : undefined);
    if (!res.ok) return null;
    const ct = (res.headers.get('content-type') || '').toLowerCase();
    if (ct.includes('text/html')) return null;
    const buf = await res.arrayBuffer();
    if (buf.byteLength < 100) return null;
    return new Blob([buf], {
      type: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    });
  };

  let blob = await tryFetch(apiUrl, getCbt2Headers());
  if (!blob) {
    blob = await tryFetch(`/cbt2/format/${filename}`);
  }
  if (!blob) {
    throw new Error(`Gagal mengunduh file ${filename}.`);
  }
  triggerBlobDownload(blob, filename);
}
