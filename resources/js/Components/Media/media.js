// 26 Dec 2026 -- shared helpers for property photos / videos / tour links (property_media rows:
// { media_type, url, sequence }). media_type values are the ones Stage 3 has always used.

export const MEDIA_TYPES = [
  { value: 'photo', label: 'Photo', group: 'photos', kind: 'image' },
  { value: 'floor_plan', label: 'Floor plan', group: 'plans', kind: 'image' },
  { value: 'layout_plan', label: 'Layout plan', group: 'plans', kind: 'image' },
  { value: 'building_plan', label: 'Building plan', group: 'plans', kind: 'image' },
  { value: 'map', label: 'Map', group: 'plans', kind: 'image' },
  { value: 'video', label: 'Video', group: 'videos', kind: 'video' },
  { value: 'virtual_tour', label: 'Video link / 3D tour', group: 'tours', kind: 'link' },
]
const BY_VALUE = Object.fromEntries(MEDIA_TYPES.map(t => [t.value, t]))
export const typeLabel = v => BY_VALUE[v]?.label || v || 'Media'
export const kindOf = m => BY_VALUE[m.media_type]?.kind || (/\.(mp4|mov|webm|avi)(\?|$)/i.test(m.url || '') ? 'video' : 'image')
export const groupOf = m => BY_VALUE[m.media_type]?.group || 'photos'

export const GROUPS = [
  { key: 'photos', label: 'Photos', short: 'Photos', icon: 'bi-images' },
  { key: 'videos', label: 'Videos', short: 'Videos', icon: 'bi-camera-video' },
  { key: 'tours', label: '3D / video tour', short: 'Tour', icon: 'bi-badge-3d' },
  { key: 'plans', label: 'Plans & maps', short: 'Plans', icon: 'bi-map' },
]

export function youtubeId(url) {
  const m = String(url || '').match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/)
  return m ? m[1] : null
}
export function vimeoId(url) {
  const m = String(url || '').match(/vimeo\.com\/(?:video\/)?(\d+)/)
  return m ? m[1] : null
}
/** An embeddable player URL for a tour/video link, or null if it must open in a new tab. */
export function embedUrl(url) {
  const y = youtubeId(url); if (y) return `https://www.youtube-nocookie.com/embed/${y}?rel=0&autoplay=1`
  const v = vimeoId(url); if (v) return `https://player.vimeo.com/video/${v}?autoplay=1`
  return null
}
/** Still image for a tile, or null (videos show their first frame, unknown links an icon). */
export function thumbOf(m) {
  if (kindOf(m) === 'image') return m.url
  if (kindOf(m) === 'link') { const y = youtubeId(m.url); return y ? `https://i.ytimg.com/vi/${y}/hqdefault.jpg` : null }
  return null
}
export const isSafeLink = url => /^https?:\/\//i.test(String(url || ''))

/** The cover is the first image in sequence order (same rule the cards and dashboards use). */
export const coverOf = list => (list || []).find(m => kindOf(m) === 'image' && m.media_type === 'photo') || (list || []).find(m => kindOf(m) === 'image') || null
