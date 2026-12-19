<template>
  <div class="admin-page min-vh-100 text-light py-4">
    <div class="container admin-container">
      <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <h1 class="text-gradient fw-bold mb-1">Admin</h1>
          <p class="text-secondary mb-0">
            Chaque modification est en ligne dès qu'elle est enregistrée.
          </p>
        </div>
        <router-link to="/" class="custom-button">Voir le site</router-link>
      </header>

      <p
        v-if="notice"
        class="admin-notice mb-4"
        :class="notice.ok ? 'is-ok' : 'is-error'"
        role="status"
        aria-live="polite"
      >
        {{ notice.text }}
      </p>

      <div v-if="authLoading" class="admin-card mx-auto text-center" style="max-width: 420px">
        <p class="text-secondary mb-0">Vérification de la session…</p>
      </div>

      <div
        v-else-if="!isAuthenticated"
        class="admin-card mx-auto text-center"
        style="max-width: 420px"
      >
        <h2 class="h4 mb-3">Connexion admin</h2>
        <p class="text-secondary small mb-4">
          Seul le compte Discord autorisé peut accéder à cette page.
        </p>
        <p v-if="authError" class="text-danger small mb-3">{{ authError }}</p>
        <button type="button" class="custom-button discord-login w-100" @click="loginWithDiscord">
          Se connecter avec Discord
        </button>
      </div>

      <div v-else>
        <div
          class="admin-user-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4"
        >
          <div class="d-flex align-items-center gap-2">
            <img v-if="discordAvatarUrl" :src="discordAvatarUrl" alt="" class="discord-avatar" />
            <span class="text-secondary small">
              Connecté en tant que <strong class="text-light">{{ displayName }}</strong>
            </span>
          </div>
          <button type="button" class="custom-button" @click="logout">Déconnexion</button>
        </div>

        <!-- Créations -->
        <section class="admin-card mb-4" aria-labelledby="titre-creations">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 id="titre-creations" class="h5 mb-0">Créations ({{ tools.length }})</h2>
            <button
              v-if="!toolFormOpen"
              type="button"
              class="custom-button live"
              @click="openNewTool"
            >
              Nouvelle création
            </button>
          </div>

          <form v-if="toolFormOpen" class="admin-form mb-4" @submit.prevent="submitTool">
            <h3 class="h6 mb-3">
              {{ editingToolId ? `Modifier « ${toolForm.name} »` : 'Nouvelle création' }}
            </h3>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="tool-name">Nom</label>
                <input
                  id="tool-name"
                  v-model="toolForm.name"
                  class="form-control admin-input"
                  maxlength="80"
                  required
                />
              </div>
              <div class="col-md-3">
                <label class="form-label" for="tool-category">Catégorie</label>
                <select
                  id="tool-category"
                  v-model="toolForm.category"
                  class="form-select admin-input"
                  required
                >
                  <option v-for="cat in categories" :key="cat.key" :value="cat.key">
                    {{ cat.label }}
                  </option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label" for="tool-status">Statut</label>
                <select id="tool-status" v-model="toolForm.status" class="form-select admin-input">
                  <option value="live">En ligne</option>
                  <option value="dev">En développement</option>
                  <option value="planned">Prévu</option>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label" for="tool-description">Description</label>
                <textarea
                  id="tool-description"
                  v-model="toolForm.description"
                  class="form-control admin-input"
                  rows="2"
                  maxlength="300"
                  required
                />
              </div>
              <div class="col-md-5">
                <label class="form-label" for="tool-subdomain">Sous-domaine</label>
                <div class="input-group">
                  <input
                    id="tool-subdomain"
                    v-model="toolForm.subdomain"
                    class="form-control admin-input"
                    placeholder="cardtracker"
                    pattern="[a-z0-9]+(-[a-z0-9]+)*"
                    title="Lettres minuscules, chiffres et tirets"
                  />
                  <span class="input-group-text admin-addon">.soratix.fr</span>
                </div>
              </div>
              <div class="col-md-7">
                <label class="form-label" for="tool-url">ou adresse complète</label>
                <input
                  id="tool-url"
                  v-model="toolForm.url"
                  type="url"
                  class="form-control admin-input"
                  :placeholder="toolForm.subdomain ? buildToolUrl(toolForm.subdomain) : 'https://…'"
                  pattern="https://.+"
                  title="Adresse en https://"
                />
              </div>
              <div class="col-md-6">
                <label class="form-label" for="tool-tech"
                  >Technologies (séparées par des virgules)</label
                >
                <input
                  id="tool-tech"
                  v-model="toolForm.technologies"
                  class="form-control admin-input"
                  placeholder="vue, vite"
                />
              </div>
              <div class="col-md-6">
                <label class="form-label" for="tool-repo">Lien du repo (facultatif)</label>
                <input
                  id="tool-repo"
                  v-model="toolForm.repoUrl"
                  type="url"
                  class="form-control admin-input"
                  placeholder="https://github.com/…"
                  pattern="https://.+"
                  title="Adresse en https://"
                />
              </div>
              <div class="col-12">
                <div class="form-check">
                  <input
                    id="tool-public"
                    v-model="toolForm.public"
                    class="form-check-input"
                    type="checkbox"
                  />
                  <label class="form-check-label" for="tool-public">Visible sur le site</label>
                </div>
              </div>
              <div class="col-12">
                <details>
                  <summary class="small text-secondary">Options avancées</summary>
                  <div class="mt-2" style="max-width: 360px">
                    <label class="form-label" for="tool-icon-domain">Domaine de l'icône</label>
                    <input
                      id="tool-icon-domain"
                      v-model="toolForm.iconDomain"
                      class="form-control admin-input"
                      :placeholder="derivedIconDomain"
                    />
                    <small class="text-secondary">Vide : celui de l'adresse, ou du repo s'il n'y en a pas.</small>
                    <label class="form-label d-block mt-3" for="tool-icon-preset">Icône</label>
                    <select
                      id="tool-icon-preset"
                      v-model="toolForm.iconPreset"
                      class="form-select admin-input"
                    >
                      <option value="">Celle du domaine</option>
                      <option value="umbra">Umbra</option>
                      <option value="dalamud">Dalamud</option>
                    </select>
                  </div>
                </details>
              </div>
            </div>
            <div class="d-flex gap-2 mt-3">
              <button type="submit" class="custom-button live" :disabled="saving">
                {{ saving ? 'Enregistrement…' : 'Enregistrer' }}
              </button>
              <button type="button" class="custom-button" :disabled="saving" @click="closeToolForm">
                Annuler
              </button>
            </div>
          </form>

          <p v-if="tools.length === 0" class="text-secondary mb-0">
            Aucune création pour le moment.
          </p>
          <ul class="list-unstyled mb-0">
            <li v-for="tool in tools" :key="tool.id" class="admin-row">
              <div class="flex-grow-1 min-w-0">
                <strong class="d-block text-truncate">{{ tool.name }}</strong>
                <span class="small text-secondary">{{ categoryLabel(tool.category) }}</span>
                <span class="badge ms-2" :class="`status-${tool.status}`">{{
                  STATUS_LABELS[tool.status]
                }}</span>
                <span v-if="!tool.public" class="badge bg-secondary ms-1">Masquée</span>
              </div>
              <div class="d-flex gap-2 flex-shrink-0">
                <button
                  type="button"
                  class="custom-button"
                  :disabled="saving"
                  @click="openEditTool(tool)"
                >
                  Modifier
                </button>
                <button
                  type="button"
                  class="custom-button"
                  :disabled="saving"
                  @click="removeTool(tool)"
                >
                  Retirer
                </button>
              </div>
            </li>
          </ul>
        </section>

        <!-- Catégories -->
        <section class="admin-card" aria-labelledby="titre-categories">
          <h2 id="titre-categories" class="h5 mb-3">Catégories ({{ categories.length }})</h2>
          <ul class="list-unstyled mb-2">
            <li v-for="category in categories" :key="category.key" class="admin-row">
              <img :src="resolveCategoryIcon(category.icon)" alt="" class="category-preview" />
              <div class="flex-grow-1 min-w-0">
                <strong class="d-block">{{ category.label }}</strong>
                <span class="small text-secondary">{{ usage(category.key) }}</span>
              </div>
              <div class="d-flex gap-2 flex-shrink-0">
                <button
                  type="button"
                  class="custom-button"
                  :disabled="saving"
                  @click="openEditCategory(category)"
                >
                  Modifier
                </button>
                <button
                  type="button"
                  class="custom-button"
                  :disabled="saving || countToolsInCategory(category.key) > 0"
                  @click="removeCategory(category)"
                >
                  Supprimer
                </button>
              </div>
            </li>
          </ul>
          <p class="small text-secondary mb-4">
            Une catégorie ne peut être supprimée que si aucune création ne l'utilise.
          </p>

          <form class="admin-form" @submit.prevent="submitCategory">
            <h3 class="h6 mb-3">
              {{
                editingCategoryKey
                  ? `Modifier « ${categoryLabel(editingCategoryKey)} »`
                  : 'Nouvelle catégorie'
              }}
            </h3>
            <div class="d-flex flex-wrap align-items-end gap-3">
              <div style="min-width: 200px">
                <label class="form-label" for="category-label">Nom</label>
                <input
                  id="category-label"
                  v-model="categoryForm.label"
                  class="form-control admin-input"
                  maxlength="40"
                  required
                />
              </div>
              <div>
                <span class="form-label d-block">Icône</span>
                <div class="d-flex flex-wrap gap-2">
                  <button
                    v-for="icon in AVAILABLE_ICONS"
                    :key="icon.key"
                    type="button"
                    class="icon-picker"
                    :class="{ active: categoryForm.icon === icon.key }"
                    :aria-pressed="categoryForm.icon === icon.key"
                    @click="categoryForm.icon = icon.key"
                  >
                    <img :src="icon.preview" alt="" />
                    <span>{{ icon.label }}</span>
                  </button>
                  <label
                    class="icon-picker mb-0"
                    :class="{ active: isCustomIcon(categoryForm.icon) }"
                  >
                    <img v-if="isCustomIcon(categoryForm.icon)" :src="categoryForm.icon" alt="" />
                    <span>{{
                      isCustomIcon(categoryForm.icon) ? 'SVG importé' : 'Importer un SVG'
                    }}</span>
                    <input
                      type="file"
                      accept=".svg,image/svg+xml"
                      class="visually-hidden"
                      @change="importIcon"
                    />
                  </label>
                </div>
              </div>
              <div class="d-flex gap-2">
                <button type="submit" class="custom-button live" :disabled="saving">
                  {{ editingCategoryKey ? 'Enregistrer' : 'Ajouter' }}
                </button>
                <button
                  v-if="editingCategoryKey"
                  type="button"
                  class="custom-button"
                  @click="closeCategoryForm"
                >
                  Annuler
                </button>
              </div>
            </div>
          </form>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted, onBeforeUnmount } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useNoIndex } from '@/composables/useNoIndex'
import { useAuth } from '@/composables/useAuth'
import {
  loadHubData,
  saveHubData,
  getAllTools,
  getCategories,
  countToolsInCategory,
  createToolFromDraft,
  createCategoryFromDraft,
  buildToolUrl,
  slugify,
} from '@/composables/useTools'
import { AVAILABLE_ICONS, resolveCategoryIcon, getCategoryLabel } from '@/utils/categoryIcons'
import { readSvgFile, isCustomIcon } from '@/utils/svgUpload'
import type { Category, CategoryDraft, Tool, ToolDraft, ToolsData, ToolStatus } from '@/types/tool'

const STATUS_LABELS: Record<ToolStatus, string> = {
  live: 'En ligne',
  dev: 'En dev',
  planned: 'Prévu',
}

const route = useRoute()
const router = useRouter()
const {
  isAuthenticated,
  user,
  authError,
  authLoading,
  checkAuth,
  setAuthErrorFromQuery,
  loginWithDiscord,
  logout,
} = useAuth()

const tools = ref<Tool[]>([])
const categories = ref<Category[]>([])
const saving = ref(false)
const notice = ref<{ ok: boolean; text: string } | null>(null)
let noticeTimer: ReturnType<typeof setTimeout> | undefined

const toolFormOpen = ref(false)
const editingToolId = ref<string | null>(null)
const editingCategoryKey = ref<string | null>(null)

const emptyToolForm = (): ToolDraft => ({
  name: '',
  description: '',
  subdomain: '',
  url: '',
  category: categories.value[0]?.key ?? '',
  technologies: '',
  status: 'dev',
  public: true,
  iconDomain: '',
  iconPreset: '',
  repoUrl: '',
})
const emptyCategoryForm = (): CategoryDraft => ({ key: '', label: '', icon: 'web' })

const toolForm = reactive<ToolDraft>(emptyToolForm())
const categoryForm = reactive<CategoryDraft>(emptyCategoryForm())

const displayName = computed(() => user.value?.global_name || user.value?.username || 'Admin')
const discordAvatarUrl = computed(() =>
  user.value?.id && user.value.avatar
    ? `https://cdn.discordapp.com/avatars/${user.value.id}/${user.value.avatar}.png?size=64`
    : null,
)
const derivedIconDomain = computed(
  () => createToolFromDraft({ ...toolForm, iconDomain: '' }).iconDomain,
)

useNoIndex('Admin · Soratix.fr')

onMounted(async () => {
  const error = typeof route.query.error === 'string' ? route.query.error : null
  if (error) setAuthErrorFromQuery(error)
  if (error || route.query.auth) router.replace({ path: '/admin' })

  if (await checkAuth()) await reload()
})

onBeforeUnmount(() => clearTimeout(noticeTimer))

async function reload() {
  try {
    await loadHubData(true)
  } catch {
    showNotice(false, 'Impossible de charger les créations.')
  }
  tools.value = getAllTools()
  categories.value = getCategories()
}

function showNotice(ok: boolean, text: string) {
  clearTimeout(noticeTimer)
  notice.value = { ok, text }
  if (ok) noticeTimer = setTimeout(() => (notice.value = null), 4000)
}

/** Enregistre le nouvel état sur le serveur ; la page affiche toujours ce que le serveur a. */
async function save(next: ToolsData): Promise<boolean> {
  saving.value = true
  const result = await saveHubData(next)
  saving.value = false

  if (result.ok) {
    tools.value = getAllTools()
    categories.value = getCategories()
    showNotice(true, 'Enregistré, en ligne.')
    return true
  }

  showNotice(false, result.message)
  if (result.status === 401) {
    await checkAuth()
  } else {
    await reload()
  }
  return false
}

function current(): ToolsData {
  return { categories: categories.value, tools: tools.value }
}

function categoryLabel(key: string): string {
  return getCategoryLabel(categories.value, key)
}

function usage(key: string): string {
  const count = countToolsInCategory(key)
  return count === 0 ? 'Aucune création' : `${count} création${count > 1 ? 's' : ''}`
}

// --- Créations ---------------------------------------------------------------------------------

function openNewTool() {
  editingToolId.value = null
  Object.assign(toolForm, emptyToolForm())
  toolFormOpen.value = true
}

function openEditTool(tool: Tool) {
  editingToolId.value = tool.id
  // Adresse et domaine d'icône déduits : laissés vides pour qu'ils suivent le sous-domaine.
  const url = tool.subdomain && tool.url === buildToolUrl(tool.subdomain) ? '' : tool.url
  Object.assign(toolForm, {
    name: tool.name,
    description: tool.description,
    subdomain: tool.subdomain,
    url,
    category: tool.category,
    technologies: tool.technologies.join(', '),
    status: tool.status,
    public: tool.public,
    iconDomain: '',
    iconPreset: tool.iconPreset ?? '',
    repoUrl: tool.repoUrl ?? '',
  })
  if (tool.iconDomain !== derivedIconDomain.value) toolForm.iconDomain = tool.iconDomain
  toolFormOpen.value = true
}

function closeToolForm() {
  toolFormOpen.value = false
  editingToolId.value = null
}

function uniqueToolId(base: string): string {
  const taken = new Set(tools.value.map((tool) => tool.id))
  let id = base
  for (let n = 2; taken.has(id); n++) id = `${base}-${n}`
  return id
}

async function submitTool() {
  const built = createToolFromDraft({ ...toolForm })
  const id = editingToolId.value ?? uniqueToolId(built.id)
  const tool = { ...built, id }
  const nextTools = editingToolId.value
    ? tools.value.map((item) => (item.id === id ? tool : item))
    : [...tools.value, tool]

  if (await save({ ...current(), tools: nextTools })) closeToolForm()
}

async function removeTool(tool: Tool) {
  if (!confirm(`Retirer « ${tool.name} » du site ?`)) return
  if (editingToolId.value === tool.id) closeToolForm()
  await save({ ...current(), tools: tools.value.filter((item) => item.id !== tool.id) })
}

// --- Catégories --------------------------------------------------------------------------------

function openEditCategory(category: Category) {
  editingCategoryKey.value = category.key
  Object.assign(categoryForm, { key: category.key, label: category.label, icon: category.icon })
}

function closeCategoryForm() {
  editingCategoryKey.value = null
  Object.assign(categoryForm, emptyCategoryForm())
}

async function importIcon(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  try {
    categoryForm.icon = await readSvgFile(file)
  } catch (error) {
    showNotice(false, error instanceof Error ? error.message : 'Import du SVG impossible.')
  } finally {
    input.value = ''
  }
}

async function submitCategory() {
  let nextCategories: Category[]
  if (editingCategoryKey.value) {
    const key = editingCategoryKey.value
    const updated = { key, label: categoryForm.label.trim(), icon: categoryForm.icon }
    nextCategories = categories.value.map((item) => (item.key === key ? updated : item))
  } else {
    const created = createCategoryFromDraft({ ...categoryForm, key: slugify(categoryForm.label) })
    if (!created.key || categories.value.some((item) => item.key === created.key)) {
      showNotice(false, `Une catégorie « ${categoryForm.label.trim()} » existe déjà.`)
      return
    }
    nextCategories = [...categories.value, created]
  }

  if (await save({ ...current(), categories: nextCategories })) closeCategoryForm()
}

async function removeCategory(category: Category) {
  if (countToolsInCategory(category.key) > 0) return
  if (!confirm(`Supprimer la catégorie « ${category.label} » ?`)) return
  if (editingCategoryKey.value === category.key) closeCategoryForm()
  await save({
    ...current(),
    categories: categories.value.filter((item) => item.key !== category.key),
  })
}
</script>

<style scoped>
.admin-page {
  background-color: #14102a;
}

.admin-container {
  max-width: 960px;
}

.admin-card {
  background-color: rgba(10, 8, 21, 0.85);
  border: 1px solid rgba(106, 13, 173, 0.35);
  border-radius: 0.75rem;
  padding: 1.5rem;
}

.admin-form {
  padding: 1.25rem;
  border: 1px solid rgba(0, 255, 195, 0.25);
  border-radius: 0.5rem;
  background-color: rgba(0, 255, 195, 0.03);
}

.admin-row {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 0.75rem 1rem;
  margin-bottom: 0.5rem;
  background-color: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(106, 13, 173, 0.25);
  border-radius: 0.5rem;
}

.min-w-0 {
  min-width: 0;
}

.admin-user-bar {
  padding: 0.75rem 1rem;
  background-color: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(106, 13, 173, 0.25);
  border-radius: 0.5rem;
}

.discord-avatar {
  width: 2rem;
  height: 2rem;
  border-radius: 50%;
}

.discord-login {
  background-color: #5865f2;
  color: #fff;
  opacity: 1;
}

.discord-login:hover {
  background-color: #4752c4;
  filter: none;
}

.admin-notice {
  padding: 0.75rem 1rem;
  border-radius: 0.5rem;
  border: 1px solid;
}

.admin-notice.is-ok {
  color: #00ffc3;
  border-color: rgba(0, 255, 195, 0.4);
  background-color: rgba(0, 255, 195, 0.08);
}

.admin-notice.is-error {
  color: #ffb3c1;
  border-color: rgba(255, 99, 132, 0.5);
  background-color: rgba(255, 99, 132, 0.1);
}

.admin-input,
.admin-addon {
  background-color: #0a0715;
  border-color: rgba(106, 13, 173, 0.45);
  color: #f8f9fa;
}

.admin-input::placeholder {
  color: #6c757d;
}

.admin-input:focus {
  background-color: #0a0715;
  border-color: #00ffc3;
  color: #f8f9fa;
  box-shadow: 0 0 0 0.2rem rgba(0, 255, 195, 0.15);
}

.admin-addon {
  color: #adb5bd;
}

.custom-button:disabled {
  opacity: 0.3;
  cursor: not-allowed;
  transform: none;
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

.icon-picker {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.25rem;
  padding: 0.5rem 0.75rem;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(106, 13, 173, 0.35);
  border-radius: 0.5rem;
  color: #ccc;
  font-size: 0.85rem;
  cursor: pointer;
}

.icon-picker:focus-within {
  outline: 2px solid #00ffc3;
}

.icon-picker img {
  width: 1.75rem;
  height: 1.75rem;
  filter: brightness(0) invert(1);
}

.icon-picker.active {
  border-color: #00ffc3;
  color: #00ffc3;
  background-color: rgba(0, 255, 195, 0.08);
}

.category-preview {
  width: 2rem;
  height: 2rem;
  filter: brightness(0) invert(1);
}
</style>
