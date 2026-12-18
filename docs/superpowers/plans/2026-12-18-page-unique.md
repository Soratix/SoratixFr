# Page unique dynamique — plan de mise en œuvre

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal :** transformer le hub (accueil + créations) en une seule page qui défile, avec des animations légères et un meilleur rendement.

**Architecture :** `HubView` empile `SectionHome` puis `SectionCreations` dans le flux normal du document. Un composable `useActiveSection` observe les sections (IntersectionObserver) pour piloter l'état actif de `FooterNav` et le hash de l'adresse. Les particules passent sur un `<canvas>` piloté par une seule boucle.

**Tech Stack :** Vue 3 (`<script setup lang="ts">`), Vite, Bootstrap 5 (CSS seulement), TypeScript.

**Spec :** `docs/superpowers/specs/2026-12-18-page-unique-design.md`

## Global Constraints

- Aucune nouvelle dépendance (ni runtime ni dev). Le projet n'a pas de framework de test : la vérification se fait par `pnpm type-check`, `pnpm build`, `pnpm lint` et un contrôle dans le navigateur (`pnpm dev`).
- Couleurs inchangées : fond `#14102A`, violet `#6A0DAD`, lavande `#EBD6F8`, turquoise `#00ffc3`.
- Interactions ≤ 400 ms ; changement de filtre ≈ 200 ms.
- `prefers-reduced-motion: reduce` → pas de mouvement (particules fixes, pas de défilement doux, pas d'apparition animée).
- `/admin` et la page introuvable ne changent pas de comportement.
- Tous les textes visibles en français, avec accents.

## Review Focus

1. **Ouverture directe de `/#creations`** : la page doit arriver sur les créations, et pas rester sur l'accueil (vérification navigateur, tâche 2).
2. **Barre du bas fixe qui masque la fin des cartes** : la dernière ligne de cartes doit rester entièrement visible en bas de page (tâche 2, marge basse).
3. **Redimensionnement / rotation mobile** : le canvas doit suivre la taille du hero, sans étirement flou (tâche 3, `ResizeObserver` + `devicePixelRatio`).
4. **Catégorie sans création, ou chargement en échec** : le message « Aucune création disponible pour cette catégorie. » s'affiche ; « Tout » montre toutes les créations publiques (tâche 4).
5. **Admin et 404 après le changement du CSS global** (`html, body, #app`) : ces pages doivent s'afficher comme avant (vérification navigateur, tâche 5).

---

### Tâche 1 : nettoyage du chargement global

**Files :**
- Modify : `src/main.ts`, `src/assets/main.css`

- [ ] **Étape 1 :** dans `main.ts`, supprimer `import 'bootstrap'` et `import 'bootstrap/dist/js/bootstrap.bundle.min.js'` (aucun `data-bs-*` ni appel JS Bootstrap dans `src/`). Garder le CSS Bootstrap.
- [ ] **Étape 2 :** dans `main.css`, `font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;`. Remplacer `html, body, #app { height: 100%; display:flex; flex-direction:column }` par `min-height: 100%` + flex conservé, afin que le document puisse défiler. Ajouter `html { scroll-behavior: smooth; }` sous `@media (prefers-reduced-motion: no-preference)`.
- [ ] **Étape 3 :** supprimer le CSS mort : `.particle` + keyframes `fadeIn`/`fadeOut`, transitions `.fade-*`, `#projects*`, `#pagination*`, `.col-lg-2`. Supprimer `scale` des survols de `.custom-button` et `.tech-icon-wrapper` (garder couleur/bordure/ombre ; l'état `.active` garde sa bordure et son ombre, sans `scale`). `.custom-button` : opacité 1 au repos (plus 0.6).
- [ ] **Étape 4 :** `pnpm type-check` puis `pnpm build` → aucune erreur.
- [ ] **Étape 5 :** commit `perf: retire Bootstrap JS, police système, CSS mort`.

### Tâche 2 : structure page unique et navigation qui suit le défilement

**Files :**
- Create : `src/composables/useActiveSection.ts`
- Modify : `src/views/HubView.vue`, `src/components/FooterNav.vue`

**Interfaces :**
- Produces : `useActiveSection(ids: readonly string[]): { active: Ref<string>; scrollTo(id: string): void }`
  - `active` = id de la section qui occupe le plus le viewport (IntersectionObserver, seuils `[0, 0.25, 0.5, 0.75, 1]`), initialisé au premier id.
  - À chaque changement de `active` : `history.replaceState(null, '', id === ids[0] ? location.pathname : '#' + id)`.
  - `scrollTo(id)` : `document.getElementById(id)?.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth' })`.
  - Au montage, si `location.hash` correspond à un id, `scrollTo` sans animation (après `nextTick`).
  - Déconnecte l'observer au démontage.
- Section ids : `'accueil'` (hero) et `'creations'`.

- [ ] **Étape 1 :** écrire `useActiveSection.ts` selon l'interface.
- [ ] **Étape 2 :** `HubView` : supprimer `<transition>`, `currentSection`, `resetScroll`, `overflow: hidden` et `100dvh` ; rendre `<main><SectionHome/><SectionCreations/></main>` dans le flux, avec `padding-bottom` égal à la hauteur de la barre (≈ 4rem). Passer `active` et `scrollTo` à `FooterNav`.
- [ ] **Étape 3 :** `FooterNav` en `<script setup lang="ts">` : props `current: string`, emit `change(id: string)` ; sections `{ accueil: 'Accueil', creations: 'Créations' }`. Ajouter `aria-current="true"` sur le bouton actif. Style : actif = blanc + soulignement en dégradé (`#EBD6F8` → `#6A0DAD`, pseudo-élément de 2 px) ; inactif = `#b8b3c9` ; survol = blanc, sans `scale`.
- [ ] **Étape 4 :** `pnpm type-check && pnpm lint` → OK.
- [ ] **Étape 5 :** navigateur (`pnpm dev`) : défiler change l'état actif et l'adresse (`/` ↔ `/#creations`) ; cliquer « Créations » fait défiler ; ouvrir directement `/#creations` arrive sur les créations ; « Retour » du navigateur ne fait pas reculer section par section ; la dernière carte reste visible au-dessus de la barre.
- [ ] **Étape 6 :** commit `feat: page unique, navigation qui suit le défilement`.

### Tâche 3 : accueil — appel à l'action et particules sur canvas

**Files :**
- Create : `src/composables/useParticles.ts`
- Modify : `src/components/SectionHome.vue`

**Interfaces :**
- Consumes : `scrollTo` (via `emit('explore')` remonté à `HubView`, qui appelle `scrollTo('creations')`).
- Produces : `useParticles(canvas: Ref<HTMLCanvasElement | null>, host: Ref<HTMLElement | null>): void`
  - Nombre : 100 si largeur ≥ 768 px, sinon 40.
  - Particule : rayon 1–5 px, couleur `rgba(89, 19, 110, a)`, vitesse ±0.75 px/image, rebond sur les bords, durée de vie ~15 s : apparition sur 2 s puis extinction progressive, puis renaissance à une position aléatoire (même rendu qu'avant).
  - Une seule boucle `requestAnimationFrame`. Pause si le hero n'est pas visible (IntersectionObserver) ou si `document.hidden`. Reprise ensuite.
  - Taille : `ResizeObserver` sur `host`, canvas à `width * devicePixelRatio`, `ctx.scale(dpr, dpr)`.
  - `prefers-reduced-motion: reduce` : dessiner une seule image fixe, sans boucle.
  - Tout libérer au démontage.

- [ ] **Étape 1 :** écrire `useParticles.ts`.
- [ ] **Étape 2 :** `SectionHome` en `<script setup lang="ts">`, `id="accueil"`, `min-height: 100dvh` (repli `100vh`). `<canvas aria-hidden="true">` positionné en absolu derrière le contenu. Sous le sous-titre : bouton `custom-button live` « Voir mes créations » et flèche `⌄` (bouton `aria-label="Descendre vers les créations"`) avec une pulsation translateY de 6 px sur 2 s, désactivée en mouvement réduit. Les deux émettent `explore`.
- [ ] **Étape 3 :** sous-titre : couleur `#b8b3c9` (au lieu de `text-secondary`).
- [ ] **Étape 4 :** `pnpm type-check && pnpm lint` → OK.
- [ ] **Étape 5 :** navigateur : rendu des particules équivalent à l'ancien ; onglet Performance ou `requestAnimationFrame` : une seule boucle, arrêtée quand on est sur les créations ; redimensionner → canvas net, sans étirement ; en mode mobile (375 px) → moins de points ; en mouvement réduit émulé → points fixes.
- [ ] **Étape 6 :** commit `feat: accueil avec appel à l'action, particules sur canvas`.

### Tâche 4 : créations — filtres, grille sans pagination, cartes

**Files :**
- Modify : `src/components/SectionCreations.vue`

**Interfaces :**
- Consumes : `loadHubData`, `getCategories`, `getPublicTools` (inchangés).
- Constante : `ALL = '__all__'` ; filtre par défaut `ALL`, libellé « Tout ».

- [ ] **Étape 1 :** filtres en `<button type="button" :aria-pressed>` (classe `tech-icon-wrapper`), « Tout » en premier (sans icône, libellé seul, même hauteur). `filteredItems` = toutes les créations publiques si `ALL`.
- [ ] **Étape 2 :** supprimer pagination, `itemsPerPage`, `updateItemsPerPage` et l'écouteur `resize`. Grille : `col-12 col-sm-6 col-md-4 col-lg-3 col-xl-2`.
- [ ] **Étape 3 :** `<TransitionGroup>` ou `<Transition mode="out-in">` keyé sur le filtre : fondu de 200 ms. Apparition des cartes à l'entrée dans l'écran : classe `reveal` (opacité 0, translateY 12 px) → `is-visible` via un IntersectionObserver unique, déclenché une seule fois par carte, avec un décalage de 40 ms × index (max 6). Mouvement réduit → visible directement.
- [ ] **Étape 4 :** chargement : 4 cartes fantômes (`aria-hidden`), même largeur de colonne, hauteur ≈ 18rem, léger dégradé animé (désactivé en mouvement réduit), au lieu de « Chargement… ». Le message de liste vide reste inchangé.
- [ ] **Étape 5 :** cartes : `.card` en `position: relative` ; le lien « Ouvrir » porte `stretched-link` (Bootstrap) quand `item.url` existe ; « Code » passe au-dessus (`position: relative; z-index: 2`). Description en `#c9c4d6`.
- [ ] **Étape 6 :** `pnpm type-check && pnpm lint && pnpm build` → OK.
- [ ] **Étape 7 :** navigateur : « Tout » sélectionné par défaut ; Tab + Entrée sur un filtre fonctionne ; changer de filtre fait un fondu ; cliquer n'importe où sur une carte ouvre le site, « Code » ouvre le dépôt ; catégorie vide → message ; fantômes visibles en limitant le réseau (throttling).
- [ ] **Étape 8 :** commit `feat: créations sans pagination, filtres accessibles, cartes cliquables`.

### Tâche 5 : vérification finale

- [ ] **Étape 1 :** `pnpm build` → OK.
- [ ] **Étape 2 :** navigateur : `/admin` et `/nimporte-quoi` s'affichent comme avant ; parcours complet sur ordinateur (1280 px) et mobile (375 px) ; aucune erreur dans la console.
