import { useEffect, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import AccessibilityToggle from '@/Components/AccessibilityToggle';
import AppLoader from '@/Components/AppLoader';
import AdminController from '@/actions/App/Http/Controllers/AdminController';
import AuthController from '@/actions/App/Http/Controllers/AuthController';
import CitaController from '@/actions/App/Http/Controllers/CitaController';

function getRelativeLuminance(hex) {
    const clean = (hex || '#d4a259').replace('#', '');
    if (clean.length !== 6) return 0.45;
    const channels = [0, 2, 4].map((offset) => {
        const srgb = parseInt(clean.slice(offset, offset + 2), 16) / 255;
        return srgb <= 0.03928 ? srgb / 12.92 : ((srgb + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
}

function getContrastText(hex) {
    const lum = getRelativeLuminance(hex);
    const contrastDark = (lum + 0.05) / (0.007 + 0.05);
    const contrastLight = (1.0 + 0.05) / (lum + 0.05);
    return contrastDark >= contrastLight ? '#141210' : '#ffffff';
}

function esUrlSegura(url) {
    return typeof url === 'string' && /^https?:\/\//i.test(url.trim());
}

export default function PublicSiteLayout({ children }) {
    const { auth, tenant, menu = { header: [], footer: [] }, sitio = {}, esPreview = false } = usePage().props;
    const [menuAbierto, setMenuAbierto] = useState(false);
    const [scrolled, setScrolled] = useState(false);

    useEffect(() => {
        const onScroll = () => {
            setScrolled(window.scrollY > 36);
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        return () => window.removeEventListener('scroll', onScroll);
    }, []);

    const user = auth?.user ?? null;
    const esStaff = Boolean(user && (user.admin || user.es_barbero));
    const marca = tenant?.nombre || "Danny's BarberShop";
    const tagline = tenant?.tagline || 'Corte Clásico · Barba · Estilo Artesanal';
    const logoUrl = tenant?.logo_url || '/img/icono.png';
    const accentHex = (tenant?.color_primario || '#d4a259').toLowerCase();
    const temaDiseno = tenant?.tema_diseno || 'rustico_editorial';
    const esTemaCustom = accentHex !== '#d4a259';
    const onAccent = getContrastText(accentHex);

    const mostrarBotonReservar = sitio?.mostrar_boton_reservar_nav !== false;
    const headerItems = Array.isArray(menu?.header) ? menu.header : [];
    const footerItems = Array.isArray(menu?.footer) ? menu.footer : [];

    useEffect(() => {
        const root = document.documentElement;
        root.style.setProperty('--tenant-accent', accentHex);
        root.style.setProperty('--tenant-on-accent', onAccent);
        root.dataset.customTheme = esTemaCustom ? 'true' : 'false';
        root.dataset.designTemplate = temaDiseno;

        document
            .querySelectorAll('link[rel="icon"], link[rel="shortcut icon"], link[rel="apple-touch-icon"]')
            .forEach((link) => {
                link.setAttribute('href', logoUrl);
            });
    }, [accentHex, onAccent, esTemaCustom, temaDiseno, logoUrl]);

    const accentStyle = {
        '--accent-gold': accentHex,
        '--tenant-accent': accentHex,
        '--tenant-on-accent': onAccent,
    };

    const renderNavLink = (item) => {
        if (item.externo) {
            return (
                <a
                    key={item.id}
                    href={item.href}
                    className="sitio-nav-link"
                    target={item.abrir_nueva_pestana ? '_blank' : undefined}
                    rel={item.abrir_nueva_pestana ? 'noopener noreferrer' : undefined}
                    onClick={() => setMenuAbierto(false)}
                >
                    {item.etiqueta}
                </a>
            );
        }

        const destino = item.tipo_destino === 'reservar' ? CitaController.index.url() : item.href;

        return (
            <Link
                key={item.id}
                href={destino}
                className="sitio-nav-link"
                onClick={() => setMenuAbierto(false)}
            >
                {item.etiqueta}
            </Link>
        );
    };

    return (
        <div className={`sitio-publico tema-${temaDiseno}`} style={accentStyle}>
            <header className={`sitio-header ${scrolled || menuAbierto ? 'is-scrolled' : 'is-transparent'}`}>
                <div className="sitio-container sitio-header-inner">
                    <Link href="/" className="sitio-brand" onClick={() => setMenuAbierto(false)}>
                        <img src={logoUrl} alt={marca} className="sitio-brand-logo" />
                        <div className="sitio-brand-text">
                            <strong>{marca}</strong>
                            <span>{sitio?.etiqueta_superior || 'EST. BARBER SHOP'}</span>
                        </div>
                    </Link>

                    <nav className="sitio-nav-desktop" aria-label="Navegación principal">
                        {headerItems.map(renderNavLink)}
                    </nav>

                    <div className="sitio-header-actions">
                        {user ? (
                            <Link
                                href={esStaff ? AdminController.index.url() : CitaController.index.url()}
                                className="sitio-btn-ghost"
                            >
                                {esStaff ? 'Ir al panel' : 'Mi cuenta'}
                            </Link>
                        ) : (
                            <Link href={AuthController.showLogin.url()} className="sitio-btn-ghost">
                                Iniciar sesión
                            </Link>
                        )}

                        {mostrarBotonReservar && (
                            <Link href={CitaController.index.url()} className="sitio-btn-primary">
                                Reservar Cita
                            </Link>
                        )}

                        <button
                            type="button"
                            className="sitio-menu-toggle"
                            aria-label={menuAbierto ? 'Cerrar menú' : 'Abrir menú'}
                            aria-expanded={menuAbierto}
                            onClick={() => setMenuAbierto((prev) => !prev)}
                        >
                            {menuAbierto ? '✕' : '☰'}
                        </button>
                    </div>
                </div>

                {menuAbierto && (
                    <div className="sitio-nav-mobile">
                        <div className="sitio-container sitio-nav-mobile-inner">
                            {headerItems.map(renderNavLink)}
                            <div className="sitio-nav-mobile-actions">
                                {user ? (
                                    <Link
                                        href={esStaff ? AdminController.index.url() : CitaController.index.url()}
                                        className="sitio-btn-ghost"
                                        onClick={() => setMenuAbierto(false)}
                                    >
                                        {esStaff ? 'Ir al panel' : 'Mi cuenta'}
                                    </Link>
                                ) : (
                                    <Link
                                        href={AuthController.showLogin.url()}
                                        className="sitio-btn-ghost"
                                        onClick={() => setMenuAbierto(false)}
                                    >
                                        Iniciar sesión
                                    </Link>
                                )}
                                {mostrarBotonReservar && (
                                    <Link
                                        href={CitaController.index.url()}
                                        className="sitio-btn-primary"
                                        onClick={() => setMenuAbierto(false)}
                                    >
                                        Reservar Cita
                                    </Link>
                                )}
                            </div>
                        </div>
                    </div>
                )}
            </header>

            <main className="sitio-main">{children}</main>

            <footer className="sitio-footer">
                <div className="sitio-container sitio-footer-grid">
                    <div className="sitio-footer-brand">
                        <div className="sitio-brand">
                            <img src={logoUrl} alt={marca} className="sitio-brand-logo" />
                            <div className="sitio-brand-text">
                                <strong>{marca}</strong>
                                <span>{tagline}</span>
                            </div>
                        </div>
                        {sitio?.footer_texto && (
                            <p className="sitio-footer-desc">{sitio.footer_texto}</p>
                        )}
                    </div>

                    {footerItems.length > 0 && (
                        <div className="sitio-footer-col">
                            <h4>Enlaces</h4>
                            <div className="sitio-footer-links">{footerItems.map(renderNavLink)}</div>
                        </div>
                    )}

                    <div className="sitio-footer-col">
                        <h4>Acceso y Redes</h4>
                        <div className="sitio-footer-links">
                            <Link href={CitaController.index.url()} className="sitio-nav-link">
                                Reservar Cita
                            </Link>
                            {user ? (
                                <Link
                                    href={esStaff ? AdminController.index.url() : CitaController.index.url()}
                                    className="sitio-nav-link"
                                >
                                    {esStaff ? 'Ir al panel' : 'Mi cuenta'}
                                </Link>
                            ) : (
                                <Link href={AuthController.showLogin.url()} className="sitio-nav-link">
                                    Iniciar sesión
                                </Link>
                            )}
                            {esUrlSegura(sitio?.instagram_url) && (
                                <a href={sitio.instagram_url} target="_blank" rel="noopener noreferrer" className="sitio-nav-link">
                                    Instagram
                                </a>
                            )}
                            {esUrlSegura(sitio?.facebook_url) && (
                                <a href={sitio.facebook_url} target="_blank" rel="noopener noreferrer" className="sitio-nav-link">
                                    Facebook
                                </a>
                            )}
                            {esUrlSegura(sitio?.tiktok_url) && (
                                <a href={sitio.tiktok_url} target="_blank" rel="noopener noreferrer" className="sitio-nav-link">
                                    TikTok
                                </a>
                            )}
                        </div>
                    </div>
                </div>
                <div className="sitio-footer-bottom">
                    <div className="sitio-container">
                        <span>© {new Date().getFullYear()} {marca}. Todos los derechos reservados.</span>
                    </div>
                </div>
            </footer>

            <AccessibilityToggle
                modoMenu={true}
                panelUrl={esStaff ? AdminController.index.url() : null}
                esPreview={esPreview}
            />
            <AppLoader />
        </div>
    );
}
