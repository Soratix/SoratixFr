# Page unique dynamique — design

Date : 2026-12-18

## Intention

Le site public (accueil + créations) doit devenir **une seule page qui défile**, plus intuitive et plus
légère. Le visiteur arrive sur l'accueil animé, comprend tout de suite qu'il y a du contenu en dessous
et le découvre en faisant défiler. Les animations sont présentes mais discrètes et peu coûteuses.

## Objectifs

- Une seule page : accueil (hero) en haut, créations juste en dessous.
- Navigation évidente : on fait défiler, ou on clique dans le menu ou sur le bouton de l'accueil.
- Animations légères : particules optimisées, apparition douce des cartes au défilement.
- Performances : moins de travail par image, moins de JavaScript chargé.

## Non-objectifs

- Pas de changement d'identité visuelle : mêmes couleurs, même dégradé, même ambiance sombre et violette.
- La page admin (`/admin`) et la page introuvable ne changent pas.
- Pas de nouvelle section (à propos, contact…).

## Anti-objectifs

- Des animations qui rament sur mobile ou sur un PC modeste.
- Des animations qui gênent la lecture ou retardent l'accès au contenu.

## Approches envisagées

- **A. Deux écrans avec de vraies adresses** (`/`, `/creations`) : changement minimal, mais garde la logique
  « cliquer pour changer d'écran ».
- **B. Une seule page qui défile** — **choisie par Soratix** : c'est la plus intuitive, et elle correspond
  à l'idée d'une page unique dynamique.
- **C. Menu en haut sur ordinateur, en bas sur mobile** : ajoute un élément de design sans régler le fond.

## Design

### Structure (`HubView`)

```
┌──────────────────────────────┐
│  particules                  │
│        Soratix.fr            │  ← hero, hauteur d'écran
│   Bienvenue sur mon hub…     │
│   [ Voir mes créations ]     │
│            ⌄                 │  ← flèche qui pulse doucement
├──────────────────────────────┤
│       Mes créations          │  ← #creations
│  [Tout] [Internet] [Android] │
│  ┌────┐ ┌────┐ ┌────┐        │  ← cartes qui apparaissent en fondu
│  └────┘ └────┘ └────┘        │
└──────────────────────────────┘
   Accueil · Créations          ← barre du bas conservée
```

- Plus de `<transition>` entre composants ni de `overflow: hidden` : la page défile normalement
  (défilement natif, `scroll-behavior: smooth` sauf en mouvement réduit).
- La barre du bas reste. Ses boutons font défiler jusqu'à la section visée, et l'état actif suit la
  section visible (IntersectionObserver). L'état actif devient **lisible** : texte blanc avec un
  soulignement en dégradé, les autres en gris clair.
- L'adresse reflète la section (`/#creations`), sans ajouter d'entrée dans l'historique
  (`history.replaceState`). Ouvrir `soratix.fr/#creations` descend directement aux créations.
- Une marge basse est ajoutée pour que la barre fixe ne masque jamais le contenu.

### Accueil (`SectionHome`)

- Bouton « Voir mes créations » et flèche animée vers le bas.
- Particules redessinées sur **un seul `<canvas>`** avec **une seule boucle** `requestAnimationFrame`,
  au lieu de 100 éléments DOM avec 100 boucles. Rendu visuel équivalent (points violets qui dérivent,
  apparaissent et disparaissent).
- Moins de particules sur petit écran (environ 40 au lieu de 100).
- La boucle se met en pause quand l'accueil n'est plus visible (IntersectionObserver) ou quand l'onglet
  est caché.
- Si l'utilisateur a demandé moins d'animations (`prefers-reduced-motion`), on affiche des points fixes, sans mouvement.

### Créations (`SectionCreations`)

- Les filtres deviennent de vrais boutons (accessibles au clavier, `aria-pressed`). Un filtre « Tout »
  est ajouté et sélectionné par défaut.
- **Plus de pagination** : toutes les créations du filtre sont affichées dans la grille. Le site en
  compte peu, et une page qui défile se prête mal à une pagination. Cela supprime aussi les
  recalculs au redimensionnement.
- Les cartes apparaissent en fondu et légère montée quand elles entrent à l'écran (une fois,
  IntersectionObserver + CSS). Changer de filtre fait un fondu court (environ 200 ms) au lieu d'un
  remplacement brutal.
- Le bouton « Ouvrir » passe en opacité pleine (couleur turquoise), « Code » reste secondaire mais lisible.
  Toute la carte devient cliquable vers « Ouvrir » quand il existe (lien étendu), sans casser le lien « Code ».
- Pendant le chargement, des cartes fantômes de même taille remplacent « Chargement… », pour que la mise en page ne saute pas.
- Le survol n'agrandit plus les boutons (`scale`), qui faisait bouger le texte : il ne change que la couleur et la bordure.

### Performance et finitions (global)

- Supprimer l'import en double de Bootstrap JS (`bootstrap` + `bootstrap.bundle.min.js`). Garder un seul
  import, et seulement si l'admin en a besoin (à vérifier ; sinon, aucun).
- Police : remplacer `'Inter'` (jamais chargée) par une pile de polices système
  (`system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif`), donc aucun téléchargement.
- Éclaircir les textes gris secondaires pour un meilleur contraste.
- Nettoyer le CSS mort de `main.css` (`#projects`, `.col-lg-2`, transitions `fade`, `.particle`) une
  fois qu'il n'est plus utilisé.

## Contraintes

- Vue 3 + Vite + Bootstrap 5, aucune nouvelle dépendance.
- Doit fonctionner sur mobile (barre du bas, `100dvh`).

## Laissé à l'implémentation

- Les valeurs exactes de durée et d'easing (rester sous 400 ms pour les interactions).
- Le dessin précis de la flèche et du bouton de l'accueil, dans le style des `custom-button` existants.
