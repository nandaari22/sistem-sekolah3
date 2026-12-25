import React from 'react';
import type { StsReportSettings } from '../../../types';
import type { AuthSession, Cbt2Database } from '../../types/cbt2';
import { CbtBankSoalView } from './CbtBankSoalView';
import { CbtJadwalView } from './CbtJadwalView';
import { CbtTokenView } from './CbtTokenView';
import { CbtSetupViews } from './CbtSetupViews';
import { CbtExecutionViews } from './CbtExecutionViews';
import { PhpManagerView } from './PhpManagerView';

interface CbtAdminViewProps {
  route: string;
  session: AuthSession;
  db: Cbt2Database;
  stsSettings?: StsReportSettings;
  loginLogoUrl?: string;
  onRefresh: () => Promise<void>;
  onNavigate?: (route: string) => void;
}

export const CbtAdminView: React.FC<CbtAdminViewProps> = ({
  route,
  db,
  stsSettings,
  loginLogoUrl,
  onRefresh,
  onNavigate,
}) => {
  if (route === 'cbtphp' || route.startsWith('cbtphp/')) {
    const initialKey = route.startsWith('cbtphp/') ? route.replace('cbtphp/', '') : undefined;
    return <PhpManagerView initialKey={initialKey} onRefresh={onRefresh} onNavigate={onNavigate} />;
  }

  if (route === 'cbtbanksoal') {
    return <CbtBankSoalView db={db} onRefresh={onRefresh} />;
  }

  if (route === 'cbtjadwal' || route === 'cbtalokasi') {
    return <CbtJadwalView db={db} onRefresh={onRefresh} />;
  }

  if (route === 'cbttoken') {
    return <CbtTokenView db={db} onRefresh={onRefresh} />;
  }

  if (
    route === 'cbtjenis' ||
    route === 'cbtsesi' ||
    route === 'cbtruang' ||
    route === 'cbtsesisiswa' ||
    route === 'cbtnomorpeserta' ||
    route === 'cbtpengawas'
  ) {
    return <CbtSetupViews route={route} db={db} onRefresh={onRefresh} />;
  }

  const execRoute: 'cbtcetak' | 'cbtstatus' | 'cbtnilai' | 'cbtanalisis' | 'cbtrekap' =
    route === 'cbtcetak' ||
    route === 'cbtstatus' ||
    route === 'cbtnilai' ||
    route === 'cbtanalisis'
      ? route
      : 'cbtrekap';

  return (
    <CbtExecutionViews
      route={execRoute}
      db={db}
      stsSettings={stsSettings}
      loginLogoUrl={loginLogoUrl}
      onRefresh={onRefresh}
    />
  );
};
