import { useEffect, useRef, useState } from 'react';

/**
 * Detecta la preferencia del sistema `prefers-reduced-motion: reduce`.
 */
export function usePrefersReducedMotion() {
    const [reduced, setReduced] = useState(() => {
        if (typeof window === 'undefined' || !window.matchMedia) return false;
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    });

    useEffect(() => {
        if (typeof window === 'undefined' || !window.matchMedia) return;
        const mq = window.matchMedia('(prefers-reduced-motion: reduce)');
        const onChange = (event) => setReduced(event.matches);
        setReduced(mq.matches);

        if (mq.addEventListener) {
            mq.addEventListener('change', onChange);
            return () => mq.removeEventListener('change', onChange);
        }
        mq.addListener(onChange);
        return () => mq.removeListener(onChange);
    }, []);

    return reduced;
}

/**
 * Hook bidireccional con IntersectionObserver:
 * - Al entrar al viewport: visible = true (sube con translateY + opacity).
 * - Al salir del viewport (bajando o subiendo scroll): visible = false.
 * - Respeta prefers-reduced-motion (siempre visible sin animación).
 */
export function useScrollReveal({ threshold = 0.14, rootMargin = '0px 0px -6% 0px' } = {}) {
    const ref = useRef(null);
    const reducedMotion = usePrefersReducedMotion();
    const [visible, setVisible] = useState(reducedMotion);

    useEffect(() => {
        if (reducedMotion) {
            setVisible(true);
            return;
        }

        const node = ref.current;
        if (!node || typeof IntersectionObserver === 'undefined') {
            setVisible(true);
            return;
        }

        const observer = new IntersectionObserver(
            ([entry]) => {
                setVisible(entry.isIntersecting);
            },
            { threshold, rootMargin }
        );

        observer.observe(node);

        return () => observer.disconnect();
    }, [reducedMotion, threshold, rootMargin]);

    return { ref, visible, reducedMotion };
}

/**
 * Parallax suave basado en transform + requestAnimationFrame + listener passive.
 * Seguro en iOS (sin background-attachment: fixed) y desactivado en prefers-reduced-motion.
 */
export function useParallax(containerRef, mediaRef, speed = 0.18, maxOffset = 48) {
    const reducedMotion = usePrefersReducedMotion();

    useEffect(() => {
        const container = containerRef.current;
        const media = mediaRef.current;
        if (!container || !media) return;

        if (reducedMotion) {
            media.style.transform = 'translate3d(0, 0, 0) scale(1)';
            return;
        }

        let rafId = null;

        const update = () => {
            rafId = null;
            const rect = container.getBoundingClientRect();
            const vh = window.innerHeight || 800;

            if (rect.bottom < -120 || rect.top > vh + 120) {
                return;
            }

            const centerDelta = rect.top + rect.height / 2 - vh / 2;
            const rawOffset = -centerDelta * speed;
            const clamped = Math.max(-maxOffset, Math.min(maxOffset, rawOffset));
            media.style.transform = `translate3d(0, ${clamped.toFixed(1)}px, 0) scale(1.12)`;
        };

        const onScroll = () => {
            if (rafId === null) {
                rafId = window.requestAnimationFrame(update);
            }
        };

        update();
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll, { passive: true });

        return () => {
            window.removeEventListener('scroll', onScroll);
            window.removeEventListener('resize', onScroll);
            if (rafId !== null) {
                window.cancelAnimationFrame(rafId);
            }
        };
    }, [containerRef, mediaRef, speed, maxOffset, reducedMotion]);
}
