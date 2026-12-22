// Validated categorical order (dataviz reference palette, light mode). Assign in this fixed
// order, never cycled past 8 -- fold extra categories into "Other" before charting.
export const SERIES = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17', '#6a4ce2', '#ec4647']

// Reserved status colours -- always shown with a text label, never colour alone.
export const STATUS = { good: '#0aac23', warning: '#fbb315', serious: '#f18a59', critical: '#dc3c3d', neutral: '#94a3b8' }

export function compact(n) {
  const v = Number(n) || 0
  if (Math.abs(v) >= 1e7) return (v / 1e7).toFixed(1).replace(/\.0$/, '') + ' Cr'
  if (Math.abs(v) >= 1e5) return (v / 1e5).toFixed(1).replace(/\.0$/, '') + ' L'
  if (Math.abs(v) >= 1e4) return (v / 1e3).toFixed(1).replace(/\.0$/, '') + 'K'
  return v.toLocaleString('en-IN')
}
export const full = (n) => (Number(n) || 0).toLocaleString('en-IN')
