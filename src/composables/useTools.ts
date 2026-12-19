import { ref } from 'vue'
import type { Category, CategoryDraft, Tool, ToolsData, ToolDraft } from '@/types/tool'

const BASE_DOMAIN = 'soratix.fr'
const DATA_URL = '/api/hub/data.php'
const SAVE_URL = '/api/hub/save.php'
// Repli quand l'API PHP n'est pas servie (pnpm dev) : données livrées avec le site.
const FALLBACK_URL = '/tools.json'
// Anciennes copies locales de l'admin (avant l'enregistrement sur le serveur), effacées au chargement.
const LEGACY_STORAGE_KEYS = ['soratix-hub-data', 'soratix-tools-override']

const categories = ref<Category[]>([])
const tools = ref<Tool[]>([])
const loaded = ref(false)

export type SaveResult =
  | { ok: true; data: ToolsData }
  | { ok: false; status: number; message: string }

export function slugify(value: string): string {
  return value
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '')
}

/** Nom d'hôte d'une adresse, ou vide si elle est vide ou invalide. */
function hostOf(address: string): string {
  try {
    return address ? new URL(address).hostname : ''
  } catch {
    return ''
  }
}

export function buildToolUrl(subdomain: string): string {
  if (!subdomain.trim()) {
    return `https://${BASE_DOMAIN}`
  }
  return `https://${subdomain.trim()}.${BASE_DOMAIN}`
}

function normalizeData(data: Partial<ToolsData>): ToolsData {
  return {
    categories: data.categories ?? [],
    tools: (data.tools ?? []).map((tool) => ({
      ...tool,
      category: tool.category ?? (tool as Tool & { tech?: string }).tech ?? 'web',
    })),
  }
}

function setData(data: ToolsData): void {
  categories.value = data.categories
  tools.value = data.tools
  loaded.value = true
}

function clearLegacyStorage(): void {
  try {
    LEGACY_STORAGE_KEYS.forEach((key) => localStorage.removeItem(key))
  } catch {
    // Stockage indisponible (navigation privée stricte) : rien à effacer.
  }
}

async function fetchJson(url: string): Promise<Partial<ToolsData> | null> {
  try {
    const response = await fetch(url, { cache: 'no-store' })
    if (!response.ok || !response.headers.get('content-type')?.includes('json')) return null
    return (await response.json()) as Partial<ToolsData>
  } catch {
    return null
  }
}

export async function loadHubData(force = false): Promise<ToolsData> {
  if (loaded.value && !force) {
    return { categories: categories.value, tools: tools.value }
  }
  clearLegacyStorage()

  const raw = (await fetchJson(DATA_URL)) ?? (await fetchJson(FALLBACK_URL))
  if (!raw) {
    throw new Error('Impossible de charger les créations')
  }
  const data = normalizeData(raw)
  setData(data)
  return data
}

const SAVE_ERRORS: Record<string, string> = {
  unauthorized: 'Session expirée, reconnectez-vous.',
  origin: 'Requête refusée par le serveur.',
  storage: 'Le serveur n’a pas pu écrire les données.',
  too_large: 'Données trop volumineuses.',
}

/** Envoie tout l'état au serveur ; en cas de succès, l'état local devient celui du serveur. */
export async function saveHubData(next: ToolsData): Promise<SaveResult> {
  try {
    const response = await fetch(SAVE_URL, {
      method: 'POST',
      credentials: 'include',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(next),
    })
    const body = (await response.json().catch(() => ({}))) as {
      data?: ToolsData
      error?: string
      message?: string
    }
    if (response.ok && body.data) {
      setData(normalizeData(body.data))
      return { ok: true, data: body.data }
    }
    const message =
      body.message ??
      SAVE_ERRORS[body.error ?? ''] ??
      `Enregistrement impossible (erreur ${response.status}).`
    return { ok: false, status: response.status, message }
  } catch {
    return { ok: false, status: 0, message: 'Serveur injoignable. Vérifiez la connexion.' }
  }
}

export function getCategories(): Category[] {
  return [...categories.value]
}

export function getPublicTools(): Tool[] {
  return tools.value.filter((tool) => tool.public)
}

export function getAllTools(): Tool[] {
  return [...tools.value]
}

export function countToolsInCategory(categoryKey: string): number {
  return tools.value.filter((tool) => tool.category === categoryKey).length
}

export function createToolFromDraft(draft: ToolDraft): Tool {
  const subdomain = draft.subdomain.trim().toLowerCase()
  const url = draft.url.trim() || (subdomain ? buildToolUrl(subdomain) : '')
  const repoUrl = draft.repoUrl.trim()
  // Sans adresse, l'icône vient du lien du repo.
  const iconDomain = draft.iconDomain.trim() || hostOf(url || repoUrl) || BASE_DOMAIN

  return {
    id: slugify(draft.name) || `creation-${Date.now()}`,
    name: draft.name.trim(),
    description: draft.description.trim(),
    subdomain,
    url,
    category: draft.category,
    technologies: draft.technologies
      .split(',')
      .map((item) => item.trim())
      .filter(Boolean),
    status: draft.status,
    public: draft.public,
    iconDomain,
    ...(draft.iconPreset ? { iconPreset: draft.iconPreset } : {}),
    repoUrl,
  }
}

export function createCategoryFromDraft(draft: CategoryDraft): Category {
  return {
    key: slugify(draft.key || draft.label),
    label: draft.label.trim(),
    icon: draft.icon.trim() || 'web',
  }
}
