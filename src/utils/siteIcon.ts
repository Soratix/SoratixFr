const SIZE = 128

/**
 * En dessous de cette largeur, une image est considérée comme une icône de remplacement :
 * Google renvoie un globe de 16 px (avec un statut 404 que le navigateur ignore pour une
 * image) quand il ne connaît pas le site.
 */
export const MIN_ICON_WIDTH = 17

function cleanDomain(domain: string): string {
  return domain
    .replace(/^https?:\/\//, '')
    .replace(/\/.*$/, '')
    .trim()
}

/**
 * Sources dans l'ordre d'essai : d'abord les icônes publiées par le site lui-même, puis Google.
 * DuckDuckGo n'est pas utilisé : il renvoie une image de remplacement de 48 px impossible à
 * distinguer d'une vraie icône.
 */
export function getSiteIconUrls(domain: string): string[] {
  const host = cleanDomain(domain)
  if (!host) return []

  return [
    `https://${host}/apple-touch-icon.png`,
    `https://${host}/favicon.svg`,
    `https://${host}/favicon.ico`,
    `https://www.google.com/s2/favicons?domain=${host}&sz=${SIZE}`,
  ]
}

export function getFaviconURL(domain: string): string {
  return getSiteIconUrls(domain)[0] ?? ''
}

/** Lettre affichée quand aucune icône n'est trouvée. */
export function getSiteInitial(domain: string, name = ''): string {
  const source = name.trim() || cleanDomain(domain)
  return (source.match(/[\p{L}\p{N}]/u)?.[0] ?? '?').toUpperCase()
}
