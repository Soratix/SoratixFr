import { onBeforeUnmount, onMounted, type Ref } from 'vue'

interface Particle {
  x: number
  y: number
  dx: number
  dy: number
  r: number
  age: number
  life: number
}

const COLOR = '89, 19, 110'
const MAX_ALPHA = 0.7
const FADE_IN = 2000 // ms
const LIFE = 15000 // ms

/**
 * Particules violettes qui dérivent derrière l'accueil, dessinées sur un seul canvas avec une
 * seule boucle. La boucle s'arrête quand l'accueil n'est plus visible ou que l'onglet est caché.
 */
export function useParticles(
  canvas: Ref<HTMLCanvasElement | null>,
  host: Ref<HTMLElement | null>,
): void {
  let ctx: CanvasRenderingContext2D | null = null
  let width = 0
  let height = 0
  let particles: Particle[] = []
  let frame = 0
  let last = 0
  let visible = true
  let resizeObserver: ResizeObserver | null = null
  let intersectionObserver: IntersectionObserver | null = null
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches

  const random = (min: number, max: number) => min + Math.random() * (max - min)

  function spawn(age = 0): Particle {
    return {
      x: random(0, width),
      y: random(0, height),
      dx: random(-0.75, 0.75),
      dy: random(-0.75, 0.75),
      r: random(1, 5),
      age,
      life: random(LIFE * 0.8, LIFE * 1.2),
    }
  }

  function alpha(p: Particle): number {
    if (reducedMotion) return MAX_ALPHA * 0.7
    if (p.age < FADE_IN) return (p.age / FADE_IN) * MAX_ALPHA
    return Math.max(0, 1 - (p.age - FADE_IN) / (p.life - FADE_IN)) * MAX_ALPHA
  }

  function draw() {
    if (!ctx) return
    ctx.clearRect(0, 0, width, height)
    for (const p of particles) {
      const a = alpha(p)
      if (a <= 0) continue
      ctx.fillStyle = `rgba(${COLOR}, ${a.toFixed(3)})`
      ctx.beginPath()
      ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2)
      ctx.fill()
    }
  }

  function step(now: number) {
    // Facteur 1 = une image à 60 i/s, pour garder la même vitesse quel que soit l'écran.
    const dt = last ? Math.min(now - last, 100) : 16.7
    const k = dt / 16.7
    last = now

    for (let i = 0; i < particles.length; i++) {
      const p = particles[i]!
      p.age += dt
      if (p.age >= p.life) {
        particles[i] = spawn()
        continue
      }
      p.x += p.dx * k
      p.y += p.dy * k
      if (p.x < 0 || p.x > width) p.dx *= -1
      if (p.y < 0 || p.y > height) p.dy *= -1
    }

    draw()
    frame = requestAnimationFrame(step)
  }

  function start() {
    if (reducedMotion || frame || !visible || document.hidden) return
    last = 0
    frame = requestAnimationFrame(step)
  }

  function stop() {
    if (frame) cancelAnimationFrame(frame)
    frame = 0
  }

  function resize() {
    const el = canvas.value
    const box = host.value
    if (!el || !box || !ctx) return
    const dpr = Math.min(window.devicePixelRatio || 1, 2)
    width = box.clientWidth
    height = box.clientHeight
    el.width = Math.round(width * dpr)
    el.height = Math.round(height * dpr)
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0)

    const count = width >= 768 ? 100 : 40
    if (particles.length === 0) {
      // Âges étalés : l'écran se remplit progressivement, comme avant, sans tout faire naître d'un coup.
      particles = Array.from({ length: count }, (_, i) =>
        spawn(reducedMotion ? FADE_IN : -i * 100),
      )
    } else {
      particles = particles.slice(0, count)
      while (particles.length < count) particles.push(spawn())
      for (const p of particles) {
        p.x = Math.min(p.x, width)
        p.y = Math.min(p.y, height)
      }
    }
    draw()
  }

  function onVisibilityChange() {
    if (document.hidden) stop()
    else start()
  }

  onMounted(() => {
    ctx = canvas.value?.getContext('2d') ?? null
    if (!ctx || !host.value) return

    resizeObserver = new ResizeObserver(resize)
    resizeObserver.observe(host.value)
    resize()

    intersectionObserver = new IntersectionObserver(([entry]) => {
      visible = entry?.isIntersecting ?? true
      if (visible) start()
      else stop()
    })
    intersectionObserver.observe(host.value)

    document.addEventListener('visibilitychange', onVisibilityChange)
    start()
  })

  onBeforeUnmount(() => {
    stop()
    resizeObserver?.disconnect()
    intersectionObserver?.disconnect()
    document.removeEventListener('visibilitychange', onVisibilityChange)
    particles = []
    ctx = null
  })
}
