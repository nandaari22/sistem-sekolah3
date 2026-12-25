import { resolveMediaAssetUrl } from '../../utils/loginDefaults';

export const CBT2_DRIVE_FOLDER_ID = '1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf';
export const STUDENT_AVATAR_L = '/src/assets/images/siswa_profil_laki_1798178180579.jpg';
export const STUDENT_AVATAR_P = '/src/assets/images/siswa_profil_perempuan_1798178181555.jpg';

export function isLegacyStudentPlaceholder(foto?: string): boolean {
  const clean = (foto || '').trim();
  if (!clean) return true;
  const lower = clean.toLowerCase();
  return (
    lower.endsWith('/siswa.png') ||
    lower.endsWith('/siswa-l.png') ||
    lower.endsWith('/siswa-p.png') ||
    lower.endsWith('/user.jpg')
  );
}

export function getDefaultStudentAvatar(jenisKelamin?: string): string {
  return (jenisKelamin || '').toUpperCase() === 'P' ? STUDENT_AVATAR_P : STUDENT_AVATAR_L;
}

export function resolveStudentProfilePhoto(
  foto?: string,
  jenisKelamin?: string,
  kopKartu?: { foto_profil_l?: string; foto_profil_p?: string }
): string {
  const clean = (foto || '').trim();
  if (!isLegacyStudentPlaceholder(clean)) {
    return resolveMediaAssetUrl(clean);
  }
  if ((jenisKelamin || '').toUpperCase() === 'P') {
    const p = (kopKartu?.foto_profil_p || '').trim();
    return p ? resolveMediaAssetUrl(p) : STUDENT_AVATAR_P;
  }
  const l = (kopKartu?.foto_profil_l || '').trim();
  return l ? resolveMediaAssetUrl(l) : STUDENT_AVATAR_L;
}
