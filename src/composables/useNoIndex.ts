import { onBeforeUnmount, onMounted } from 'vue'

/**
 * Demande aux moteurs de recherche de ne pas indexer la page affichée (balise meta robots), le
 * temps qu'elle est à l'écran. Le serveur envoie aussi « X-Robots-Tag: noindex » pour /admin
 * (Caddyfile du frontal) : ceci couvre le cas d'une navigation interne à l'application.
 */
export function useNoIndex(title?: string): void {
  let meta: HTMLMetaElement | null = null
  let previousContent: string | null = null
  let previousTitle = ''

  onMounted(() => {
    meta = document.querySelector('meta[name="robots"]')
    if (!meta) {
      meta = document.createElement('meta')
      meta.name = 'robots'
      document.head.appendChild(meta)
    }
    previousContent = meta.getAttribute('content')
    meta.setAttribute('content', 'noindex, nofollow')
    previousTitle = document.title
    if (title) document.title = title
  })

  onBeforeUnmount(() => {
    if (meta) {
      if (previousContent === null) meta.remove()
      else meta.setAttribute('content', previousContent)
    }
    document.title = previousTitle
  })
}
