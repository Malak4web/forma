// Shared video URL helpers (direct files, Google Drive, YouTube, Vimeo).

export const isDirectVideo = (url) =>
  /\.(mp4|webm|mov|m4v)(\?.*)?$/i.test(url || '') || (url || '').startsWith('/api/media/videos/')

export function driveId(url) {
  if (!url) return ''
  const m =
    url.match(/drive\.google\.com\/file\/d\/([A-Za-z0-9_-]+)/) ||
    url.match(/drive\.(?:usercontent\.)?google\.com\/(?:open|uc|download)\?[^#]*\bid=([A-Za-z0-9_-]+)/)
  return m ? m[1] : ''
}

export const driveStream = (id) =>
  id ? `https://drive.usercontent.google.com/download?id=${id}&export=download` : ''
export const driveThumb = (id, width = 320) =>
  id ? `https://drive.google.com/thumbnail?id=${id}&sz=w${width}` : ''

/** Resolve a playable MP4 URL (direct file or Google Drive stream), or '' if iframe-only (YT/Vimeo). */
export function playableUrl(url) {
  if (!url) return ''
  const gd = driveId(url)
  if (gd) return driveStream(gd)
  if (isDirectVideo(url)) return url
  return ''
}

export function embedUrl(url) {
  if (!url) return ''
  const yt = url.match(/(?:youtube\.com\/(?:watch\?v=|shorts\/|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/)
  if (yt) return `https://www.youtube.com/embed/${yt[1]}?autoplay=1&mute=1&rel=0`
  const vm = url.match(/vimeo\.com\/(\d+)/)
  if (vm) return `https://player.vimeo.com/video/${vm[1]}?autoplay=1&muted=1`
  return url
}
