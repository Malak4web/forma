// Shared video URL helpers (direct files, YouTube, Vimeo, and Google Drive).

export const isDirectVideo = (url) =>
  /\.(mp4|webm|mov|m4v)(\?.*)?$/i.test(url || '') || (url || '').startsWith('/api/media/videos/')

export function driveId(url) {
  if (!url) return ''
  const m =
    url.match(/drive\.google\.com\/file\/d\/([A-Za-z0-9_-]+)/) ||
    url.match(/drive\.google\.com\/(?:open|uc)\?[^#]*\bid=([A-Za-z0-9_-]+)/)
  return m ? m[1] : ''
}

export const drivePreview = (id) => (id ? `https://drive.google.com/file/d/${id}/preview` : '')
export const driveThumb = (id, width = 320) => (id ? `https://drive.google.com/thumbnail?id=${id}&sz=w${width}` : '')

export function embedUrl(url) {
  if (!url) return ''
  const gd = driveId(url)
  if (gd) return drivePreview(gd)
  const yt = url.match(/(?:youtube\.com\/(?:watch\?v=|shorts\/|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/)
  if (yt) return `https://www.youtube.com/embed/${yt[1]}?autoplay=1&mute=1&rel=0`
  const vm = url.match(/vimeo\.com\/(\d+)/)
  if (vm) return `https://player.vimeo.com/video/${vm[1]}?autoplay=1&muted=1`
  return url
}
