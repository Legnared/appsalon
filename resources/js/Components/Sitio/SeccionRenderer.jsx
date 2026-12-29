import { useRef } from 'react';
import { Link, usePage } from '@inertiajs/react';
import CitaController from '@/actions/App/Http/Controllers/CitaController';
import FlipServiceCard from '@/Components/Sitio/FlipServiceCard';
import HeroSlider from '@/Components/Sitio/HeroSlider';
import { useParallax, useScrollReveal } from '@/hooks/useScrollReveal';

function esUrlSegura(url) {
    return typeof url === 'string' && /^https?:\/\//i.test(url.trim());
}

function limpiarWhatsapp(numero) {
    return String(numero || '').replace(/\D+/g, '');
}

function RevealSection({ children, className = '' }) {
    const { ref, visible } = useScrollReveal();

    return (
        <section ref={ref} className={`${className} sitio-reveal-section ${visible ? 'is-visible' : ''}`}>
            {typeof children === 'function' ? children(visible) : children}
        </section>
    );
}

function ParallaxCtaBand({ datos, heroUrl }) {
    const sectionRef = useRef(null);
    const bgRef = useRef(null);
    const { ref: revealRef, visible } = useScrollReveal();

    useParallax(sectionRef, bgRef, 0.16, 42);

    return (
        <section ref={sectionRef} className="sitio-cta sitio-cta-parallax">
            <div ref={bgRef} className="sitio-cta-bg" aria-hidden="true">
                <img src={heroUrl} alt="" loading="lazy" decoding="async" />
            </div>
            <div className="sitio-cta-overlay" aria-hidden="true" />
            <div ref={revealRef} className={`sitio-container sitio-cta-inner sitio-reveal ${visible ? 'is-visible' : ''}`}>
                <h2>{datos.titulo || '¿Listo para tu próximo corte?'}</h2>
                {datos.subtitulo && <p>{datos.subtitulo}</p>}
                <Link href={CitaController.index.url()} className="sitio-btn-primary sitio-btn-lg">
                    {datos.boton_texto || 'Agendar Cita Ahora'}
                </Link>
            </div>
        </section>
    );
}

export default function SeccionRenderer({ seccion, sitio = {}, dinamico = {} }) {
    const { tenant } = usePage().props;

    if (!seccion || seccion.visible === false) {
        return null;
    }

    const datos = seccion.datos || {};
    const heroUrl = tenant?.hero_url || '/img/1.webp';
    const marca = tenant?.nombre || 'BarberShop';
    const whatsappDigits = limpiarWhatsapp(tenant?.whatsapp_negocio || sitio?.telefono_publico);

    switch (seccion.tipo) {
        case 'hero':
            return (
                <HeroSlider
                    slides={datos.slides}
                    fallbackHeroUrl={heroUrl}
                    marca={datos.titulo || marca}
                    tagline={datos.subtitulo || tenant?.tagline || ''}
                    etiquetaDefault={datos.etiqueta || sitio?.etiqueta_superior || 'EST. BARBER SHOP'}
                    whatsappDigits={whatsappDigits}
                />
            );

        case 'catalogo_servicios': {
            const lista = Array.isArray(dinamico?.servicios) ? dinamico.servicios : [];
            const limite = Number(datos.limite || 6);
            const items = limite > 0 ? lista.slice(0, limite) : lista;
            if (items.length === 0) return null;

            return (
                <RevealSection className="sitio-section">
                    {(visible) => (
                        <div className="sitio-container">
                            <div className={`sitio-section-head sitio-reveal ${visible ? 'is-visible' : ''}`}>
                                <h2>{datos.titulo || 'Nuestros Servicios'}</h2>
                                {datos.subtitulo && <p>{datos.subtitulo}</p>}
                            </div>
                            <div className="sitio-cards-grid">
                                {items.map((item, idx) => (
                                    <FlipServiceCard
                                        key={item.id}
                                        item={item}
                                        ctaLabel="Reservar"
                                        mostrarCta={datos.mostrar_boton_reservar !== false}
                                        detalleMeta={item.duracion_minutos ? `Duración: ${item.duracion_minutos} min` : null}
                                        staggerIndex={idx}
                                        visible={visible}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </RevealSection>
            );
        }

        case 'catalogo_productos': {
            const lista = Array.isArray(dinamico?.productos) ? dinamico.productos : [];
            const limite = Number(datos.limite || 4);
            const items = limite > 0 ? lista.slice(0, limite) : lista;
            if (items.length === 0) return null;

            return (
                <RevealSection className="sitio-section sitio-section-alt">
                    {(visible) => (
                        <div className="sitio-container">
                            <div className={`sitio-section-head sitio-reveal ${visible ? 'is-visible' : ''}`}>
                                <h2>{datos.titulo || 'Productos de Cuidado Masculino'}</h2>
                                {datos.subtitulo && <p>{datos.subtitulo}</p>}
                            </div>
                            <div className="sitio-cards-grid sitio-cards-grid-productos">
                                {items.map((prod, idx) => (
                                    <FlipServiceCard
                                        key={prod.id}
                                        item={prod}
                                        ctaLabel="Apartar con mi cita"
                                        mostrarCta={true}
                                        detalleMeta={
                                            prod.stock !== null && prod.stock !== undefined
                                                ? `Disponibles: ${prod.stock}`
                                                : 'Disponible en barbería'
                                        }
                                        staggerIndex={idx}
                                        visible={visible}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </RevealSection>
            );
        }

        case 'horarios_ubicacion': {
            const horarios = Array.isArray(dinamico?.horarios) ? dinamico.horarios : [];

            return (
                <RevealSection className="sitio-section">
                    {(visible) => (
                        <div className="sitio-container">
                            <div className={`sitio-section-head sitio-reveal ${visible ? 'is-visible' : ''}`}>
                                <h2>{datos.titulo || 'Horarios y Ubicación'}</h2>
                                {datos.subtitulo && <p>{datos.subtitulo}</p>}
                            </div>
                            <div className="sitio-info-grid">
                                <div className={`sitio-info-box sitio-reveal ${visible ? 'is-visible' : ''}`} style={{ '--stagger-delay': '60ms' }}>
                                    <h3>Horario de Atención</h3>
                                    {horarios.length > 0 ? (
                                        <ul className="sitio-horarios-list">
                                            {horarios.map((h) => (
                                                <li key={h.dia_semana}>
                                                    <span>{h.dia_nombre}</span>
                                                    <strong>
                                                        {h.activo && h.hora_apertura && h.hora_cierre
                                                            ? `${h.hora_apertura} – ${h.hora_cierre}`
                                                            : 'Cerrado'}
                                                    </strong>
                                                </li>
                                            ))}
                                        </ul>
                                    ) : (
                                        <p className="sitio-muted">Consulta disponibilidad directamente al reservar tu cita.</p>
                                    )}
                                </div>

                                <div className={`sitio-info-box sitio-reveal ${visible ? 'is-visible' : ''}`} style={{ '--stagger-delay': '140ms' }}>
                                    <h3>Contacto y Sucursal</h3>
                                    {sitio?.direccion && (
                                        <p className="sitio-info-line">
                                            <strong>Dirección:</strong> {sitio.direccion}
                                            {sitio?.ciudad ? `, ${sitio.ciudad}` : ''}
                                        </p>
                                    )}
                                    {sitio?.telefono_publico && (
                                        <p className="sitio-info-line">
                                            <strong>Teléfono:</strong> {sitio.telefono_publico}
                                        </p>
                                    )}
                                    {!sitio?.direccion && !sitio?.telefono_publico && (
                                        <p className="sitio-muted">
                                            Reserva en línea tu horario preferido o escríbenos para atención directa.
                                        </p>
                                    )}
                                    <div className="sitio-info-actions">
                                        {datos.mostrar_mapa !== false && esUrlSegura(sitio?.google_maps_url) && (
                                            <a
                                                href={sitio.google_maps_url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="sitio-btn-ghost"
                                            >
                                                Ver en Google Maps
                                            </a>
                                        )}
                                        {datos.mostrar_whatsapp !== false && whatsappDigits && (
                                            <a
                                                href={`https://wa.me/${whatsappDigits}`}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="sitio-btn-primary"
                                            >
                                                Escribir por WhatsApp
                                            </a>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}
                </RevealSection>
            );
        }

        case 'nosotros':
            return (
                <RevealSection className="sitio-section sitio-section-alt">
                    {(visible) => (
                        <div className={`sitio-container sitio-nosotros sitio-reveal ${visible ? 'is-visible' : ''}`}>
                            <h2>{datos.titulo || 'Sobre Nosotros'}</h2>
                            {datos.destacado && <p className="sitio-nosotros-lead">{datos.destacado}</p>}
                            {datos.texto && <p className="sitio-nosotros-body">{datos.texto}</p>}
                        </div>
                    )}
                </RevealSection>
            );

        case 'cta_reservar':
            return <ParallaxCtaBand datos={datos} heroUrl={heroUrl} />;

        default:
            return null;
    }
}
