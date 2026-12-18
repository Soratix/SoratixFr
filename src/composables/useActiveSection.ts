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
      // 'instant' et non 'auto' : 'auto' suivrait le scroll-behavior: smooth du CSS.
      behavior: instant || prefersReducedMotion() ? 'instant' : 'smooth',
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
      () => {
        // On relit la position réelle plutôt que l'ordre des entrées, qui peut être périmé
        // quand plusieurs sections changent dans le même lot.
        const middle = window.innerHeight / 2
        const current = ids.find((id) => {
          const rect = document.getElementById(id)?.getBoundingClientRect()
          return rect !== undefined && rect.top <= middle && rect.bottom > middle
        })
        if (current) active.value = current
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
