import { useEffect, useRef, useState } from 'react';
import { Link } from '@inertiajs/react';

const STORAGE_KEY_TEXT = 'appsalon_texto_grande';
const STORAGE_KEY_MOTION = 'appsalon_reducir_movimiento';

function AccessibilityIcon() {
    return (
        <svg
            width="22"
            height="22"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <circle cx="12" cy="5" r="2" />
            <path d="M5 9h14" />
            <path d="M12 9v5" />
            <path d="M9 20l3-6 3 6" />
        </svg>
    );
}

export default function AccessibilityToggle({ panelUrl = null, esPreview = false, modoMenu = false }) {
    const [grande, setGrande] = useState(false);
    const [sinAnimacion, setSinAnimacion] = useState(false);
    const [abierto, setAbierto] = useState(false);
    const wrapRef = useRef(null);

    const tieneMenu = Boolean(modoMenu || panelUrl || esPreview);

    useEffect(() => {
        const guardadoTexto = window.localStorage.getItem(STORAGE_KEY_TEXT) === '1';
        const guardadoMotion = window.localStorage.getItem(STORAGE_KEY_MOTION) === '1';
        setGrande(guardadoTexto);
        setSinAnimacion(guardadoMotion);
        document.documentElement.classList.toggle('texto-grande', guardadoTexto);
        document.documentElement.classList.toggle('reducir-animaciones', guardadoMotion);
    }, []);

    useEffect(() => {
        if (!abierto) return undefined;

        const onOutside = (event) => {
            if (wrapRef.current && !wrapRef.current.contains(event.target)) {
                setAbierto(false);
            }
        };
        const onKey = (event) => {
            if (event.key === 'Escape') setAbierto(false);
        };

        document.addEventListener('mousedown', onOutside);
        document.addEventListener('keydown', onKey);
        return () => {
            document.removeEventListener('mousedown', onOutside);
            document.removeEventListener('keydown', onKey);
        };
    }, [abierto]);

    const toggleTexto = () => {
        const siguiente = !grande;
        setGrande(siguiente);
        document.documentElement.classList.toggle('texto-grande', siguiente);
        window.localStorage.setItem(STORAGE_KEY_TEXT, siguiente ? '1' : '0');
    };

    const toggleAnimacion = () => {
        const siguiente = !sinAnimacion;
        setSinAnimacion(siguiente);
        document.documentElement.classList.toggle('reducir-animaciones', siguiente);
        window.localStorage.setItem(STORAGE_KEY_MOTION, siguiente ? '1' : '0');
    };

    if (!tieneMenu) {
        return (
            <button
                type="button"
                className={`a11y-toggle ${grande ? 'activo' : ''}`}
                onClick={toggleTexto}
                title={grande ? 'Restaurar tamaño de texto' : 'Aumentar tamaño de texto'}
                aria-label={grande ? 'Restaurar tamaño de texto' : 'Aumentar tamaño de texto'}
            >
                <AccessibilityIcon />
            </button>
        );
    }

    return (
        <div ref={wrapRef} className="sitio-a11y-wrap">
            {abierto && (
                <div className="sitio-a11y-menu" role="dialog" aria-label="Opciones de accesibilidad">
                    <div className="sitio-a11y-header">
                        <strong>Accesibilidad</strong>
                        {esPreview && <span className="sitio-a11y-badge">Vista previa</span>}
                    </div>

                    <button
                        type="button"
                        role="switch"
                        aria-checked={grande}
                        className={`sitio-a11y-item ${grande ? 'activo' : ''}`}
                        onClick={toggleTexto}
                    >
                        <span>Texto más grande</span>
                        <span className={`sitio-a11y-switch ${grande ? 'on' : ''}`} aria-hidden="true" />
                    </button>

                    <button
                        type="button"
                        role="switch"
                        aria-checked={sinAnimacion}
                        className={`sitio-a11y-item ${sinAnimacion ? 'activo' : ''}`}
                        onClick={toggleAnimacion}
                    >
                        <span>Reducir animaciones</span>
                        <span className={`sitio-a11y-switch ${sinAnimacion ? 'on' : ''}`} aria-hidden="true" />
                    </button>

                    {panelUrl && (
                        <Link
                            href={panelUrl}
                            className="sitio-a11y-item sitio-a11y-link"
                            onClick={() => setAbierto(false)}
                        >
                            <span>Ir al panel</span>
                            <strong>→</strong>
                        </Link>
                    )}
                </div>
            )}

            <button
                type="button"
                className={`a11y-toggle ${abierto || grande || sinAnimacion ? 'activo' : ''}`}
                onClick={() => setAbierto((prev) => !prev)}
                aria-haspopup="dialog"
                aria-expanded={abierto}
                title="Opciones de accesibilidad"
                aria-label="Abrir opciones de accesibilidad"
            >
                <AccessibilityIcon />
            </button>
        </div>
    );
}
