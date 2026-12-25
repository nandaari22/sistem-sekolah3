import React from 'react';

interface Cbt2SectionHeroProps {
  kicker: string;
  title: string;
  description: string;
  gradientClass?: string;
  icon: React.ReactNode;
  statValue?: string | number;
  statLabel?: string;
  rightSlot?: React.ReactNode;
}

export const Cbt2SectionHero: React.FC<Cbt2SectionHeroProps> = ({
  kicker,
  title,
  description,
  gradientClass = 'from-teal-600 via-cyan-600 to-indigo-600',
  icon,
  statValue,
  statLabel,
  rightSlot,
}) => {
  return (
    <section
      className={`relative overflow-hidden rounded-xl bg-gradient-to-br ${gradientClass} cbt-animated-gradient text-white px-4 py-3.5 shadow-sm cbt-fade-up`}
    >
      <span
        aria-hidden="true"
        className="pointer-events-none absolute -top-12 -right-10 w-40 h-40 rounded-full bg-white/15 blur-2xl cbt-float-orb"
      />
      <span
        aria-hidden="true"
        className="pointer-events-none absolute -bottom-14 left-1/3 w-36 h-36 rounded-full bg-cyan-200/20 blur-2xl cbt-float-orb-reverse"
      />
      <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div className="flex items-start gap-2.5 min-w-0">
          <div className="w-9 h-9 rounded-lg bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
            {icon}
          </div>
          <div className="min-w-0">
            <div className="text-[11px] font-medium text-white/85 truncate">{kicker}</div>
            <h2 className="font-display text-base sm:text-lg font-bold tracking-tight text-white leading-snug">
              {title}
            </h2>
            <p className="text-xs text-white/85 leading-snug mt-0.5 max-w-2xl">{description}</p>
          </div>
        </div>
        {rightSlot ? (
          <div className="shrink-0">{rightSlot}</div>
        ) : statValue !== undefined ? (
          <div className="rounded-lg bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px] shrink-0 self-start sm:self-center">
            <div className="text-base font-extrabold tabular-nums leading-tight">{statValue}</div>
            {statLabel && <div className="text-[10px] font-medium text-white/85">{statLabel}</div>}
          </div>
        ) : null}
      </div>
    </section>
  );
};
