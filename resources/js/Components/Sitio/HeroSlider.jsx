import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Link } from '@inertiajs/react';
import CitaController from '@/actions/App/Http/Controllers/CitaController';
import { useParallax, usePrefersReducedMotion } from '@/hooks/useScrollReveal';

const AUTOPLAY_MS = 6000;
const SWIPE_THRESHOLD_PX = 42;

function resolveCtaHref(rawUrl) {
    if (!rawUrl || rawUrl === '/cita') {
        return CitaController.index.url();
    }
    if (/^https?:\/\//i.test(rawUrl) || rawUrl.startsWith('/')) {
        return rawUrl;
    }
    return CitaController.index.url();
}

export default function HeroSlider({
    slides = [],
    fallbackHeroUrl = '/img/1.webp',
    marca = 'BarberShop',
    tagline = '',
    etiquetaDefault = 'EST. BARBER SHOP',
    whatsappDigits = '',
}) {
    const listaSlides = useMemo(() => {
        if (Array.isArray(slides) && slides.length > 0) {
            return slides;
        }
        return [
            {
                id: 'hero-unico',
                etiqueta_promo: etiquetaDefault,
                titulo: marca,
                subtitulo: tagline,
                imagen_url: fallbackHeroUrl,
                boton_primario_texto: 'Reservar mi Cita',
                boton_primario_url: '/cita',
                mostrar_whatsapp: true,
            },
        ];
    }, [slides, etiquetaDefault, marca, tagline, fallbackHeroUrl]);

    const esCarrusel = listaSlides.length > 1;
    const reducedMotion = usePrefersReducedMotion();

    const [indiceActivo, setIndiceActivo] = useState(0);
    const [pausadoInteraccion, setPausadoInteraccion] = useState(false);

    const sectionRef = useRef(null);
    const bgLayerRef = useRef(null);
    const pointerStartX = useRef(null);

    useParallax(sectionRef, bgLayerRef, 0.2, 54);

    const irASiguiente = useCallback(() => {
        setIndiceActivo((prev) => (prev + 1) % listaSlides.length);
    }, [listaSlides.length]);

    const irAAnterior = useCallback(() => {
        setIndiceActivo((prev) => (prev - 1 + listaSlides.length) % listaSlides.length);
    }, [listaSlides.length]);

    const autoplayActivo = esCarrusel && !reducedMotion && !pausadoInteraccion;

    useEffect(() => {
        if (!autoplayActivo) return undefined;
        const id = window.setInterval(irASiguiente, AUTOPLAY_MS);
        return () => window.clearInterval(id);
    }, [autoplayActivo, irASiguiente]);

    const handlePointerDown = (event) => {
        if (!esCarrusel) return;
        pointerStartX.current = event.clientX;
    };

    const handlePointerUp = (event) => {
        if (!esCarrusel || pointerStartX.current === null) return;
        const deltaX = event.clientX - pointerStartX.current;
        pointerStartX.current = null;

        if (Math.abs(deltaX) >= SWIPE_THRESHOLD_PX) {
            if (deltaX < 0) {
                irASiguiente();
            } else {
                irAAnterior();
            }
        }
    };

    const handlePointerCancel = () => {
        pointerStartX.current = null;
    };

    const slideActual = listaSlides[indiceActivo] || listaSlides[0];
    const ctaHref = resolveCtaHref(slideActual?.boton_primario_url);
    const ctaExterno = /^https?:\/\//i.test(ctaHref);

    return (
        <section
            ref={sectionRef}
            className="sitio-hero"
            role={esCarrusel ? 'region' : undefined}
            aria-roledescription={esCarrusel ? 'carousel' : undefined}
            aria-label={esCarrusel ? `Promociones y portada de ${marca}` : `Portada de ${marca}`}
            onMouseEnter={() => setPausadoInteraccion(true)}
            onMouseLeave={() => setPausadoInteraccion(false)}
            onFocusCapture={() => setPausadoInteraccion(true)}
            onBlurCapture={(e) => {
                if (!e.currentTarget.contains(e.relatedTarget)) {
                    setPausadoInteraccion(false);
                }
            }}
            onPointerDown={handlePointerDown}
            onPointerUp={handlePointerUp}
            onPointerCancel={handlePointerCancel}
        >
            <div ref={bgLayerRef} className="sitio-hero-bg-layer" aria-hidden="true">
                {listaSlides.map((slide, idx) => {
                    const activo = idx === indiceActivo;
                    const src = slide.imagen_url || fallbackHeroUrl;

                    return (
                        <div
                            key={slide.id || idx}
                            className={`sitio-hero-slide-bg ${activo ? 'activo' : ''}`}
                        >
                            <img
                                src={src}
                                alt=""
                                width="1600"
                                height="900"
                                loading={idx === 0 ? 'eager' : 'lazy'}
                                fetchPriority={idx === 0 ? 'high' : 'low'}
                                decoding={idx === 0 ? 'sync' : 'async'}
                            />
                        </div>
                    );
                })}
            </div>

            <div className="sitio-hero-overlay" aria-hidden="true" />

            <div className="sitio-container sitio-hero-content">
                <div
                    key={slideActual?.id || indiceActivo}
                    className="sitio-hero-slide-copy"
                    role={esCarrusel ? 'group' : undefined}
                    aria-roledescription={esCarrusel ? 'slide' : undefined}
                    aria-label={esCarrusel ? `${indiceActivo + 1} de ${listaSlides.length}` : undefined}
                >
                    {(slideActual?.etiqueta_promo || etiquetaDefault) && (
                        <span className="sitio-promo-badge">
                            {slideActual?.etiqueta_promo || etiquetaDefault}
                        </span>
                    )}

                    <h1>{slideActual?.titulo || marca}</h1>

                    {(slideActual?.subtitulo || tagline) && (
                        <p className="sitio-hero-sub">{slideActual?.subtitulo || tagline}</p>
                    )}

                    <div className="sitio-hero-actions">
                        {ctaExterno ? (
                            <a
                                href={ctaHref}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="sitio-btn-primary sitio-btn-lg"
                            >
                                {slideActual?.boton_primario_texto || 'Reservar mi Cita'}
                            </a>
                        ) : (
                            <Link href={ctaHref} className="sitio-btn-primary sitio-btn-lg">
                                {slideActual?.boton_primario_texto || 'Reservar mi Cita'}
                            </Link>
                        )}

                        {slideActual?.mostrar_whatsapp !== false && whatsappDigits && (
                            <a
                                href={`https://wa.me/${whatsappDigits}`}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="sitio-btn-hero-secondary sitio-btn-lg"
                            >
                                WhatsApp
                            </a>
                        )}
                    </div>
                </div>

                {esCarrusel && (
                    <div className="sitio-hero-controls">
                        <button
                            type="button"
                            className="sitio-hero-ctrl-btn"
                            aria-label="Diapositiva anterior"
                            onClick={irAAnterior}
                        >
                            ‹
                        </button>

                        <div className="sitio-hero-dots" role="tablist" aria-label="Seleccionar diapositiva">
                            {listaSlides.map((slide, idx) => (
                                <button
                                    key={slide.id || idx}
                                    type="button"
                                    role="tab"
                                    aria-selected={idx === indiceActivo}
                                    aria-label={`Ir a diapositiva ${idx + 1}: ${slide.titulo || marca}`}
                                    className={`sitio-hero-dot ${idx === indiceActivo ? 'activo' : ''}`}
                                    onClick={() => setIndiceActivo(idx)}
                                />
                            ))}
                        </div>

                        <button
                            type="button"
                            className="sitio-hero-ctrl-btn"
                            aria-label="Siguiente diapositiva"
                            onClick={irASiguiente}
                        >
                            ›
                        </button>
                    </div>
                )}
            </div>
        </section>
    );
}
