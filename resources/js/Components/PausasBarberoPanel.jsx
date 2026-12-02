import { useEffect, useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import axios from 'axios';
import Swal from 'sweetalert2';
import BarberoPausaController from '@/actions/App/Http/Controllers/BarberoPausaController';

export default function PausasBarberoPanel({
    pausasHoy = [],
    colegasActivos = [],
    miComidaHabitual = { comida_inicio: '', comida_duracion_minutos: 60 },
    soloBarbero = false,
}) {
    const { auth } = usePage().props;
    const usuario = auth?.user;
    const esAdmin = !soloBarbero && Boolean(usuario?.admin);

    const [barberoObjetivoId, setBarberoObjetivoId] = useState(
        usuario?.es_barbero ? String(usuario.id) : String(colegasActivos[0]?.id ?? '')
    );
    const [horaInicio, setHoraInicio] = useState('');
    const [horaFin, setHoraFin] = useState('');
    const [motivoCustom, setMotivoCustom] = useState('');
    const [mostrarComidaConfig, setMostrarComidaConfig] = useState(false);
    const [comidaInicio, setComidaInicio] = useState(miComidaHabitual?.comida_inicio || '');
    const [comidaDuracion, setComidaDuracion] = useState(
        Number(miComidaHabitual?.comida_duracion_minutos || 60)
    );
    const [listaPausas, setListaPausas] = useState(pausasHoy);
    const [procesando, setProcesando] = useState(false);

    useEffect(() => {
        setListaPausas(pausasHoy);
    }, [pausasHoy]);

    const recargarAdmin = () => {
        router.reload({
            only: ['pausasHoy', 'citas', 'colegasActivos', 'miComidaHabitual'],
            preserveScroll: true,
            preserveState: true,
        });
    };

    const upsertPausaEnLista = (pausaNueva, citasConflicto = []) => {
        if (!pausaNueva) return;
        const itemCompleto = {
            ...pausaNueva,
            citas_en_conflicto: citasConflicto,
        };
        setListaPausas((prev) => {
            const existe = prev.some((p) => p.id === itemCompleto.id);
            const siguiente = existe
                ? prev.map((p) => (p.id === itemCompleto.id ? itemCompleto : p))
                : [...prev, itemCompleto];
            return siguiente.sort((a, b) => (a.inicia_en || '').localeCompare(b.inicia_en || ''));
        });
    };

    const registrarPausa = async (duracionMinutos, tipo = 'pausa', motivoPorDefecto = '') => {
        if (procesando) return;
        setProcesando(true);
        try {
            const payload = {
                duracion_minutos: duracionMinutos,
                tipo,
                motivo: motivoPorDefecto,
                ...(esAdmin && barberoObjetivoId ? { barbero_id: Number(barberoObjetivoId) } : {}),
            };

            const { data } = await axios.post(BarberoPausaController.crear.url(), payload);
            upsertPausaEnLista(data?.pausa, data?.citas_en_conflicto ?? []);

            const cantConflictos = data?.citas_en_conflicto?.length ?? 0;
            if (cantConflictos > 0) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Pausa registrada (hay citas en ese lapso)',
                    text: `${data.mensaje} Detectamos ${cantConflictos} cita(s) en ese horario; puedes pedir cobertura a un compañero o reprogramarla aquí abajo.`,
                    confirmButtonColor: '#d4a259',
                    background: '#1f1b17',
                    color: '#f5efe6',
                });
            } else {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: data.mensaje,
                    showConfirmButton: false,
                    timer: 2400,
                    background: '#1f1b17',
                    color: '#f5efe6',
                });
            }
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'No se pudo registrar la pausa',
                text:
                    error?.response?.data?.mensaje ||
                    error?.response?.data?.message ||
                    'Revisa los datos ingresados.',
                confirmButtonColor: '#b83232',
                background: '#1f1b17',
                color: '#f5efe6',
            });
        } finally {
            setProcesando(false);
        }
    };

    const guardarPausaProgramada = async (e) => {
        e.preventDefault();
        if (procesando) return;
        if (!horaInicio || !horaFin) {
            Swal.fire({
                icon: 'warning',
                title: 'Faltan horarios',
                text: 'Indica tanto la hora de salida como la hora aproximada de regreso.',
                confirmButtonColor: '#d4a259',
                background: '#1f1b17',
                color: '#f5efe6',
            });
            return;
        }

        setProcesando(true);
        try {
            const motivoFinal = motivoCustom.trim();
            const esComida = /comida|comer|almuerzo/i.test(motivoFinal);
            const payload = {
                hora_inicio: horaInicio,
                hora_fin: horaFin,
                tipo: esComida ? 'comida' : 'pausa',
                motivo: motivoFinal || `Pausa (${horaInicio}–${horaFin})`,
                ...(esAdmin && barberoObjetivoId ? { barbero_id: Number(barberoObjetivoId) } : {}),
            };

            const { data } = await axios.post(BarberoPausaController.crear.url(), payload);
            upsertPausaEnLista(data?.pausa, data?.citas_en_conflicto ?? []);
            setHoraInicio('');
            setHoraFin('');
            setMotivoCustom('');

            const cantConflictos = data?.citas_en_conflicto?.length ?? 0;
            if (cantConflictos > 0) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Horario guardado (hay citas en ese lapso)',
                    text: `${data.mensaje} Detectamos ${cantConflictos} cita(s) en ese horario; puedes pedir cobertura a un compañero o reprogramarla aquí abajo.`,
                    confirmButtonColor: '#d4a259',
                    background: '#1f1b17',
                    color: '#f5efe6',
                });
            } else {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: data.mensaje,
                    showConfirmButton: false,
                    timer: 2400,
                    background: '#1f1b17',
                    color: '#f5efe6',
                });
            }
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'No se pudo guardar la pausa',
                text:
                    error?.response?.data?.mensaje ||
                    error?.response?.data?.message ||
                    'Verifica que la hora de regreso sea posterior a la de salida.',
                confirmButtonColor: '#b83232',
                background: '#1f1b17',
                color: '#f5efe6',
            });
        } finally {
            setProcesando(false);
        }
    };

    const ajustarPausa = async (pausaId, ajusteMinutos) => {
        if (procesando) return;
        setProcesando(true);
        try {
            const { data } = await axios.patch(
                BarberoPausaController.actualizar.url({ pausa: pausaId }),
                { ajuste_minutos: ajusteMinutos }
            );
            if (data?.pausa) {
                setListaPausas((prev) =>
                    prev.map((item) =>
                        item.id === pausaId
                            ? {
                                  ...item,
                                  ...data.pausa,
                                  citas_en_conflicto: data.citas_en_conflicto ?? item.citas_en_conflicto,
                              }
                            : item
                    )
                );
            }
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: data.mensaje,
                showConfirmButton: false,
                timer: 2400,
                background: '#1f1b17',
                color: '#f5efe6',
            });
        } catch (error) {
            Swal.fire({
                icon: 'warning',
                title: 'No se pudo ajustar',
                text: error?.response?.data?.mensaje || 'Verifica el ajuste.',
                confirmButtonColor: '#d4a259',
                background: '#1f1b17',
                color: '#f5efe6',
            });
        } finally {
            setProcesando(false);
        }
    };

    const terminarPausa = async (pausaId) => {
        if (procesando) return;
        setProcesando(true);
        try {
            const { data } = await axios.post(
                BarberoPausaController.terminar.url({ pausa: pausaId })
            );
            setListaPausas((prev) => prev.filter((item) => item.id !== pausaId));
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: data.mensaje,
                showConfirmButton: false,
                timer: 2400,
                background: '#1f1b17',
                color: '#f5efe6',
            });
        } finally {
            setProcesando(false);
        }
    };

    const confirmarPausa = async (pausaId) => {
        if (procesando) return;
        setProcesando(true);
        try {
            const { data } = await axios.post(
                BarberoPausaController.confirmar.url({ pausa: pausaId })
            );
            if (data?.pausa) {
                setListaPausas((prev) =>
                    prev.map((item) => (item.id === pausaId ? { ...item, ...data.pausa } : item))
                );
            }
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: data.mensaje,
                showConfirmButton: false,
                timer: 2400,
                background: '#1f1b17',
                color: '#f5efe6',
            });
        } finally {
            setProcesando(false);
        }
    };

    const guardarComidaHabitual = async (e) => {
        e.preventDefault();
        if (procesando) return;
        setProcesando(true);
        try {
            const { data } = await axios.post(
                BarberoPausaController.guardarComidaHabitual.url(),
                {
                    ...(esAdmin && barberoObjetivoId ? { barbero_id: Number(barberoObjetivoId) } : {}),
                    comida_inicio: comidaInicio || null,
                    comida_duracion_minutos: comidaInicio ? Number(comidaDuracion) : null,
                }
            );
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: data.mensaje,
                showConfirmButton: false,
                timer: 2600,
                background: '#1f1b17',
                color: '#f5efe6',
            });
            setMostrarComidaConfig(false);
            recargarAdmin();
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Error al guardar hora de comida',
                text: error?.response?.data?.mensaje || 'Revisa el formato de hora.',
                confirmButtonColor: '#b83232',
                background: '#1f1b17',
                color: '#f5efe6',
            });
        } finally {
            setProcesando(false);
        }
    };

    const cubrirConColega = async (cita, colega) => {
        const conf = await Swal.fire({
            icon: 'question',
            title: `¿Reasignar cita #${cita.id} a ${colega.nombre_completo}?`,
            text: `Cliente: ${cita.cliente} · ${cita.hora} hrs. Se validará disponibilidad sin empalmes.`,
            showCancelButton: true,
            confirmButtonText: 'Sí, reasignar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#d4a259',
            cancelButtonColor: '#28221c',
            background: '#1f1b17',
            color: '#f5efe6',
        });

        if (!conf.isConfirmed) return;

        try {
            const { data } = await axios.post(
                BarberoPausaController.cubrirCita.url({ cita: cita.id }),
                {
                    accion: 'cubrir',
                    nuevo_barbero_id: colega.id,
                }
            );

            await Swal.fire({
                icon: 'success',
                title: 'Cita reasignada',
                html: `
                    <p style="margin:0 0 1.2rem;color:#e8dfd2;">${data.mensaje}</p>
                    ${
                        data.whatsapp_url
                            ? `<a href="${data.whatsapp_url}" target="_blank" rel="noopener noreferrer"
                                 style="display:inline-block;padding:0.9rem 1.6rem;border-radius:0.9rem;background:#25d366;color:#111;font-weight:700;text-decoration:none;">
                                 Avisar al cliente por WhatsApp
                               </a>`
                            : ''
                    }
                `,
                confirmButtonText: 'Listo',
                confirmButtonColor: '#d4a259',
                background: '#1f1b17',
                color: '#f5efe6',
            });
            recargarAdmin();
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'No se pudo reasignar',
                text: error?.response?.data?.mensaje || 'El colega ya no está libre en ese horario.',
                confirmButtonColor: '#b83232',
                background: '#1f1b17',
                color: '#f5efe6',
            });
        }
    };

    const reprogramarPorPausa = async (cita) => {
        const { value: formValues, isConfirmed } = await Swal.fire({
            title: `Reprogramar Cita #${cita.id}`,
            html: `
                <div style="text-align:left;display:flex;flex-direction:column;gap:10px;font-size:1.4rem;">
                    <p style="margin:0;color:#b9afa1;">Cliente: <strong style="color:#f5efe6;">${cita.cliente}</strong></p>
                    <label style="color:#b9afa1;">Nueva fecha</label>
                    <input id="swal-pausa-fecha" type="date" value="${cita.fecha}" style="padding:10px;border-radius:8px;border:1px solid #554839;background:#141210;color:#f5efe6;color-scheme:dark;" />
                    <label style="color:#b9afa1;">Nueva hora</label>
                    <input id="swal-pausa-hora" type="time" value="${cita.hora}" style="padding:10px;border-radius:8px;border:1px solid #554839;background:#141210;color:#f5efe6;color-scheme:dark;" />
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Guardar nuevo horario',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#d4a259',
            cancelButtonColor: '#28221c',
            background: '#1f1b17',
            color: '#f5efe6',
            preConfirm: () => ({
                accion: 'reprogramar',
                nueva_fecha: document.getElementById('swal-pausa-fecha')?.value || cita.fecha,
                nueva_hora: document.getElementById('swal-pausa-hora')?.value || cita.hora,
            }),
        });

        if (!isConfirmed) return;

        try {
            const { data } = await axios.post(
                BarberoPausaController.cubrirCita.url({ cita: cita.id }),
                formValues
            );

            await Swal.fire({
                icon: 'success',
                title: 'Cita reprogramada',
                html: `
                    <p style="margin:0 0 1.2rem;color:#e8dfd2;">${data.mensaje}</p>
                    ${
                        data.whatsapp_url
                            ? `<a href="${data.whatsapp_url}" target="_blank" rel="noopener noreferrer"
                                 style="display:inline-block;padding:0.9rem 1.6rem;border-radius:0.9rem;background:#25d366;color:#111;font-weight:700;text-decoration:none;">
                                 Avisar al cliente por WhatsApp
                               </a>`
                            : ''
                    }
                `,
                confirmButtonText: 'Listo',
                confirmButtonColor: '#d4a259',
                background: '#1f1b17',
                color: '#f5efe6',
            });
            recargarAdmin();
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'No se pudo reprogramar',
                text: error?.response?.data?.mensaje || 'Revisa el horario seleccionado.',
                confirmButtonColor: '#b83232',
                background: '#1f1b17',
                color: '#f5efe6',
            });
        }
    };

    const pausasPendientes = listaPausas.filter((p) => p.estado === 'pendiente');

    return (
        <section
            className="agenda-control"
            style={{ marginBottom: '2rem', borderColor: 'rgba(212, 162, 89, 0.35)' }}
        >
            <div className="agenda-control-header" style={{ marginBottom: '1.2rem', paddingBottom: '1.2rem' }}>
                <div>
                    <span className="agenda-etiqueta">Pausas del Día &amp; Comida</span>
                    <h2 className="agenda-fecha-titulo" style={{ fontSize: '1.9rem' }}>
                        {soloBarbero ? 'Mi Pausa Rápida / Comida' : 'Control de Pausas del Equipo'}
                        {esAdmin && pausasPendientes.length > 0 && (
                            <span
                                className="badge-hoy"
                                style={{
                                    background: 'rgba(212, 162, 89, 0.2)',
                                    borderColor: 'rgba(212, 162, 89, 0.6)',
                                    color: '#f0c674',
                                }}
                            >
                                {pausasPendientes.length} por confirmar
                            </span>
                        )}
                    </h2>
                </div>

                <button
                    type="button"
                    className="btn-agenda"
                    onClick={() => setMostrarComidaConfig((v) => !v)}
                >
                    {mostrarComidaConfig
                        ? 'Ocultar comida habitual'
                        : comidaInicio
                          ? `Comida habitual: ${comidaInicio} (${comidaDuracion}m)`
                          : 'Configurar comida habitual'}
                </button>
            </div>

            {mostrarComidaConfig && (
                <form
                    onSubmit={guardarComidaHabitual}
                    style={{
                        display: 'grid',
                        gridTemplateColumns: 'repeat(auto-fit, minmax(15rem, 1fr))',
                        gap: '1rem',
                        alignItems: 'end',
                        marginBottom: '1.6rem',
                        padding: '1.2rem',
                        borderRadius: '1rem',
                        background: 'rgba(20, 18, 16, 0.55)',
                        border: '1px solid rgba(212, 162, 89, 0.22)',
                    }}
                >
                    {esAdmin && colegasActivos.length > 0 && (
                        <div className="agenda-campo">
                            <label htmlFor="comida-barbero">Barbero</label>
                            <select
                                id="comida-barbero"
                                value={barberoObjetivoId}
                                onChange={(e) => {
                                    const id = e.target.value;
                                    setBarberoObjetivoId(id);
                                    const b = colegasActivos.find((c) => String(c.id) === id);
                                    if (b) {
                                        setComidaInicio(b.comida_inicio || '');
                                        setComidaDuracion(b.comida_duracion_minutos || 60);
                                    }
                                }}
                            >
                                {colegasActivos.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {b.nombre_completo}
                                    </option>
                                ))}
                            </select>
                        </div>
                    )}
                    <div className="agenda-campo">
                        <label htmlFor="comida-inicio">Hora habitual (vacío = sin fija)</label>
                        <input
                            id="comida-inicio"
                            type="time"
                            value={comidaInicio}
                            onChange={(e) => setComidaInicio(e.target.value)}
                        />
                    </div>
                    <div className="agenda-campo">
                        <label htmlFor="comida-duracion">Duración</label>
                        <select
                            id="comida-duracion"
                            value={comidaDuracion}
                            onChange={(e) => setComidaDuracion(Number(e.target.value))}
                        >
                            <option value={30}>30 minutos</option>
                            <option value={45}>45 minutos</option>
                            <option value={60}>1 hora (60 min)</option>
                            <option value={90}>1 hora 30 min</option>
                        </select>
                    </div>
                    <button type="submit" className="boton" style={{ margin: 0 }} disabled={procesando}>
                        Guardar Comida
                    </button>
                </form>
            )}

            <div
                style={{
                    display: 'flex',
                    flexWrap: 'wrap',
                    alignItems: 'end',
                    justifyContent: 'space-between',
                    gap: '1.2rem',
                    marginBottom: '1.6rem',
                }}
            >
                {esAdmin && colegasActivos.length > 0 && (
                    <div className="agenda-campo" style={{ minWidth: '20rem', flex: '1 1 20rem' }}>
                        <label htmlFor="pausa-barbero">Barbero</label>
                        <select
                            id="pausa-barbero"
                            value={barberoObjetivoId}
                            onChange={(e) => setBarberoObjetivoId(e.target.value)}
                        >
                            {colegasActivos.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {b.nombre_completo}
                                </option>
                            ))}
                        </select>
                    </div>
                )}

                <div style={{ flex: '2 1 32rem' }}>
                    <span
                        style={{
                            display: 'block',
                            fontSize: '1.25rem',
                            fontWeight: 600,
                            color: '#b9afa1',
                            marginBottom: '0.6rem',
                        }}
                    >
                        Accesos rápidos (empiezan ahora):
                    </span>
                    <div className="pausas-acciones-rapidas" style={{ paddingTop: 0 }}>
                        <button
                            type="button"
                            className="btn-agenda"
                            disabled={procesando}
                            onClick={() => registrarPausa(15, 'pausa', 'Salida breve (15 min)')}
                        >
                            + Pausa 15 min
                        </button>
                        <button
                            type="button"
                            className="btn-agenda"
                            disabled={procesando}
                            onClick={() => registrarPausa(30, 'pausa', 'Salida breve (30 min)')}
                        >
                            + Pausa 30 min
                        </button>
                        <button
                            type="button"
                            className="btn-agenda activo"
                            disabled={procesando}
                            onClick={() => registrarPausa(60, 'comida', 'Hora de comida')}
                        >
                            Salgo a comer (1 h)
                        </button>
                    </div>
                </div>
            </div>

            <form
                onSubmit={guardarPausaProgramada}
                style={{
                    paddingTop: '1.4rem',
                    borderTop: '1px dashed rgba(212, 162, 89, 0.22)',
                }}
            >
                <span
                    style={{
                        display: 'block',
                        fontSize: '1.25rem',
                        fontWeight: 600,
                        color: '#b9afa1',
                        marginBottom: '0.8rem',
                    }}
                >
                    O programa un horario específico para hoy (ej. salgo 15:30 y regreso 16:30):
                </span>
                <div
                    style={{
                        display: 'grid',
                        gridTemplateColumns: 'repeat(auto-fit, minmax(15rem, 1fr))',
                        gap: '1rem',
                        alignItems: 'end',
                    }}
                >
                    <div className="agenda-campo">
                        <label htmlFor="pausa-hora-inicio">Hora de salida</label>
                        <input
                            id="pausa-hora-inicio"
                            type="time"
                            value={horaInicio}
                            onChange={(e) => setHoraInicio(e.target.value)}
                            required
                        />
                    </div>

                    <div className="agenda-campo">
                        <label htmlFor="pausa-hora-fin">Hora aprox. de regreso</label>
                        <input
                            id="pausa-hora-fin"
                            type="time"
                            value={horaFin}
                            onChange={(e) => setHoraFin(e.target.value)}
                            required
                        />
                    </div>

                    <div className="agenda-campo">
                        <label htmlFor="pausa-motivo">Motivo (opcional)</label>
                        <input
                            id="pausa-motivo"
                            type="text"
                            maxLength={100}
                            placeholder="Ej. Comida, mandado, banco..."
                            value={motivoCustom}
                            onChange={(e) => setMotivoCustom(e.target.value)}
                        />
                    </div>

                    <button
                        type="submit"
                        className="btn-agenda activo"
                        style={{ minHeight: '4.4rem' }}
                        disabled={procesando}
                    >
                        Guardar hora de pausa
                    </button>
                </div>
            </form>

            {listaPausas.length > 0 && (
                <div style={{ marginTop: '1.6rem', display: 'grid', gap: '1rem' }}>
                    {listaPausas.map((p) => (
                        <div
                            key={p.id}
                            style={{
                                padding: '1.3rem 1.5rem',
                                borderRadius: '1rem',
                                background: 'rgba(20, 18, 16, 0.72)',
                                border:
                                    p.estado === 'pendiente'
                                        ? '1px solid rgba(212, 162, 89, 0.6)'
                                        : '1px solid rgba(255, 255, 255, 0.14)',
                            }}
                        >
                            <div
                                style={{
                                    display: 'flex',
                                    flexWrap: 'wrap',
                                    alignItems: 'center',
                                    justifyContent: 'space-between',
                                    gap: '1rem',
                                }}
                            >
                                <div>
                                    <strong style={{ fontSize: '1.5rem', color: '#f5efe6' }}>
                                        {p.barbero_nombre}
                                    </strong>{' '}
                                    <span style={{ fontSize: '1.32rem', color: '#d4a259', fontWeight: 700 }}>
                                        {p.inicia_en} – {p.termina_en} hrs
                                    </span>
                                    <span
                                        style={{
                                            marginLeft: '0.8rem',
                                            padding: '0.2rem 0.7rem',
                                            borderRadius: '999px',
                                            fontSize: '1.15rem',
                                            fontWeight: 700,
                                            background:
                                                p.estado === 'confirmada'
                                                    ? 'rgba(47, 143, 70, 0.22)'
                                                    : 'rgba(212, 162, 89, 0.22)',
                                            color: p.estado === 'confirmada' ? '#8df0a5' : '#f0c674',
                                        }}
                                    >
                                        {p.estado === 'confirmada'
                                            ? 'Confirmada'
                                            : 'Pendiente de confirmar'}
                                    </span>
                                    <div style={{ fontSize: '1.3rem', color: '#b9afa1', marginTop: '0.3rem' }}>
                                        {p.motivo}
                                        {p.en_curso && ` · En curso (faltan ~${p.minutos_restantes} min)`}
                                        {p.confirmado_por && ` · Enterado: ${p.confirmado_por}`}
                                    </div>
                                </div>

                                <div style={{ display: 'flex', flexWrap: 'wrap', gap: '0.6rem' }}>
                                    {esAdmin && p.estado === 'pendiente' && (
                                        <button
                                            type="button"
                                            className="btn-agenda exito"
                                            disabled={procesando}
                                            onClick={() => confirmarPausa(p.id)}
                                        >
                                            Enterado / Confirmar
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        className="btn-agenda"
                                        disabled={procesando}
                                        onClick={() => ajustarPausa(p.id, -15)}
                                    >
                                        -15m
                                    </button>
                                    <button
                                        type="button"
                                        className="btn-agenda"
                                        disabled={procesando}
                                        onClick={() => ajustarPausa(p.id, 15)}
                                    >
                                        +15m
                                    </button>
                                    <button
                                        type="button"
                                        className="btn-agenda terminar"
                                        disabled={procesando}
                                        onClick={() => terminarPausa(p.id)}
                                    >
                                        Ya regresé
                                    </button>
                                </div>
                            </div>

                            {Array.isArray(p.citas_en_conflicto) && p.citas_en_conflicto.length > 0 && (
                                <div
                                    style={{
                                        marginTop: '1.1rem',
                                        padding: '1rem 1.2rem',
                                        borderRadius: '0.85rem',
                                        background: 'rgba(184, 50, 50, 0.14)',
                                        border: '1px solid rgba(255, 130, 130, 0.35)',
                                    }}
                                >
                                    <p
                                        style={{
                                            margin: '0 0 0.8rem',
                                            fontSize: '1.3rem',
                                            fontWeight: 700,
                                            color: '#ffb4b4',
                                        }}
                                    >
                                        Citas dentro de esta pausa ({p.citas_en_conflicto.length}):
                                    </p>
                                    <div style={{ display: 'grid', gap: '0.8rem' }}>
                                        {p.citas_en_conflicto.map((cita) => (
                                            <div
                                                key={cita.id}
                                                style={{
                                                    display: 'flex',
                                                    flexWrap: 'wrap',
                                                    alignItems: 'center',
                                                    justifyContent: 'space-between',
                                                    gap: '0.8rem',
                                                    fontSize: '1.3rem',
                                                    color: '#f5efe6',
                                                }}
                                            >
                                                <span>
                                                    <strong>{cita.hora} hrs</strong> · {cita.cliente}{' '}
                                                    <small style={{ color: '#b9afa1' }}>
                                                        (#{cita.id})
                                                    </small>
                                                </span>
                                                <div style={{ display: 'flex', flexWrap: 'wrap', gap: '0.6rem' }}>
                                                    {cita.colegas_libres?.map((col) => (
                                                        <button
                                                            key={col.id}
                                                            type="button"
                                                            className="btn-agenda activo"
                                                            onClick={() => cubrirConColega(cita, col)}
                                                        >
                                                            Cubrir con {col.nombre_completo}
                                                        </button>
                                                    ))}
                                                    <button
                                                        type="button"
                                                        className="btn-agenda"
                                                        onClick={() => reprogramarPorPausa(cita)}
                                                    >
                                                        Reprogramar
                                                    </button>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}
                        </div>
                    ))}
                </div>
            )}
        </section>
    );
}
