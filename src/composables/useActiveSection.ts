import { nextTick, onBeforeUnmount, onMounted, ref, watch, type Ref } from 'vue'

/**
 * Suit la section visible d'une page unique : l'état actif sert au menu, et l'adresse
 * reflète la section (`/#id`) sans créer d'entrée d'historique.
 */
export function useActiveSection(ids: readonly string[]): {
  active: Ref<string>
  scrollTo: (id: string) => void
} {
  const active = ref(ids[0] ?? '')
  let observer: IntersectionObserver | null = null

  const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches

  function scrollTo(id: string, instant = false) {
    document.getElementById(id)?.scrollIntoView({
      behavior: instant || prefersReducedMotion() ? 'auto' : 'smooth',
      block: 'start',
    })
  }

  watch(active, (id) => {
    const target = id === ids[0] ? location.pathname + location.search : `#${id}`
    history.replaceState(history.state, '', target)
  })

  onMounted(async () => {
    await nextTick()

    // Une ligne fine au milieu de l'écran : la section qui la traverse est la section active,
    // quelle que soit sa hauteur.
    observer = new IntersectionObserver(
      (entries) => {
        for (const entry of entries) {
          if (entry.isIntersecting) active.value = entry.target.id
        }
      },
      { rootMargin: '-50% 0px -50% 0px' },
    )

    for (const id of ids) {
      const el = document.getElementById(id)
      if (el) observer.observe(el)
    }

    const hashId = decodeURIComponent(location.hash.slice(1))
    if (hashId && ids.includes(hashId)) {
      active.value = hashId
      scrollTo(hashId, true)
    }
  })

  onBeforeUnmount(() => {
    observer?.disconnect()
    observer = null
  })

  return { active, scrollTo: (id: string) => scrollTo(id) }
}
