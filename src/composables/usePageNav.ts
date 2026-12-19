import { onBeforeUnmount, onMounted, ref, watch, type Ref } from 'vue'

/**
 * Pages plein écran sans défilement : une seule page est affichée, on passe à une autre au clic.
 * L'adresse reflète la page (`/#id`) sans créer d'entrée d'historique.
 */
export function usePageNav(ids: readonly string[]): {
  active: Ref<string>
  go: (id: string) => void
} {
  const active = ref(ids[0] ?? '')

  function fromHash(): string | null {
    const id = decodeURIComponent(location.hash.slice(1))
    return ids.includes(id) ? id : null
  }

  function go(id: string) {
    if (ids.includes(id)) active.value = id
  }

  function onHashChange() {
    const id = fromHash()
    if (id) active.value = id
  }

  watch(active, (id) => {
    const target = id === ids[0] ? location.pathname + location.search : `#${id}`
    history.replaceState(history.state, '', target)
  })

  // Lue avant le premier rendu : la page demandée s'affiche directement, sans animation.
  active.value = fromHash() ?? active.value

  onMounted(() => window.addEventListener('hashchange', onHashChange))
  onBeforeUnmount(() => window.removeEventListener('hashchange', onHashChange))

  return { active, go }
}
