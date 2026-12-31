import { Head, Link, useForm, usePage } from '@inertiajs/react';
import Alertas from '@/Components/Alertas';
import PasswordInput from '@/Components/PasswordInput';
import AuthController from '@/actions/App/Http/Controllers/AuthController';

export default function Login({ esPortalMaestro = false }) {
    const { flash, tenant } = usePage().props;
    const avisoReserva = flash?.aviso_reserva || null;
    const cmsActivo = Boolean(tenant?.cms_activo) && !esPortalMaestro;

    const { data, setData, post, processing } = useForm({
        email: '',
        password: '',
        modo_saas: Boolean(esPortalMaestro),
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post(AuthController.login.url());
    };

    return (
        <>
            <Head title={esPortalMaestro ? 'Consola Maestra SaaS' : 'Login'} />

            <h1 className="nombre-pagina">
                {esPortalMaestro ? 'Consola Maestra SaaS' : 'Login'}
            </h1>
            <p className="descripcion-pagina">
                {esPortalMaestro
                    ? 'Acceso exclusivo de desarrollador · Angel DevSign'
                    : 'Inicia sesión con tus datos'}
            </p>

            <Alertas />

            {avisoReserva && !esPortalMaestro && (
                <div className="login-reserva-callout" role="status">
                    <p>{avisoReserva}</p>
                    <Link href={AuthController.showCrear.url()} className="boton boton-secundario">
                        Regístrate primero para reservar cita
                    </Link>
                </div>
            )}

            <form className="formulario" onSubmit={handleSubmit} noValidate>
                <div className="campo">
                    <label htmlFor="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        placeholder="Tu Email"
                        name="email"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                    />
                </div>
                <div className="campo">
                    <label htmlFor="password">Password</label>
                    <PasswordInput
                        id="password"
                        name="password"
                        placeholder="Tu Password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        autoComplete="current-password"
                    />
                </div>
                <input
                    type="submit"
                    className="boton"
                    value={processing ? 'Iniciando...' : 'Iniciar Sesión'}
                    disabled={processing}
                />
            </form>

            <div className="acciones">
                {!esPortalMaestro && (
                    <Link href={AuthController.showCrear.url()}>
                        ¿Aún no tienes una cuenta? Crear una
                    </Link>
                )}
                <Link href={AuthController.showOlvide.url()}>
                    ¿Olvidaste tú Contraseña?
                </Link>
                {cmsActivo && (
                    <Link href="/">
                        ← Volver al sitio
                    </Link>
                )}
            </div>
        </>
    );
}
