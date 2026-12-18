import { createRouter, createWebHistory } from 'vue-router'
import HubView from '@/views/HubView.vue'
import AdminView from '@/views/AdminView.vue'
import NotFoundView from '@/views/NotFoundView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'hub',
      component: HubView,
    },
    {
      path: '/admin',
      name: 'admin',
      component: AdminView,
    },
    // Toute autre adresse : page « introuvable » avec un lien vers l'accueil (le serveur renvoie
    // l'application pour n'importe quelle adresse, voir le Caddyfile du frontal).
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: NotFoundView,
    },
  ],
})

export default router
