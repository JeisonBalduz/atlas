import { Solicitud } from '/js/class/Solicitud.js';
import { limpiarAlertaFormulario, notificarErrorFormulario, notificarExitoFormulario } from '/js/components/alerta/alerta.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { cargarMunicipiosSelect, cargarParroquiasSelect } from '/js/utils/ubicacionSelects.js';

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const selEstado = document.getElementById('pp_estado_id');
  const selMunicipio = document.getElementById('pp_municipio_id');

  selEstado?.addEventListener('change', async () => {
    await cargarMunicipiosSelect({ selector: '#pp_municipio_id', estadoId: selEstado.value });
    await cargarParroquiasSelect({ selector: '#pp_parroquia_id', municipioId: '' });
  });

  selMunicipio?.addEventListener('change', async () => {
    await cargarParroquiasSelect({ selector: '#pp_parroquia_id', municipioId: selMunicipio.value });
  });

  const form = document.getElementById('form-portal-perfil');
  if (!form) return;

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    limpiarAlertaFormulario(form);
    const btn = document.getElementById('btn-guardar-perfil');
    if (btn) btn.disabled = true;

    try {
      const fd = new FormData(form);
      const res = await Solicitud.post('/api/portal-empleado/perfil', fd);
      if (!res.ok || !res.data?.ok) {
        notificarErrorFormulario(form, res.message || 'No se pudieron actualizar tus datos.');
        return;
      }
      notificarExitoFormulario(form, res.data.message || 'Datos actualizados correctamente.');
      mostrarToast('success', 'Tu perfil personal fue actualizado.');
    } finally {
      if (btn) btn.disabled = false;
    }
  });
});
