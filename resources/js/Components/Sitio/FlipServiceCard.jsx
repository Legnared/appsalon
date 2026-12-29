/*
 * From Uiverse.io by gharsh11032000 - https://uiverse.io/gharsh11032000/selfish-owl-57
 * MIT License, Copyright (c) gharsh11032000 (Harsh Gupta)
 */
import { useState } from 'react';
import { Link } from '@inertiajs/react';
import CitaController from '@/actions/App/Http/Controllers/CitaController';

function formatPrecio(valor) {
    const num = Number(valor || 0);
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        maximumFractionDigits: 0,
    }).format(num);
}

export default function FlipServiceCard({
    item,
    ctaLabel = 'Reservar',
    mostrarCta = true,
    detalleMeta = null,
    staggerIndex = 0,
    visible = true,
}) {
    const [abierta, setAbierta] = useState(false);

    const toggleCard = () => {
        setAbierta((prev) => !prev);
    };

    const handleKeyDown = (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            if (event.target.closest('a')) return;
            event.preventDefault();
            toggleCard();
        } else if (event.key === 'Escape' && abierta) {
            setAbierta(false);
        }
    };

    return (
        <article
            className={`sitio-card sitio-reveal ${visible ? 'is-visible' : ''} ${abierta ? 'is-flipped' : ''}`}
            style={{ '--stagger-delay': `${Math.min(staggerIndex, 7) * 75}ms` }}
            tabIndex={0}
            role="button"
            aria-expanded={abierta}
            aria-label={`${item.nombre}, ${formatPrecio(item.precio)}. Presiona para ver detalles.`}
            onClick={(event) => {
                if (event.target.closest('a')) return;
                toggleCard();
            }}
            onKeyDown={handleKeyDown}
        >
            <div className="sitio-card__front">
                {item.imagen_url ? (
                    <img
                        src={item.imagen_url}
                        alt={item.nombre}
                        className="sitio-card__media"
                        loading="lazy"
                        decoding="async"
                    />
                ) : (
                    <div className="sitio-card__placeholder" aria-hidden="true">
                        <span>{item.nombre?.slice(0, 1) || 'B'}</span>
                    </div>
                )}
                <div className="sitio-card__front-overlay">
                    <span className="sitio-card__front-price">{formatPrecio(item.precio)}</span>
                    <h3 className="sitio-card__front-title">{item.nombre}</h3>
                    <span className="sitio-card__front-hint">Ver detalles</span>
                </div>
            </div>

            <div className="sitio-card__content">
                <div className="sitio-card__header">
                    <h3 className="sitio-card__title">{item.nombre}</h3>
                    <span className="sitio-card__price">{formatPrecio(item.precio)}</span>
                </div>

                {detalleMeta && <span className="sitio-card__meta">{detalleMeta}</span>}

                <p className="sitio-card__description">
                    {item.descripcion || 'Servicio profesional ejecutado con técnica clásica y precisión.'}
                </p>

                {mostrarCta && (
                    <div className="sitio-card__footer">
                        <Link
                            href={CitaController.index.url()}
                            className="sitio-btn-primary sitio-card__cta"
                            onClick={(event) => event.stopPropagation()}
                        >
                            {ctaLabel}
                        </Link>
                    </div>
                )}
            </div>
        </article>
    );
}
