/**
 * Edvora smooth scrolling
 * --------------------------------------------------------------------------
 * Default engine : Lenis (safe with the existing fixed header, modals,
 *                  sidebars and nested scroll areas).
 * Optional engine: GSAP ScrollSmoother. Enable per page by adding
 *                  data-smooth-scroller="smoother" to <html> and wrapping the
 *                  scrolling content in:
 *                    <div id="smooth-wrapper"><div id="smooth-content">…</div></div>
 *                  Fixed UI (header, modals, chat widget, sidebar) must stay
 *                  outside #smooth-content or it will scroll with the page.
 *
 * Lenis and ScrollSmoother are two competing scroll engines, so only one is
 * ever created on a page.
 */

import Lenis from 'lenis';
import { gsap } from 'gsap';
import ScrollTrigger from 'gsap/ScrollTrigger';
import ScrollSmoother from 'gsap/ScrollSmoother';

import 'lenis/dist/lenis.css';
import '../css/smooth-scroll.css';
import { initMotion } from './motion';

gsap.registerPlugin(ScrollTrigger, ScrollSmoother);

const CONFIG = {
    lenis: {
        duration: 1.05,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        smoothWheel: true,
        syncTouch: false,          // keep native momentum on touch devices
        touchMultiplier: 1.4,
        wheelMultiplier: 1,
        autoRaf: false,            // driven by the GSAP ticker below
        anchors: false,            // handled by our delegated listener
        respectReducedMotion: true,
        autoResize: true,
        prevent: shouldPreventLenis,
    },
    smoother: {
        smooth: 1.2,
        effects: true,
        smoothTouch: 0.1,
        normalizeScroll: true,
        ignoreMobileResize: true,
    },
    anchorOffset: -88,
};

const state = {
    engine: 'native',
    lenis: null,
    smoother: null,
    initialized: false,
};

/* -------------------------------------------------------------------------- */
/* Helpers                                                                    */
/* -------------------------------------------------------------------------- */

function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function isSmootherRequested() {
    return (
        document.documentElement.dataset.smoothScroller === 'smoother' &&
        document.getElementById('smooth-wrapper') &&
        document.getElementById('smooth-content')
    );
}

function isScrollDisabled() {
    return (
        document.documentElement.dataset.smoothScroll === 'off' ||
        document.body?.dataset.smoothScroll === 'off'
    );
}

/**
 * True when the element can actually be scrolled by the user. Used so that
 * Lenis yields to sidebars, chat feeds, modals and any other nested scroller.
 */
function isScrollableElement(element) {
    if (!(element instanceof Element)) return false;

    const style = window.getComputedStyle(element);
    const canScrollY =
        /(auto|scroll|overlay)/.test(style.overflowY) &&
        element.scrollHeight > element.clientHeight + 1;
    const canScrollX =
        /(auto|scroll|overlay)/.test(style.overflowX) &&
        element.scrollWidth > element.clientWidth + 1;

    return canScrollY || canScrollX;
}

function shouldPreventLenis(node) {
    if (!(node instanceof Element)) return false;

    // Explicit opt-outs and native controls.
    if (
        node.closest(
            '[data-lenis-prevent], [data-lenis-prevent-wheel], [data-lenis-prevent-touch], ' +
            'textarea, select, input, [contenteditable="true"], ' +
            '.modal, .offcanvas, .dropdown-menu'
        )
    ) {
        return true;
    }

    // Any scrollable ancestor keeps its native scroll behaviour.
    let element = node;
    while (element && element !== document.body && element !== document.documentElement) {
        if (isScrollableElement(element)) return true;
        element = element.parentElement;
    }

    return false;
}

function refresh() {
    state.lenis?.resize();
    ScrollTrigger.refresh();
}

/* -------------------------------------------------------------------------- */
/* Engines                                                                    */
/* -------------------------------------------------------------------------- */

function createLenis() {
    const lenis = new Lenis(CONFIG.lenis);

    // Drive ScrollTrigger from Lenis' virtual scroll position.
    lenis.on('scroll', ScrollTrigger.update);

    // Drive Lenis from GSAP's ticker so both share one rAF loop.
    gsap.ticker.add((time) => lenis.raf(time * 1000));
    gsap.ticker.lagSmoothing(0);

    state.lenis = lenis;
    state.engine = 'lenis';
    document.documentElement.classList.add('lenis', 'lenis-smooth');
    window.lenis = lenis;

    return lenis;
}

function createSmoother() {
    const smoother = ScrollSmoother.create({
        wrapper: '#smooth-wrapper',
        content: '#smooth-content',
        ...CONFIG.smoother,
    });

    state.smoother = smoother;
    state.engine = 'smoother';
    window.smoother = smoother;

    return smoother;
}

/* -------------------------------------------------------------------------- */
/* Behaviour                                                                  */
/* -------------------------------------------------------------------------- */

function exposeApi() {
    window.gsap = window.gsap || gsap;
    window.ScrollTrigger = window.ScrollTrigger || ScrollTrigger;
    window.ScrollSmoother = window.ScrollSmoother || ScrollSmoother;

    window.edvoraSmoothScroll = {
        engine: state.engine,
        lenis: state.lenis,
        smoother: state.smoother,
        gsap,
        ScrollTrigger,
        ScrollSmoother,
        refresh,

        scrollTo(target, options = {}) {
            const offset = options.offset ?? CONFIG.anchorOffset;

            if (state.lenis) {
                state.lenis.scrollTo(target, { offset, ...options });
                return;
            }

            if (state.smoother) {
                state.smoother.scrollTo(target, true, 'top top');
                return;
            }

            const element =
                typeof target === 'string' ? document.querySelector(target) : target;
            element?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },

        stop() {
            state.lenis?.stop();
            state.smoother?.paused(true);
        },

        start() {
            state.lenis?.start();
            state.smoother?.paused(false);
        },
    };
}

/**
 * Bootstrap modals, offcanvas panels and the custom mobile drawer all lock
 * body scrolling. Stop Lenis while the body is locked so the background
 * cannot scroll and restart it when the overlay closes.
 */
function bindOverlayObserver() {
    if (!state.lenis) return;

    let frame = null;
    const sync = () => {
        if (frame) cancelAnimationFrame(frame);
        frame = requestAnimationFrame(() => {
            const locked = window.getComputedStyle(document.body).overflow === 'hidden';

            if (locked) {
                state.lenis.stop();
            } else {
                state.lenis.start();
                state.lenis.resize();
            }
        });
    };

    new MutationObserver(sync).observe(document.body, {
        attributes: true,
        attributeFilter: ['style', 'class'],
    });

    // The global page loader locks scrolling via a class on <html>, which does
    // not mutate <body>. Listen for its events so Lenis reliably stops while
    // the loader is visible and restarts as soon as it unlocks.
    window.addEventListener('edvora:loader-locked', sync);
    window.addEventListener('edvora:loader-unlocked', sync);

    sync();
}

/**
 * Inertia swaps page content without a full reload, so ScrollTrigger needs
 * fresh measurements after each visit.
 */
function bindInertia() {
    document.addEventListener('inertia:finish', () => {
        requestAnimationFrame(refresh);
    });
}

function bindAnchors() {
    document.addEventListener(
        'click',
        (event) => {
            if (
                event.defaultPrevented ||
                event.button !== 0 ||
                event.metaKey ||
                event.ctrlKey ||
                event.shiftKey ||
                event.altKey
            ) {
                return;
            }

            const link = event.target.closest('a[href^="#"]');
            if (!link || link.hasAttribute('data-no-smooth')) return;

            const href = link.getAttribute('href');
            if (!href || href === '#') return;

            let target;
            try {
                target = document.querySelector(href);
            } catch {
                return;
            }
            if (!target) return;

            event.preventDefault();
            window.edvoraSmoothScroll?.scrollTo(target);
            history.pushState(null, '', href);
        },
        { passive: false }
    );
}

function bindRefreshHooks() {
    window.addEventListener('resize', refresh, { passive: true });
    window.addEventListener('load', refresh, { once: true });

    if (document.fonts?.ready) {
        document.fonts.ready.then(refresh);
    }
}

/* -------------------------------------------------------------------------- */
/* Boot                                                                       */
/* -------------------------------------------------------------------------- */

function init() {
    if (state.initialized) return;
    state.initialized = true;

    ScrollTrigger.config({ ignoreMobileResize: true });
    initMotion();

    if (prefersReducedMotion() || isScrollDisabled()) {
        state.engine = 'native';
        exposeApi();
        return;
    }

    if (isSmootherRequested()) {
        createSmoother();
    } else {
        // Full-screen app shells (e.g. the AI chat) lock the body and scroll
        // an inner container; leave them native.
        const bodyStyle = document.body ? window.getComputedStyle(document.body) : null;
        const bodyLocked =
            bodyStyle?.overflow === 'hidden' &&
            document.body.scrollHeight <= window.innerHeight + 1;

        if (bodyLocked) {
            state.engine = 'native';
            exposeApi();
            return;
        }

        createLenis();
    }

    exposeApi();
    bindOverlayObserver();
    bindInertia();
    bindAnchors();
    bindRefreshHooks();

    requestAnimationFrame(refresh);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
} else {
    init();
}
