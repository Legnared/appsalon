import { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import Alertas from '@/Components/Alertas';
import AdminSitioController from '@/actions/App/Http/Controllers/AdminSitioController';

const ETIQUETAS_SECCION = {
    hero: { nombre: 'Hero / Banner Slider', desc: 'Portada a pantalla completa con slides promocionales y botones de reserva.' },
    catalogo_servicios: { nombre: 'Catálogo de Servicios', desc: 'Muestra tus servicios activos con tarjetas flip 3D.' },
    catalogo_productos: { nombre: 'Productos de Barbería', desc: 'Muestra tus productos activos de cuidado masculino.' },
    horarios_ubicacion: { nombre: 'Horarios y Ubicación', desc: 'Lee automáticamente tus horarios laborales y datos de contacto.' },
    nosotros: { nombre: 'Sobre Nosotros', desc: 'Historia y propuesta de valor de tu barbería.' },
    cta_reservar: { nombre: 'Llamado a la Acción (CTA)', desc: 'Banda final con parallax para invitar a agendar cita.' },
};

export default function AdminSitioIndex({
    sitioConfig = {},
    paginaInicio = {},
    imagenesExistentes = [],
    previewUrl = '/?preview=1',
    publicUrl = '/',
    cmsPublicado = false,
}) {
    const [tab, setTab] = useState('inicio');

    const configForm = useForm({
        habilitado: Boolean(sitioConfig?.habilitado),
        etiqueta_superior: sitioConfig?.etiqueta_superior ?? 'EST. BARBER SHOP',
        direccion: sitioConfig?.direccion ?? '',
        ciudad: sitioConfig?.ciudad ?? '',
        telefono_publico: sitioConfig?.telefono_publico ?? '',
        google_maps_url: sitioConfig?.google_maps_url ?? '',
        instagram_url: sitioConfig?.instagram_url ?? '',
        facebook_url: sitioConfig?.facebook_url ?? '',
        tiktok_url: sitioConfig?.tiktok_url ?? '',
        footer_texto: sitioConfig?.footer_texto ?? '',
        mostrar_boton_reservar_nav: sitioConfig?.mostrar_boton_reservar_nav !== false,
        seo_titulo_default: sitioConfig?.seo_titulo_default ?? '',
        seo_descripcion_default: sitioConfig?.seo_descripcion_default ?? '',
    });

    const inicioForm = useForm({
        titulo: paginaInicio?.titulo ?? 'Inicio',
        estado: paginaInicio?.estado ?? 'publicado',
        seo_titulo: paginaInicio?.seo?.titulo ?? '',
        seo_descripcion: paginaInicio?.seo?.descripcion ?? '',
        secciones: Array.isArray(paginaInicio?.secciones) ? paginaInicio.secciones : [],
    });

    const submitConfig = (e) => {
        e.preventDefault();
        configForm.post(AdminSitioController.actualizarConfiguracion.url(), {
            preserveScroll: true,
        });
    };

    const submitInicio = (e) => {
        e.preventDefault();
        inicioForm.post(AdminSitioController.guardarInicio.url(), {
            preserveScroll: true,
        });
    };

    const moverSeccion = (idx, direccion) => {
        const destino = idx + direccion;
        const lista = [...inicioForm.data.secciones];
        if (destino < 0 || destino >= lista.length) return;
        [lista[idx], lista[destino]] = [lista[destino], lista[idx]];
        inicioForm.setData(
            'secciones',
            lista.map((sec, i) => ({ ...sec, orden: i + 1 }))
        );
    };

    const toggleSeccionVisible = (idx) => {
        const lista = [...inicioForm.data.secciones];
        lista[idx] = { ...lista[idx], visible: !lista[idx].visible };
        inicioForm.setData('secciones', lista);
    };

    const updateSeccionDato = (idx, campo, valor) => {
        const lista = [...inicioForm.data.secciones];
        lista[idx] = {
            ...lista[idx],
            datos: {
                ...(lista[idx].datos || {}),
                [campo]: valor,
            },
        };
        inicioForm.setData('secciones', lista);
    };

    const updateSlide = (secIdx, slideIdx, campo, valor) => {
        const sec = inicioForm.data.secciones[secIdx];
        const slides = Array.isArray(sec?.datos?.slides) ? [...sec.datos.slides] : [];
        slides[slideIdx] = { ...(slides[slideIdx] || {}), [campo]: valor };
        updateSeccionDato(secIdx, 'slides', slides);
    };

    const agregarSlide = (secIdx) => {
        const sec = inicioForm.data.secciones[secIdx];
        const slides = Array.isArray(sec?.datos?.slides) ? [...sec.datos.slides] : [];
        if (slides.length >= 6) return;
        const imgDefault = imagenesExistentes[slides.length % Math.max(1, imagenesExistentes.length)]?.url || '/img/1.webp';
        slides.push({
            id: `slide-${Date.now()}`,
            etiqueta_promo: 'PROMOCIÓN ESPECIAL',
            titulo: 'Nuevo Banner Promocional',
            subtitulo: 'Describe aquí tu promoción o servicio estrella.',
            imagen_url: imgDefault,
            boton_primario_texto: 'Reservar mi Cita',
            boton_primario_url: '/cita',
            mostrar_whatsapp: true,
        });
        updateSeccionDato(secIdx, 'slides', slides);
    };

    const moverSlide = (secIdx, slideIdx, direccion) => {
        const sec = inicioForm.data.secciones[secIdx];
        const slides = Array.isArray(sec?.datos?.slides) ? [...sec.datos.slides] : [];
        const destino = slideIdx + direccion;
        if (destino < 0 || destino >= slides.length) return;
        [slides[slideIdx], slides[destino]] = [slides[destino], slides[slideIdx]];
        updateSeccionDato(secIdx, 'slides', slides);
    };

    const eliminarSlide = (secIdx, slideIdx) => {
        const sec = inicioForm.data.secciones[secIdx];
        const slides = Array.isArray(sec?.datos?.slides) ? [...sec.datos.slides] : [];
        if (slides.length <= 1) return;
        slides.splice(slideIdx, 1);
        updateSeccionDato(secIdx, 'slides', slides);
    };

    return (
        <>
            <Head title="Mi Sitio Web" />

            <div className="sitio-admin-header">
                <div>
                    <div className="sitio-admin-title-row">
                        <h1 className="nombre-pagina" style={{ margin: 0 }}>Mi Sitio Web</h1>
                        <span className={`sitio-status-pill ${cmsPublicado ? 'publicado' : 'borrador'}`}>
                            {cmsPublicado ? 'Publicado en /' : 'Modo Borrador'}
                        </span>
                    </div>
                    <p className="descripcion-pagina">
                        Edita el contenido de tu página de Inicio, promociones del Hero y datos públicos de tu barbería.
                    </p>
                </div>

                <div className="sitio-admin-header-actions">
                    <a
                        href={previewUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="boton boton-secundario"
                    >
                        Vista Previa ↗
                    </a>
                    {cmsPublicado && (
                        <a
                            href={publicUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="boton"
                        >
                            Abrir Sitio ↗
                        </a>
                    )}
                </div>
            </div>

            <Alertas errors={{ ...configForm.errors, ...inicioForm.errors }} />

            <div className="sitio-admin-tabs" role="tablist">
                <button
                    type="button"
                    role="tab"
                    aria-selected={tab === 'inicio'}
                    className={`sitio-admin-tab ${tab === 'inicio' ? 'activo' : ''}`}
                    onClick={() => setTab('inicio')}
                >
                    1. Página de Inicio y Slides
                </button>
                <button
                    type="button"
                    role="tab"
                    aria-selected={tab === 'config'}
                    className={`sitio-admin-tab ${tab === 'config' ? 'activo' : ''}`}
                    onClick={() => setTab('config')}
                >
                    2. Publicación, Contacto y Redes
                </button>
            </div>

            {tab === 'inicio' && (
                <form className="formulario sitio-admin-form" onSubmit={submitInicio}>
                    <div className="sitio-admin-card">
                        <h3>Datos Generales de la Página de Inicio</h3>
                        <div className="sitio-admin-grid-2">
                            <div className="campo">
                                <label htmlFor="inicio_titulo">Título de la Página</label>
                                <input
                                    id="inicio_titulo"
                                    type="text"
                                    value={inicioForm.data.titulo}
                                    onChange={(e) => inicioForm.setData('titulo', e.target.value)}
                                />
                            </div>
                            <div className="campo">
                                <label htmlFor="inicio_estado">Estado de la Página</label>
                                <select
                                    id="inicio_estado"
                                    value={inicioForm.data.estado}
                                    onChange={(e) => inicioForm.setData('estado', e.target.value)}
                                >
                                    <option value="publicado">Publicada</option>
                                    <option value="borrador">Borrador (solo vista previa)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div className="sitio-admin-sections-list">
                        {inicioForm.data.secciones.map((sec, secIdx) => {
                            const meta = ETIQUETAS_SECCION[sec.tipo] || { nombre: sec.tipo, desc: '' };
                            const datos = sec.datos || {};

                            return (
                                <article
                                    key={sec.id || `${sec.tipo}-${secIdx}`}
                                    className={`sitio-admin-card ${sec.visible ? '' : 'oculta'}`}
                                >
                                    <div className="sitio-sec-head">
                                        <div>
                                            <h3>
                                                {secIdx + 1}. {meta.nombre}
                                            </h3>
                                            {meta.desc && <p className="sitio-admin-hint">{meta.desc}</p>}
                                        </div>

                                        <div className="sitio-sec-controls">
                                            <label className="sitio-switch-label">
                                                <input
                                                    type="checkbox"
                                                    checked={Boolean(sec.visible)}
                                                    onChange={() => toggleSeccionVisible(secIdx)}
                                                />
                                                <span>{sec.visible ? 'Visible' : 'Oculta'}</span>
                                            </label>
                                            <button
                                                type="button"
                                                className="sitio-icon-btn"
                                                disabled={secIdx === 0}
                                                onClick={() => moverSeccion(secIdx, -1)}
                                                title="Subir sección"
                                            >
                                                ↑
                                            </button>
                                            <button
                                                type="button"
                                                className="sitio-icon-btn"
                                                disabled={secIdx === inicioForm.data.secciones.length - 1}
                                                onClick={() => moverSeccion(secIdx, 1)}
                                                title="Bajar sección"
                                            >
                                                ↓
                                            </button>
                                        </div>
                                    </div>

                                    {sec.tipo === 'hero' && (
                                        <div className="sitio-slides-editor">
                                            <div className="sitio-slides-bar">
                                                <span className="sitio-admin-hint">
                                                    Slides del Banner Hero (1 slide = portada fija · 2 a 6 slides = carrusel automático). Imágenes tomadas de tu marca y catálogo actual.
                                                </span>
                                                <button
                                                    type="button"
                                                    className="boton boton-secundario sitio-btn-sm"
                                                    disabled={(datos.slides?.length || 0) >= 6}
                                                    onClick={() => agregarSlide(secIdx)}
                                                >
                                                    + Agregar Slide
                                                </button>
                                            </div>

                                            {(datos.slides || []).map((slide, sIdx) => (
                                                <div key={slide.id || sIdx} className="sitio-slide-item">
                                                    <div className="sitio-slide-head">
                                                        <strong>Slide #{sIdx + 1}</strong>
                                                        <div className="sitio-sec-controls">
                                                            <button
                                                                type="button"
                                                                className="sitio-icon-btn"
                                                                disabled={sIdx === 0}
                                                                onClick={() => moverSlide(secIdx, sIdx, -1)}
                                                                title="Mover arriba"
                                                            >
                                                                ↑
                                                            </button>
                                                            <button
                                                                type="button"
                                                                className="sitio-icon-btn"
                                                                disabled={sIdx === (datos.slides?.length || 1) - 1}
                                                                onClick={() => moverSlide(secIdx, sIdx, 1)}
                                                                title="Mover abajo"
                                                            >
                                                                ↓
                                                            </button>
                                                            {(datos.slides?.length || 0) > 1 && (
                                                                <button
                                                                    type="button"
                                                                    className="sitio-icon-btn danger"
                                                                    onClick={() => eliminarSlide(secIdx, sIdx)}
                                                                    title="Quitar slide"
                                                                >
                                                                    ✕
                                                                </button>
                                                            )}
                                                        </div>
                                                    </div>

                                                    <div className="sitio-slide-preview-row">
                                                        <img
                                                            src={slide.imagen_url || '/img/1.webp'}
                                                            alt={slide.titulo || `Slide ${sIdx + 1}`}
                                                            className="sitio-slide-thumb"
                                                        />
                                                        <div className="campo" style={{ flex: 1, margin: 0 }}>
                                                            <label>Imagen de fondo (existente)</label>
                                                            <select
                                                                value={slide.imagen_url || ''}
                                                                onChange={(e) => updateSlide(secIdx, sIdx, 'imagen_url', e.target.value)}
                                                            >
                                                                {imagenesExistentes.map((img) => (
                                                                    <option key={img.url} value={img.url}>
                                                                        [{img.origen}] {img.label}
                                                                    </option>
                                                                ))}
                                                            </select>
                                                        </div>
                                                    </div>

                                                    <div className="sitio-admin-grid-2">
                                                        <div className="campo">
                                                            <label>Etiqueta / Promo</label>
                                                            <input
                                                                type="text"
                                                                value={slide.etiqueta_promo || ''}
                                                                onChange={(e) => updateSlide(secIdx, sIdx, 'etiqueta_promo', e.target.value)}
                                                                placeholder="Ej. PROMO DE LA SEMANA"
                                                            />
                                                        </div>
                                                        <div className="campo">
                                                            <label>Título principal</label>
                                                            <input
                                                                type="text"
                                                                value={slide.titulo || ''}
                                                                onChange={(e) => updateSlide(secIdx, sIdx, 'titulo', e.target.value)}
                                                            />
                                                        </div>
                                                        <div className="campo" style={{ gridColumn: '1 / -1' }}>
                                                            <label>Subtítulo</label>
                                                            <input
                                                                type="text"
                                                                value={slide.subtitulo || ''}
                                                                onChange={(e) => updateSlide(secIdx, sIdx, 'subtitulo', e.target.value)}
                                                            />
                                                        </div>
                                                        <div className="campo">
                                                            <label>Texto del botón</label>
                                                            <input
                                                                type="text"
                                                                value={slide.boton_primario_texto || ''}
                                                                onChange={(e) => updateSlide(secIdx, sIdx, 'boton_primario_texto', e.target.value)}
                                                            />
                                                        </div>
                                                        <div className="campo">
                                                            <label>Destino del botón</label>
                                                            <input
                                                                type="text"
                                                                value={slide.boton_primario_url || '/cita'}
                                                                onChange={(e) => updateSlide(secIdx, sIdx, 'boton_primario_url', e.target.value)}
                                                                placeholder="/cita"
                                                            />
                                                        </div>
                                                    </div>

                                                    <label className="sitio-switch-label">
                                                        <input
                                                            type="checkbox"
                                                            checked={slide.mostrar_whatsapp !== false}
                                                            onChange={(e) => updateSlide(secIdx, sIdx, 'mostrar_whatsapp', e.target.checked)}
                                                        />
                                                        <span>Mostrar botón de WhatsApp en este slide</span>
                                                    </label>
                                                </div>
                                            ))}
                                        </div>
                                    )}

                                    {(sec.tipo === 'catalogo_servicios' || sec.tipo === 'catalogo_productos') && (
                                        <div className="sitio-admin-grid-2">
                                            <div className="campo">
                                                <label>Título de la sección</label>
                                                <input
                                                    type="text"
                                                    value={datos.titulo || ''}
                                                    onChange={(e) => updateSeccionDato(secIdx, 'titulo', e.target.value)}
                                                />
                                            </div>
                                            <div className="campo">
                                                <label>Cantidad máxima a mostrar</label>
                                                <input
                                                    type="number"
                                                    min={1}
                                                    max={12}
                                                    value={datos.limite ?? 6}
                                                    onChange={(e) => updateSeccionDato(secIdx, 'limite', Number(e.target.value))}
                                                />
                                            </div>
                                            <div className="campo" style={{ gridColumn: '1 / -1' }}>
                                                <label>Subtítulo</label>
                                                <input
                                                    type="text"
                                                    value={datos.subtitulo || ''}
                                                    onChange={(e) => updateSeccionDato(secIdx, 'subtitulo', e.target.value)}
                                                />
                                            </div>
                                        </div>
                                    )}

                                    {sec.tipo === 'horarios_ubicacion' && (
                                        <div className="sitio-admin-grid-2">
                                            <div className="campo">
                                                <label>Título</label>
                                                <input
                                                    type="text"
                                                    value={datos.titulo || ''}
                                                    onChange={(e) => updateSeccionDato(secIdx, 'titulo', e.target.value)}
                                                />
                                            </div>
                                            <div className="campo">
                                                <label>Subtítulo</label>
                                                <input
                                                    type="text"
                                                    value={datos.subtitulo || ''}
                                                    onChange={(e) => updateSeccionDato(secIdx, 'subtitulo', e.target.value)}
                                                />
                                            </div>
                                            <label className="sitio-switch-label">
                                                <input
                                                    type="checkbox"
                                                    checked={datos.mostrar_mapa !== false}
                                                    onChange={(e) => updateSeccionDato(secIdx, 'mostrar_mapa', e.target.checked)}
                                                />
                                                <span>Mostrar enlace a Google Maps</span>
                                            </label>
                                            <label className="sitio-switch-label">
                                                <input
                                                    type="checkbox"
                                                    checked={datos.mostrar_whatsapp !== false}
                                                    onChange={(e) => updateSeccionDato(secIdx, 'mostrar_whatsapp', e.target.checked)}
                                                />
                                                <span>Mostrar botón de WhatsApp</span>
                                            </label>
                                        </div>
                                    )}

                                    {sec.tipo === 'nosotros' && (
                                        <div className="sitio-admin-grid-2">
                                            <div className="campo">
                                                <label>Título</label>
                                                <input
                                                    type="text"
                                                    value={datos.titulo || ''}
                                                    onChange={(e) => updateSeccionDato(secIdx, 'titulo', e.target.value)}
                                                />
                                            </div>
                                            <div className="campo">
                                                <label>Frase destacada</label>
                                                <input
                                                    type="text"
                                                    value={datos.destacado || ''}
                                                    onChange={(e) => updateSeccionDato(secIdx, 'destacado', e.target.value)}
                                                />
                                            </div>
                                            <div className="campo" style={{ gridColumn: '1 / -1' }}>
                                                <label>Historia / Descripción</label>
                                                <textarea
                                                    rows={4}
                                                    value={datos.texto || ''}
                                                    onChange={(e) => updateSeccionDato(secIdx, 'texto', e.target.value)}
                                                />
                                            </div>
                                        </div>
                                    )}

                                    {sec.tipo === 'cta_reservar' && (
                                        <div className="sitio-admin-grid-2">
                                            <div className="campo">
                                                <label>Título del CTA</label>
                                                <input
                                                    type="text"
                                                    value={datos.titulo || ''}
                                                    onChange={(e) => updateSeccionDato(secIdx, 'titulo', e.target.value)}
                                                />
                                            </div>
                                            <div className="campo">
                                                <label>Texto del botón</label>
                                                <input
                                                    type="text"
                                                    value={datos.boton_texto || ''}
                                                    onChange={(e) => updateSeccionDato(secIdx, 'boton_texto', e.target.value)}
                                                />
                                            </div>
                                            <div className="campo" style={{ gridColumn: '1 / -1' }}>
                                                <label>Subtítulo</label>
                                                <input
                                                    type="text"
                                                    value={datos.subtitulo || ''}
                                                    onChange={(e) => updateSeccionDato(secIdx, 'subtitulo', e.target.value)}
                                                />
                                            </div>
                                        </div>
                                    )}
                                </article>
                            );
                        })}
                    </div>

                    <div className="sitio-admin-submit-row">
                        <button type="submit" className="boton" disabled={inicioForm.processing}>
                            {inicioForm.processing ? 'Guardando Inicio...' : 'Guardar Página de Inicio'}
                        </button>
                    </div>
                </form>
            )}

            {tab === 'config' && (
                <form className="formulario sitio-admin-form" onSubmit={submitConfig}>
                    <div className="sitio-admin-card sitio-publish-card">
                        <div className="sitio-publish-row">
                            <div>
                                <h3>Publicar Sitio Web en la Página Principal (/)</h3>
                                <p className="sitio-admin-hint">
                                    Al activarlo, cualquier visitante que entre a tu enlace principal verá tu sitio web público y el acceso de clientes/admin quedará en <code>/login</code>. Al desactivarlo, <code>/</code> regresa al inicio de sesión tradicional.
                                </p>
                            </div>
                            <label className="sitio-switch-label sitio-switch-lg">
                                <input
                                    type="checkbox"
                                    checked={configForm.data.habilitado}
                                    onChange={(e) => configForm.setData('habilitado', e.target.checked)}
                                />
                                <span>{configForm.data.habilitado ? 'Publicado' : 'Privado / Borrador'}</span>
                            </label>
                        </div>
                    </div>

                    <div className="sitio-admin-card">
                        <h3>Identidad, Contacto y Redes Sociales</h3>
                        <div className="sitio-admin-grid-2">
                            <div className="campo">
                                <label htmlFor="cfg_etiqueta">Etiqueta superior de marca</label>
                                <input
                                    id="cfg_etiqueta"
                                    type="text"
                                    value={configForm.data.etiqueta_superior}
                                    onChange={(e) => configForm.setData('etiqueta_superior', e.target.value)}
                                    placeholder="EST. BARBER SHOP"
                                />
                            </div>
                            <div className="campo">
                                <label htmlFor="cfg_telefono">Teléfono público</label>
                                <input
                                    id="cfg_telefono"
                                    type="text"
                                    value={configForm.data.telefono_publico}
                                    onChange={(e) => configForm.setData('telefono_publico', e.target.value)}
                                    placeholder="+52 443 000 0000"
                                />
                            </div>
                            <div className="campo">
                                <label htmlFor="cfg_direccion">Dirección</label>
                                <input
                                    id="cfg_direccion"
                                    type="text"
                                    value={configForm.data.direccion}
                                    onChange={(e) => configForm.setData('direccion', e.target.value)}
                                    placeholder="Av. Principal #123, Col. Centro"
                                />
                            </div>
                            <div className="campo">
                                <label htmlFor="cfg_ciudad">Ciudad / Estado</label>
                                <input
                                    id="cfg_ciudad"
                                    type="text"
                                    value={configForm.data.ciudad}
                                    onChange={(e) => configForm.setData('ciudad', e.target.value)}
                                    placeholder="Morelia, Mich."
                                />
                            </div>
                            <div className="campo">
                                <label htmlFor="cfg_maps">Enlace de Google Maps (https://...)</label>
                                <input
                                    id="cfg_maps"
                                    type="url"
                                    value={configForm.data.google_maps_url}
                                    onChange={(e) => configForm.setData('google_maps_url', e.target.value)}
                                    placeholder="https://maps.google.com/..."
                                />
                            </div>
                            <div className="campo">
                                <label htmlFor="cfg_ig">Instagram (https://...)</label>
                                <input
                                    id="cfg_ig"
                                    type="url"
                                    value={configForm.data.instagram_url}
                                    onChange={(e) => configForm.setData('instagram_url', e.target.value)}
                                    placeholder="https://instagram.com/tubarberia"
                                />
                            </div>
                            <div className="campo">
                                <label htmlFor="cfg_fb">Facebook (https://...)</label>
                                <input
                                    id="cfg_fb"
                                    type="url"
                                    value={configForm.data.facebook_url}
                                    onChange={(e) => configForm.setData('facebook_url', e.target.value)}
                                    placeholder="https://facebook.com/tubarberia"
                                />
                            </div>
                            <div className="campo">
                                <label htmlFor="cfg_tt">TikTok (https://...)</label>
                                <input
                                    id="cfg_tt"
                                    type="url"
                                    value={configForm.data.tiktok_url}
                                    onChange={(e) => configForm.setData('tiktok_url', e.target.value)}
                                    placeholder="https://tiktok.com/@tubarberia"
                                />
                            </div>
                            <div className="campo" style={{ gridColumn: '1 / -1' }}>
                                <label htmlFor="cfg_footer">Texto descriptivo del pie de página</label>
                                <textarea
                                    id="cfg_footer"
                                    rows={2}
                                    value={configForm.data.footer_texto}
                                    onChange={(e) => configForm.setData('footer_texto', e.target.value)}
                                />
                            </div>
                        </div>

                        <label className="sitio-switch-label" style={{ marginTop: '1rem' }}>
                            <input
                                type="checkbox"
                                checked={configForm.data.mostrar_boton_reservar_nav}
                                onChange={(e) => configForm.setData('mostrar_boton_reservar_nav', e.target.checked)}
                            />
                            <span>Mostrar botón &quot;Reservar Cita&quot; en la barra superior del sitio</span>
                        </label>
                    </div>

                    <div className="sitio-admin-submit-row">
                        <button type="submit" className="boton" disabled={configForm.processing}>
                            {configForm.processing ? 'Guardando...' : 'Guardar Configuración y Publicación'}
                        </button>
                    </div>
                </form>
            )}
        </>
    );
}
