export const money = (n: number | null | undefined) =>
  n == null ? '' : '£' + Number(n).toLocaleString('en-GB', { maximumFractionDigits: 0 });

export const miles = (n: number) => `${Number(n).toLocaleString('en-GB')} miles`;

export const engine = (cc: number | null) => (cc ? `${(cc / 1000).toFixed(1)}L` : null);

export const ukDate = (iso: string | null) =>
  iso ? new Date(iso).toLocaleDateString('en-GB', { month: 'short', year: 'numeric' }) : null;

/** "2021 (21 reg)" style plate year. */
export const plateYear = (year: number) => `${year}`;

export const carName = (c: { make: string; model: string }) => `${c.make} ${c.model}`;
