// Client-side SEO + Open Graph + Canonical + JSON-LD updater for SPA navigations.
// Mirrors api/app/Support/SeoCatalog.php so server-rendered first-paint and client navigations stay in sync.

const SITE_NAME = 'فورمة — FORMA'
const DEFAULT_DESC =
  'فورمة (FORMA) منصة تدريب أونلاين مصرية مع الكوتش المقنّع: برامج تمرين من البيت والجيم بفيديوهات لكل تمرين، 11 نظام أكل، 11 نظام تدريب، وحاسبة سعرات مجانية.'
const DEFAULT_IMAGE = '/img/cover-1640.webp'

function setMeta(attr, key, content) {
  if (!content) return
  let el = document.head.querySelector(`meta[${attr}="${key}"]`)
  if (!el) {
    el = document.createElement('meta')
    el.setAttribute(attr, key)
    document.head.appendChild(el)
  }
  el.setAttribute('content', content)
}

function setCanonical(href) {
  let el = document.head.querySelector('link[rel="canonical"]')
  if (!el) {
    el = document.createElement('link')
    el.setAttribute('rel', 'canonical')
    document.head.appendChild(el)
  }
  el.setAttribute('href', href)
}

function absUrl(pathOrUrl) {
  if (!pathOrUrl) return `${window.location.origin}${DEFAULT_IMAGE}`
  if (/^https?:\/\//i.test(pathOrUrl)) return pathOrUrl
  return `${window.location.origin}${pathOrUrl.startsWith('/') ? pathOrUrl : `/${pathOrUrl}`}`
}

export function applySeo({
  title,
  description = DEFAULT_DESC,
  path = window.location.pathname,
  image = DEFAULT_IMAGE,
  type = 'website',
  noindex = false,
  jsonLd = null,
} = {}) {
  const fullTitle = title ? (title.includes('فورمة') ? title : `${title} | فورمة`) : SITE_NAME
  const canonical = `${window.location.origin}${path === '/' ? '/' : path.replace(/\/+$/, '')}`
  const imgUrl = absUrl(image)
  const robots = noindex
    ? 'noindex, nofollow'
    : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1'

  document.title = fullTitle
  setMeta('name', 'description', description)
  setMeta('name', 'robots', robots)
  setCanonical(canonical)

  setMeta('property', 'og:site_name', SITE_NAME)
  setMeta('property', 'og:locale', 'ar_EG')
  setMeta('property', 'og:type', type)
  setMeta('property', 'og:title', fullTitle)
  setMeta('property', 'og:description', description)
  setMeta('property', 'og:url', canonical)
  setMeta('property', 'og:image', imgUrl)
  setMeta('property', 'og:image:alt', fullTitle)

  setMeta('name', 'twitter:card', 'summary_large_image')
  setMeta('name', 'twitter:title', fullTitle)
  setMeta('name', 'twitter:description', description)
  setMeta('name', 'twitter:image', imgUrl)

  if (jsonLd) {
    let script = document.getElementById('forma-ld')
    if (!script) {
      script = document.createElement('script')
      script.id = 'forma-ld'
      script.type = 'application/ld+json'
      document.head.appendChild(script)
    }
    script.textContent = JSON.stringify({ '@context': 'https://schema.org', ...jsonLd })
  }
}
