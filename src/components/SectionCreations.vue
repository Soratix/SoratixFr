<template>
  <section class="container-fluid py-4 d-flex flex-column" id="creations">
    <h2 class="text-center text-gradient fw-bold display-5 creations-title">Mes créations</h2>
    <p class="text-center section-subtitle creations-subtitle mb-4">
      Applications, outils et projets hébergés sur Soratix
    </p>

    <div
      v-if="categories.length"
      class="d-flex justify-content-center flex-wrap gap-4 mt-2 mb-3 creations-filters"
      role="group"
      aria-label="Filtrer par catégorie"
    >
      <button
        type="button"
        class="tech-icon-wrapper filter-button"
        :class="{ active: selectedCategory === ALL }"
        :aria-pressed="selectedCategory === ALL"
        @click="selectedCategory = ALL"
      >
        <svg class="tech-icon filter-all-icon" viewBox="0 0 24 24" aria-hidden="true">
          <rect x="3" y="3" width="7.5" height="7.5" rx="1.5" />
          <rect x="13.5" y="3" width="7.5" height="7.5" rx="1.5" />
          <rect x="3" y="13.5" width="7.5" height="7.5" rx="1.5" />
          <rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.5" />
        </svg>
        <small class="text-light d-block text-center mt-2">Tout</small>
      </button>
      <button
        v-for="category in categories"
        :key="category.key"
        type="button"
        class="tech-icon-wrapper filter-button"
        :class="{ active: selectedCategory === category.key }"
        :aria-pressed="selectedCategory === category.key"
        @click="selectedCategory = category.key"
      >
        <img :src="resolveCategoryIcon(category.icon)" alt="" class="tech-icon" />
        <small class="text-light d-block text-center mt-2">{{ category.label }}</small>
      </button>
    </div>

    <div v-if="loading" class="carousel-skeleton" aria-hidden="true">
      <div v-for="n in 4" :key="n" class="card skeleton-card"></div>
    </div>

    <p v-else-if="loadError" class="text-center section-subtitle py-5" role="status">
      Impossible de charger les créations pour le moment. Réessaie dans quelques instants.
    </p>

    <Transition v-else name="grid-fade" mode="out-in">
      <div
        v-if="filteredItems.length === 0"
        :key="`vide-${selectedCategory}`"
        class="text-center section-subtitle py-5"
      >
        Aucune création disponible pour cette catégorie.
      </div>

      <div v-else :key="selectedCategory" class="carousel" id="creations-list">
        <div class="carousel-row">
          <button
            v-if="pages.length > 1"
            type="button"
            class="carousel-arrow"
            aria-label="Page précédente"
            :disabled="page === 0"
            @click="goToPage(page - 1)"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6" /></svg>
          </button>

          <div
            ref="viewportRef"
            class="carousel-viewport"
            @touchstart.passive="onTouchStart"
            @touchend="onTouchEnd"
          >
            <div class="carousel-track" :style="{ transform: `translateX(${-page * 100}%)` }">
              <div
                v-for="(pageItems, pageNumber) in pages"
                :key="pageNumber"
                class="carousel-page"
                :inert="pageNumber !== page"
                :aria-hidden="pageNumber !== page ? 'true' : undefined"
              >
                <div
                  v-for="(item, index) in pageItems"
                  :key="item.id"
                  class="carousel-slot"
                  :style="{ flexBasis: slotBasis }"
                >
                  <div
                    v-reveal
                    class="card text-center creation-card"
                    :style="{ '--reveal-delay': `${index * 60}ms` }"
                  >
                    <div class="card-body">
                      <h3 class="card-title h4">{{ item.name }}</h3>
                      <SiteIcon
                        :domain="item.iconDomain"
                        :preset="item.iconPreset"
                        :name="item.name"
                        :alt="''"
                        class="mb-3 mx-auto"
                      />
                      <p class="card-text">{{ item.description }}</p>

                      <div class="mb-2">
                        <span v-if="displayHost(item)" class="badge subdomain-badge me-2">
                          {{ displayHost(item) }}
                        </span>
                        <span class="badge" :class="statusClass(item.status)">
                          {{ statusLabel(item.status) }}
                        </span>
                      </div>

                      <div
                        v-if="item.technologies.length"
                        class="d-flex flex-wrap justify-content-center gap-1 mb-3"
                      >
                        <span
                          v-for="tech in item.technologies"
                          :key="tech"
                          class="badge tech-badge"
                          >{{ tech }}</span
                        >
                      </div>

                      <div class="d-flex justify-content-center gap-2">
                        <a
                          v-if="item.url"
                          :href="item.url"
                          class="custom-button live card-action stretched-link"
                          target="_blank"
                          rel="noopener noreferrer"
                        >
                          Ouvrir
                        </a>
                        <a
                          v-if="item.repoUrl"
                          :href="item.repoUrl"
                          class="custom-button code card-action card-action-secondary"
                          target="_blank"
                          rel="noopener noreferrer"
                        >
                          Code
                        </a>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <button
            v-if="pages.length > 1"
            type="button"
            class="carousel-arrow"
            aria-label="Page suivante"
            :disabled="page === pages.length - 1"
            @click="goToPage(page + 1)"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" /></svg>
          </button>
        </div>

        <div v-if="pages.length > 1" class="carousel-dots" role="group" aria-label="Pages">
          <button
            v-for="(_, pageNumber) in pages"
            :key="pageNumber"
            type="button"
            class="carousel-dot"
            :class="{ active: pageNumber === page }"
            :aria-label="`Page ${pageNumber + 1} sur ${pages.length}`"
            :aria-current="pageNumber === page ? 'true' : undefined"
            @click="goToPage(pageNumber)"
          ></button>
        </div>
      </div>
    </Transition>
  </section>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount, watch, type Directive } from 'vue'
import { loadHubData, getPublicTools, getCategories } from '@/composables/useTools'
import SiteIcon from '@/components/SiteIcon.vue'
import { resolveCategoryIcon } from '@/utils/categoryIcons'
import type { Category, Tool, ToolStatus } from '@/types/tool'

const ALL = '__all__'

const loading = ref(true)
const loadError = ref(false)
const selectedCategory = ref(ALL)
const categories = ref<Category[]>([])
const publicItems = ref<Tool[]>([])

const filteredItems = computed(() =>
  selectedCategory.value === ALL
    ? publicItems.value
    : publicItems.value.filter((item) => item.category === selectedCategory.value),
)

// --- Pages de cartes ----------------------------------------------------------------------------
// Une seule ligne de cartes : autant qu'il en tient dans la largeur, le reste sur les pages suivantes.

const CARD_MIN_WIDTH = 260
const CARD_GAP = 24
const MAX_PER_PAGE = 6

const page = ref(0)
const perPage = ref(4)
const viewportRef = ref<HTMLElement | null>(null)
let resizeObserver: ResizeObserver | null = null

const pages = computed(() => {
  const chunks: Tool[][] = []
  for (let i = 0; i < filteredItems.value.length; i += perPage.value) {
    chunks.push(filteredItems.value.slice(i, i + perPage.value))
  }
  return chunks
})

// Largeur d'une carte : identique sur toutes les pages, même la dernière qui n'est pas pleine.
const slotBasis = computed(
  () => `calc((100% - ${(perPage.value - 1) * CARD_GAP}px) / ${perPage.value})`,
)

function measure(width: number) {
  const fit = Math.floor((width + CARD_GAP) / (CARD_MIN_WIDTH + CARD_GAP))
  perPage.value = Math.min(MAX_PER_PAGE, Math.max(1, fit))
}

watch(pages, (list) => {
  if (page.value > list.length - 1) page.value = Math.max(0, list.length - 1)
})

// Le viewport est recréé à chaque changement de filtre (transition) : on suit le nouveau.
watch(viewportRef, (el, old) => {
  if (old) resizeObserver?.unobserve(old)
  if (!el) return
  resizeObserver ??= new ResizeObserver((entries) => {
    const entry = entries[entries.length - 1]
    if (entry) measure(entry.contentRect.width)
  })
  resizeObserver.observe(el)
  measure(el.clientWidth)
})

function goToPage(target: number) {
  page.value = Math.min(pages.value.length - 1, Math.max(0, target))
}

// Balayage sur écran tactile.
let touchStartX: number | null = null

function onTouchStart(event: TouchEvent) {
  touchStartX = event.touches[0]?.clientX ?? null
}

function onTouchEnd(event: TouchEvent) {
  const endX = event.changedTouches[0]?.clientX
  if (touchStartX === null || endX === undefined) return
  const dx = endX - touchStartX
  touchStartX = null
  if (Math.abs(dx) > 50) goToPage(page.value + (dx < 0 ? 1 : -1))
}

// Apparition des cartes quand elles entrent à l'écran : un seul observateur pour toutes,
// et chaque carte n'est animée qu'une fois. Après un changement de filtre, le fondu de la
// grille suffit : on n'ajoute pas l'apparition par-dessus, pour rester rapide.
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
let filterChanged = false
watch(selectedCategory, () => {
  filterChanged = true
  page.value = 0
})
let revealObserver: IntersectionObserver | null = null

function getRevealObserver(): IntersectionObserver {
  revealObserver ??= new IntersectionObserver(
    (entries, observer) => {
      for (const entry of entries) {
        if (!entry.isIntersecting) continue
        entry.target.classList.add('is-visible')
        observer.unobserve(entry.target)
      }
    },
    { rootMargin: '0px 0px -5% 0px' },
  )
  return revealObserver
}

const vReveal: Directive<HTMLElement> = {
  mounted(el) {
    if (reducedMotion || filterChanged) return
    el.classList.add('reveal')
    getRevealObserver().observe(el)
  },
  beforeUnmount(el) {
    revealObserver?.unobserve(el)
  },
}

onMounted(async () => {
  try {
    await loadHubData()
    categories.value = getCategories()
    publicItems.value = getPublicTools()
  } catch {
    loadError.value = true
  } finally {
    loading.value = false
  }
})

onBeforeUnmount(() => {
  revealObserver?.disconnect()
  revealObserver = null
  resizeObserver?.disconnect()
  resizeObserver = null
})

/** Domaine affiché sur la carte : celui de l'adresse (vide s'il n'y en a pas). */
function displayHost(item: Tool): string {
  try {
    return item.url ? new URL(item.url).hostname : ''
  } catch {
    return ''
  }
}

function statusLabel(status: ToolStatus): string {
  return { live: 'En ligne', dev: 'En dev', planned: 'Prévu' }[status]
}

function statusClass(status: ToolStatus): string {
  return { live: 'status-live', dev: 'status-dev', planned: 'status-planned' }[status]
}
</script>

<style scoped>
.section-subtitle {
  color: #b8b3c9;
}

.filter-button {
  background: transparent;
  border: 1px solid transparent;
  color: inherit;
  min-width: 5.5rem;
}

.filter-button:focus-visible {
  outline: 2px solid #00ffc3;
  outline-offset: 2px;
}

/* Écrans bas ou étroits : en-tête plus compact pour que les cartes et les points tiennent sans défiler. */
@media (max-height: 800px), (max-width: 575.98px) {
  .creations-title {
    font-size: 2rem;
    margin-bottom: 0.25rem;
  }

  .creations-subtitle {
    margin-bottom: 0.5rem !important;
  }

  .creations-filters {
    gap: 0.75rem !important;
    margin-top: 0 !important;
    margin-bottom: 0 !important;
  }

  .filter-button {
    min-width: 4rem;
    padding: 0.35rem;
  }

  .filter-button .tech-icon {
    height: 2rem;
  }
}

@media (max-width: 575.98px) {
  .creations-subtitle {
    display: none;
  }

  .creations-filters {
    flex-wrap: nowrap !important;
  }

  .creation-card .card-text {
    -webkit-line-clamp: 4;
  }
}

.filter-all-icon {
  fill: #ffffff;
  filter: none;
  padding: 0.35rem;
}

.subdomain-badge {
  background-color: rgba(106, 13, 173, 0.35);
  color: #ebd6f8;
  font-weight: 500;
}

.tech-badge {
  background-color: rgba(0, 255, 195, 0.12);
  color: #00ffc3;
  border: 1px solid rgba(0, 255, 195, 0.25);
}

.status-live {
  background-color: rgba(0, 255, 195, 0.15);
  color: #00ffc3;
}

.status-dev {
  background-color: rgba(255, 193, 7, 0.15);
  color: #ffc107;
}

.status-planned {
  background-color: rgba(108, 117, 125, 0.25);
  color: #adb5bd;
}

/* --- Ligne de cartes en pages --- */
.carousel {
  flex: 1;
  min-height: 0;
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 0.75rem;
}

.carousel-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

/* Coupe seulement sur les côtés : l'ombre et le soulèvement des cartes au survol restent visibles. */
.carousel-viewport {
  flex: 1;
  min-width: 0;
  overflow-x: clip;
  touch-action: pan-y;
}

.carousel-track {
  display: flex;
  transition: transform 0.65s cubic-bezier(0.65, 0, 0.35, 1);
}

.carousel-page {
  flex: 0 0 100%;
  box-sizing: border-box;
  display: flex;
  justify-content: center;
  gap: 24px;
  padding: 12px 6px 16px;
}

.carousel-slot {
  flex-grow: 0;
  flex-shrink: 0;
  display: flex;
}

.carousel-arrow {
  flex: 0 0 auto;
  width: 2.75rem;
  height: 2.75rem;
  display: grid;
  place-items: center;
  border: 1px solid rgba(235, 214, 248, 0.25);
  border-radius: 50%;
  background: rgba(106, 13, 173, 0.2);
  color: #ebd6f8;
  cursor: pointer;
  transition:
    opacity 0.2s ease,
    border-color 0.2s ease,
    background-color 0.2s ease;
}

.carousel-arrow svg {
  width: 22px;
  height: 22px;
  fill: none;
  stroke: currentColor;
  stroke-width: 2;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.carousel-arrow:hover:not(:disabled),
.carousel-arrow:focus-visible {
  border-color: #00ffc3;
  background: rgba(0, 255, 195, 0.12);
  outline: none;
}

.carousel-arrow:disabled {
  opacity: 0.25;
  cursor: default;
}

.carousel-dots {
  display: flex;
  justify-content: center;
  gap: 0.5rem;
}

.carousel-dot {
  width: 8px;
  height: 8px;
  padding: 0;
  border: 0;
  border-radius: 4px;
  background: rgba(235, 214, 248, 0.3);
  cursor: pointer;
  transition:
    width 0.3s ease,
    background-color 0.3s ease;
}

.carousel-dot.active {
  width: 24px;
  background: linear-gradient(to right, #ebd6f8, #6a0dad);
}

.carousel-dot:focus-visible {
  outline: 2px solid #00ffc3;
  outline-offset: 2px;
}

@media (max-width: 575.98px) {
  .carousel-arrow {
    display: none;
  }
}

/* --- Cartes : toutes de la même taille --- */
.creation-card {
  position: relative;
  width: 100%;
}

/* Titre sur deux lignes au plus, avec la place de deux lignes : les icônes restent alignées. */
.creation-card .card-title {
  min-height: 2.4em;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  line-height: 1.2;
}

.creation-card:hover,
.creation-card:focus-within {
  transform: translateY(-4px);
  box-shadow: #6a0dad 0px 4px 20px 0px;
}

.creation-card .card-body {
  height: 100%;
  justify-content: flex-start;
}

.creation-card .card-text {
  color: #c9c4d6;
  display: -webkit-box;
  -webkit-line-clamp: 5;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

/* La place libre va sous la description : badges et boutons au même niveau sur toutes les cartes.
   (Pas de flex-grow sur la description : la ligne coupée réapparaîtrait dans la place ajoutée.) */
.creation-card .card-text + div {
  margin-top: auto;
}

@media (max-height: 800px) {
  .creation-card .card-text {
    -webkit-line-clamp: 3;
  }
}

/* Boutons des cartes : pleine opacité, et le survol change la couleur sans agrandir. */
.card-action {
  opacity: 1;
}

/* Sélecteur plus spécifique que .custom-button:hover (main.css, chargé après en production) :
   un transform ou un filter sur le lien réduirait la zone cliquable du stretched-link à
   la taille du bouton. */
.creation-card .card-action:hover,
.creation-card .card-action:focus-visible {
  transform: none;
  filter: none;
  border-color: rgba(0, 255, 195, 0.6);
}

.card-action-secondary {
  position: relative;
  z-index: 2;
}

.card-action.stretched-link:focus-visible {
  outline: 2px solid #00ffc3;
  outline-offset: 2px;
}

/* Apparition au défilement */
.reveal {
  opacity: 0;
  transform: translateY(12px);
  transition:
    opacity 0.35s ease var(--reveal-delay, 0ms),
    transform 0.35s ease var(--reveal-delay, 0ms),
    box-shadow 0.2s ease;
}

.reveal.is-visible {
  opacity: 1;
  transform: none;
}

.reveal.is-visible:hover,
.reveal.is-visible:focus-within {
  transform: translateY(-4px);
  transition-delay: 0ms;
}

/* Changement de filtre */
.grid-fade-enter-active,
.grid-fade-leave-active {
  transition: opacity 0.2s ease;
}

.grid-fade-enter-from,
.grid-fade-leave-to {
  opacity: 0;
}

/* Cartes fantômes pendant le chargement */
.carousel-skeleton {
  flex: 1;
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 24px;
  padding: 0 4rem;
  overflow: hidden;
}

.skeleton-card {
  flex: 0 1 260px;
  height: 22rem;
  background: linear-gradient(
    100deg,
    rgba(255, 255, 255, 0.03) 30%,
    rgba(255, 255, 255, 0.08) 50%,
    rgba(255, 255, 255, 0.03) 70%
  );
  background-size: 200% 100%;
  animation: skeleton-shimmer 1.4s ease-in-out infinite;
}

@keyframes skeleton-shimmer {
  from {
    background-position: 100% 0;
  }
  to {
    background-position: -100% 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .skeleton-card {
    animation: none;
  }

  .grid-fade-enter-active,
  .grid-fade-leave-active,
  .carousel-track {
    transition: none;
  }
}
</style>
