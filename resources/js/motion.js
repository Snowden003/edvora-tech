/**
 * Edvora motion layer
 * --------------------------------------------------------------------------
 * Opt-in scroll motion that runs on the shared Lenis + GSAP ticker loop.
 * Every effect degrades to static content when JS fails or the visitor
 * prefers reduced motion, because starting states are only set by GSAP.
 *
 * Usage (attributes can be combined freely):
 *   [data-motion-hero] > [data-motion-hero-item]  hero entrance timeline
 *   [data-reveal]                                fade + 32px rise
 *   [data-reveal-group] > [data-reveal]          one trigger, staggered children
 *   [data-text-reveal]                           masked heading reveal
 *   [data-image-reveal]                          curtain + scale-correction
 *   [data-parallax="36"]                         restrained px parallax (desktop)
 *   [data-scroll-progress]                       scroll progress bar
 */

import { gsap } from 'gsap';
import ScrollTrigger from 'gsap/ScrollTrigger';
import '../css/motion.css';

gsap.registerPlugin(ScrollTrigger);

const EASE = 'power3.out';
const mobile = window.matchMedia('(max-width: 767px)');
let started = false;
let heroTimelines = [];
let heroScheduled = false;

const revealFrom = () => ({
    y: mobile.matches ? 18 : 32,
    opacity: 0,
    duration: mobile.matches ? 0.65 : 0.85,
    ease: EASE,
    clearProps: 'transform,opacity,transition',
});

function lockTransition(target) {
    gsap.set(target, { transition: 'none' });
}

/* Build paused timelines during init so the hero is immediately in its
   starting state (no flash), then play once the page has loaded. This also
   keeps the entrance hidden behind the company preloader only until load. */
function prepareHero() {
    gsap.utils.toArray('[data-motion-hero]').forEach((root) => {
        const items = root.querySelectorAll('[data-motion-hero-item]');
        if (!items.length) return;

        const timeline = gsap.timeline({ paused: true, delay: 0.05 });
        timeline.from(items, {
            y: mobile.matches ? 16 : 34,
            opacity: 0,
            duration: mobile.matches ? 0.7 : 1,
            ease: EASE,
            stagger: mobile.matches ? 0.06 : 0.09,
            immediateRender: true,
            clearProps: 'transform,opacity,transition',
            onStart: () => lockTransition(items),
        });
        heroTimelines.push(timeline);
    });
}

function playHero() {
    heroTimelines.forEach((timeline) => timeline.play());
}

function scheduleHero() {
    // The hero entrance should not wait for window.load (images, fonts and
    // third-party scripts). Once the DOM is ready the motion layer is already
    // initialised, so play on the next frame.
    const play = () => requestAnimationFrame(() => playHero());
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', play, { once: true });
    } else {
        play();
    }
    setTimeout(playHero, 1200); // safety: never leave a hero paused
}

function scrollReveals() {
    const grouped = new Set();

    gsap.utils.toArray('[data-reveal-group]').forEach((group) => {
        const items = group.querySelectorAll('[data-reveal]');
        if (!items.length) return;

        items.forEach((item) => grouped.add(item));
        gsap.from(items, {
            ...revealFrom(),
            stagger: mobile.matches ? 0.06 : 0.09,
            onStart: () => lockTransition(items),
            scrollTrigger: { trigger: group, start: 'top 85%', once: true },
        });
    });

    gsap.utils.toArray('[data-reveal]').forEach((item) => {
        if (grouped.has(item)) return;

        gsap.from(item, {
            ...revealFrom(),
            onStart: () => lockTransition(item),
            scrollTrigger: { trigger: item, start: 'top 88%', once: true },
        });
    });
}

function textReveals() {
    gsap.utils.toArray('[data-text-reveal]').forEach((item) => {
        gsap.from(item, {
            y: mobile.matches ? 14 : 26,
            opacity: 0,
            clipPath: 'inset(0% 0% 100% 0%)',
            duration: mobile.matches ? 0.75 : 1.05,
            ease: 'expo.out',
            clearProps: 'clipPath,transform,opacity,transition',
            onStart: () => lockTransition(item),
            scrollTrigger: { trigger: item, start: 'top 88%', once: true },
        });
    });
}

function imageReveals() {
    gsap.utils.toArray('[data-image-reveal]').forEach((frame) => {
        const image = frame.querySelector('img, video');
        if (!image) return;

        gsap.from(frame, {
            clipPath: 'inset(0% 0% 100% 0%)',
            duration: mobile.matches ? 0.85 : 1.1,
            ease: 'expo.out',
            clearProps: 'clipPath,transition',
            onStart: () => lockTransition(frame),
            scrollTrigger: { trigger: frame, start: 'top 85%', once: true },
        });

        gsap.from(image, {
            scale: mobile.matches ? 1.06 : 1.12,
            duration: mobile.matches ? 0.9 : 1.25,
            ease: 'expo.out',
            clearProps: 'transform,transition',
            onStart: () => lockTransition(image),
            scrollTrigger: { trigger: frame, start: 'top 85%', once: true },
        });
    });
}

function parallax() {
    if (mobile.matches) return;

    gsap.utils.toArray('[data-parallax]').forEach((item) => {
        const amount = Math.min(80, Math.abs(parseFloat(item.dataset.parallax)) || 30);

        lockTransition(item);
        gsap.fromTo(
            item,
            { y: -amount / 2 },
            {
                y: amount / 2,
                ease: 'none',
                scrollTrigger: {
                    trigger: item,
                    start: 'top bottom',
                    end: 'bottom top',
                    scrub: 0.5,
                },
            }
        );
    });
}

function scrollProgress() {
    gsap.utils.toArray('[data-scroll-progress]').forEach((bar) => {
        gsap.fromTo(
            bar,
            { scaleX: 0 },
            {
                scaleX: 1,
                ease: 'none',
                scrollTrigger: {
                    trigger: document.documentElement,
                    start: 'top top',
                    end: 'bottom bottom',
                    scrub: 0.3,
                },
            }
        );
    });
}

function build() {
    gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
        scrollReveals();
        textReveals();
        imageReveals();
        parallax();
        scrollProgress();
        prepareHero();
        scheduleHero();

        return () => {
            heroTimelines = [];
        };
    });
}

export function initMotion() {
    if (started) return;
    started = true;
    build();
    document.documentElement.classList.remove('motion-js');
}
