<template>
  <section class="container-fluid py-4 d-flex flex-column" id="creations">
    <h2 class="text-center text-gradient fw-bold display-5">Mes créations</h2>
    <p class="text-center section-subtitle mb-4">
      Applications, outils et projets hébergés sur Soratix
    </p>

    <div
      v-if="categories.length"
      class="d-flex justify-content-center flex-wrap gap-4 mt-2 mb-3"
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

    <div v-if="loading" class="row justify-content-center" id="creations-list" aria-hidden="true">
      <div v-for="n in 4" :key="n" class="col-12 col-sm-6 col-md-4 col-lg-3 col-xl-2 mb-4">
        <div class="card skeleton-card"></div>
      </div>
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

      <div v-else :key="selectedCategory" class="row justify-content-center" id="creations-list">
        <div
          v-for="(item, index) in filteredItems"
          :key="item.id"
          class="col-12 col-sm-6 col-md-4 col-lg-3 col-xl-2 mb-4"
        >
          <div
            v-reveal
            class="card text-center creation-card"
            :style="{ '--reveal-delay': `${Math.min(index, 6) * 40}ms` }"
          >
            <div class="card-body">
              <h3 class="card-title h4">{{ item.name }}</h3>
              <SiteIcon
                :domain="item.iconDomain"
                :name="item.name"
                :alt="''"
                class="mb-3 mx-auto"
              />
              <p class="card-text">{{ item.description }}</p>

              <div class="mb-2">
                <span v-if="item.subdomain || item.url" class="badge subdomain-badge">
                  {{ displaySubdomain(item) }}
                </span>
                <span class="badge ms-2" :class="statusClass(item.status)">
                  {{ statusLabel(item.status) }}
                </span>
              </div>

              <div
                v-if="item.technologies.length"
                class="d-flex flex-wrap justify-content-center gap-1 mb-3"
              >
                <span v-for="tech in item.technologies" :key="tech" class="badge tech-badge">{{
                  tech
                }}</span>
              </div>

              <div class="d-flex justify-content-center gap-2 mt-auto">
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

// Apparition des cartes quand elles entrent à l'écran : un seul observateur pour toutes,
// et chaque carte n'est animée qu'une fois. Après un changement de filtre, le fondu de la
// grille suffit : on n'ajoute pas l'apparition par-dessus, pour rester rapide.
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
let filterChanged = false
watch(selectedCategory, () => {
  filterChanged = true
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
})

function displaySubdomain(item: Tool): string {
  return item.subdomain ? `${item.subdomain}.soratix.fr` : 'soratix.fr'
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

.creation-card {
  position: relative;
  height: 100%;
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
.skeleton-card {
  height: 18rem;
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
  .grid-fade-leave-active {
    transition: none;
  }
}
</style>
