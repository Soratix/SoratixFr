<template>
  <img
    v-if="currentSrc"
    :key="currentSrc"
    :src="currentSrc"
    :alt="alt"
    class="project-icon"
    loading="lazy"
    decoding="async"
    @load="checkLoaded"
    @error="tryNextSource"
  />
  <span v-else class="project-icon project-icon-fallback" aria-hidden="true">{{ initial }}</span>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { getSiteIconUrls, getSiteInitial, MIN_ICON_WIDTH } from '@/utils/siteIcon'
import type { IconPreset } from '@/types/tool'

const props = defineProps<{
  domain: string
  /** Icône fournie par le site : remplace celle du domaine. */
  preset?: IconPreset
  name?: string
  alt?: string
}>()

const sources = ref<string[]>([])
const index = ref(0)
const currentSrc = ref('')

const initial = computed(() => getSiteInitial(props.domain, props.name))

function resetSources() {
  sources.value = props.preset ? [`/icons/${props.preset}.png`] : getSiteIconUrls(props.domain)
  index.value = 0
  currentSrc.value = sources.value[0] ?? ''
}

function tryNextSource() {
  index.value += 1
  // Plus aucune source : on affiche l'initiale.
  currentSrc.value = sources.value[index.value] ?? ''
}

function checkLoaded(event: Event) {
  const img = event.target as HTMLImageElement
  // Seul le service de Google renvoie une image de remplacement (un globe de 16 px). On ne teste
  // pas la taille des icônes du site : un SVG sans dimensions peut avoir une largeur naturelle nulle.
  const fromGoogle =
    img.currentSrc.startsWith('https://www.google.com/s2/favicons') ||
    img.currentSrc.includes('gstatic.com/favicon')
  if (fromGoogle && img.naturalWidth < MIN_ICON_WIDTH) tryNextSource()
}

watch(
  () => [props.domain, props.preset],
  () => resetSources(),
  { immediate: true },
)
</script>

<style scoped>
.project-icon-fallback {
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: linear-gradient(135deg, rgba(235, 214, 248, 0.25), rgba(106, 13, 173, 0.45));
  color: #ebd6f8;
  font-weight: 700;
  font-size: 1.4rem;
  user-select: none;
}
</style>
