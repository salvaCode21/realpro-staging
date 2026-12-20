// Click ripple for buttons (20 Dec 2026). One listener for the whole app; styles in design.css (.fx-ripple).
const SELECTOR = '.ui-btn, .fx-btn, .btn-dark, .btn-ghost, .btn-light, .btn-outline-light'

export function installButtonFx() {
  if (typeof window === 'undefined') return
  if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return

  document.addEventListener('pointerdown', (e) => {
    const btn = e.target.closest?.(SELECTOR)
    if (!btn || btn.disabled || btn.getAttribute('aria-disabled') === 'true') return

    const r = btn.getBoundingClientRect()
    const x = e.clientX - r.left, y = e.clientY - r.top
    // scale the 12px dot until it covers the farthest corner
    const reach = Math.hypot(Math.max(x, r.width - x), Math.max(y, r.height - y))

    const dot = document.createElement('span')
    dot.className = 'fx-ripple'
    dot.style.left = x + 'px'
    dot.style.top = y + 'px'
    dot.style.setProperty('--fx-r', String(Math.ceil(reach / 6) + 1))
    btn.appendChild(dot)
    dot.addEventListener('animationend', () => dot.remove(), { once: true })
  }, { passive: true })
}
