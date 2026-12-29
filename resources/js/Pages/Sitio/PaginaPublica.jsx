import { Head } from '@inertiajs/react';
import PublicSiteLayout from '@/Layouts/PublicSiteLayout';
import SeccionRenderer from '@/Components/Sitio/SeccionRenderer';

export default function PaginaPublica({
    pagina,
    sitio = {},
    menu = { header: [], footer: [] },
    dinamico = {},
    esPreview = false,
}) {
    const secciones = Array.isArray(pagina?.secciones) ? pagina.secciones : [];

    return (
        <>
            <Head title={pagina?.seo?.titulo || pagina?.titulo || 'Inicio'} />

            {secciones.map((seccion, idx) => (
                <SeccionRenderer
                    key={seccion.id || `${seccion.tipo}-${idx}`}
                    seccion={seccion}
                    sitio={sitio}
                    dinamico={dinamico}
                />
            ))}
        </>
    );
}

PaginaPublica.layout = (page) => <PublicSiteLayout>{page}</PublicSiteLayout>;
