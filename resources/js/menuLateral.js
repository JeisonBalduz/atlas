const menusData = {
  inicio: null,
  mi_portal: [
    { label: 'Vacaciones', url: '/mi-portal/vacaciones' },
    { label: 'Ausencias', url: '/mi-portal/ausencias' },
    { label: 'Perfil', url: '/mi-portal/perfil' },
    { label: 'Familiares', url: '/mi-portal/familiares' },
  ],
  nomina: [
    { label: 'Nuevo empleado', url: '/empleado/registrar' },
    { label: 'Nuevo familiar', url: '/empleado/registrar/familiar' },
    { label: 'Empleados', url: '/empleado/registros' },
    { label: 'Familiares', url: '/empleado/registros/familiar' },
    { label: 'Jubilados', url: '/jubilados' },
  ],
  movimientos: [
    { label: 'Ingresos', url: '/ingresos' },
    { label: 'Jefatura', url: '/ingresos/jefatura' },
    { label: 'Egresos', url: '/egresos' },
    { label: 'Traslados', url: '/traslados' },
    { label: 'Historial', url: '/movimientos/historial' },
  ],
  tablasmaestras: [{ label: 'Tablas', url: '/tablasmaestras' }],
  beneficios: [
    { label: 'Asignar', url: '/beneficios' },
    { label: 'Precarga', url: '/beneficios/precarga' },
    { label: 'Detalles', url: '/beneficios/detalles' },
    { label: 'HCM', url: '/hcm' },
  ],
  vacaciones: [
    { label: 'Vacaciones', url: '/vacaciones' },
    { label: 'Precarga', url: '/vacaciones/colectivas/precarga' },
    { label: 'Detalles', url: '/vacaciones/detalles' },
  ],
  ausencias: [
    { label: 'Permisos', url: '/ausencia' },
    { label: 'Detalles', url: '/ausencia/detalles' },
  ],
  asistencias: [
    { label: 'Asistencias', url: '/asistencia' },
    { label: 'Marcar', url: '/asistencia/empleado' },
  ],
  usuarios: [
    { label: 'Usuarios', url: '/usuarios' },
    { label: 'Roles', url: '/roles-permisos' },
  ],
  archivo: [
    { label: 'Ficha', url: '/ficha-tecnica' },
    { label: 'Cargar', url: '/archivos/cargar' },
    { label: 'Archivos', url: '/archivos' },
  ],
  administrador: [
    { label: 'Respaldos', url: '/base-datos' },
    { label: 'Auditoría', url: '/auditoria' },
  ],
};

const sidebar = document.getElementById('sidebar');
const mainContent = document.getElementById('main-content');
const hamburgerBtn = document.getElementById('hamburger-btn');
const sidebarBubble = document.getElementById('sidebar-bubble');
const sidebarBubbleList = document.getElementById('sidebar-bubble-list');
const notiBtn = document.getElementById('noti-btn');
const notiBubble = document.getElementById('noti-bubble');
const profileBtn = document.getElementById('profile-btn');
const profileBubble = document.getElementById('profile-bubble');
const btnTemaSidebar = document.getElementById('btn-tema-sidebar');
const CLAVE_TEMA_SIDEBAR = 'atlas_sidebar_theme';
const CLAVE_SIDEBAR_EXPANDIDO = 'atlas_sidebar_expanded';
const TEMA_POR_DEFECTO = 'dark';

let activeMenuKey = null;
const rutaActual = window.location.pathname.replace(/\/+$/, '') || '/';

const sincronizarVistaConfiguracion = (valorTema) => {
  const esOscuro = valorTema === 'dark';

  document.querySelectorAll('[data-tema-actual-label]').forEach((el) => {
    el.textContent = esOscuro ? 'Oscuro (Grafito)' : 'Claro (Blanco)';
  });

  document.querySelectorAll('[data-opcion-tema-sidebar]').forEach((card) => {
    const opcion = card.getAttribute('data-opcion-tema-sidebar');
    const activo = opcion === valorTema;
    card.setAttribute('aria-pressed', String(activo));
    card.classList.toggle('ring-2', activo);
    card.classList.toggle('ring-marca', activo);
    card.classList.toggle('border-marca', activo);
    card.classList.toggle('bg-marca-50/40', activo);
    card.classList.toggle('border-slate-200', !activo);
    card.classList.toggle('bg-slate-50/70', !activo);

    const check = card.querySelector('[data-tema-check]');
    if (check) {
      check.classList.toggle('bg-marca', activo);
      check.classList.toggle('border-marca', activo);
      check.classList.toggle('border-slate-300', !activo);
      check.classList.toggle('bg-white', !activo);
      check.classList.toggle('text-white', activo);
      check.classList.toggle('text-transparent', !activo);
    }
  });
};

const guardarPreferenciaTema = (valorTema) => {
  try {
    window.localStorage.setItem(CLAVE_TEMA_SIDEBAR, valorTema);
  } catch {
    // Ignorar si localStorage no está disponible
  }
};

const aplicarTemaSidebar = (tema) => {
  const esOscuro = tema !== 'light';
  const valorTema = esOscuro ? 'dark' : 'light';

  document.documentElement.setAttribute('data-sidebar-theme', valorTema);
  sidebar?.setAttribute('data-theme', valorTema);
  sidebarBubble?.setAttribute('data-theme', valorTema);

  if (btnTemaSidebar) {
    btnTemaSidebar.setAttribute('aria-pressed', String(esOscuro));
    btnTemaSidebar.title = esOscuro
      ? 'Cambiar menú lateral a claro'
      : 'Cambiar menú lateral a oscuro';
    const iconoOscuro = btnTemaSidebar.querySelector('[data-icono-tema-oscuro]');
    const iconoClaro = btnTemaSidebar.querySelector('[data-icono-tema-claro]');
    iconoOscuro?.classList.toggle('hidden', esOscuro);
    iconoClaro?.classList.toggle('hidden', !esOscuro);
  }

  sincronizarVistaConfiguracion(valorTema);
};

const establecerTemaSidebar = (tema) => {
  const valorTema = tema === 'light' ? 'light' : 'dark';
  aplicarTemaSidebar(valorTema);
  guardarPreferenciaTema(valorTema);
};

const inicializarTemaSidebar = () => {
  let temaGuardado = TEMA_POR_DEFECTO;
  try {
    const raw = window.localStorage.getItem(CLAVE_TEMA_SIDEBAR);
    temaGuardado = raw === 'light' ? 'light' : TEMA_POR_DEFECTO;
  } catch {
    temaGuardado = TEMA_POR_DEFECTO;
  }
  aplicarTemaSidebar(temaGuardado);

  btnTemaSidebar?.addEventListener('click', () => {
    const actual = sidebar?.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
    establecerTemaSidebar(actual === 'dark' ? 'light' : 'dark');
  });

  document.querySelectorAll('[data-opcion-tema-sidebar]').forEach((card) => {
    card.addEventListener('click', () => {
      const opcion = card.getAttribute('data-opcion-tema-sidebar');
      if (opcion === 'dark' || opcion === 'light') {
        establecerTemaSidebar(opcion);
      }
    });
  });

  document.querySelectorAll('[data-btn-restablecer-tema]').forEach((btn) => {
    btn.addEventListener('click', () => {
      establecerTemaSidebar(TEMA_POR_DEFECTO);
    });
  });
};

const alternarBurbujaSidebar = (mostrar) => {
  if (!sidebarBubble) return;
  sidebarBubble.classList.toggle('opacity-100', mostrar);
  sidebarBubble.classList.toggle('scale-100', mostrar);
  sidebarBubble.classList.toggle('opacity-0', !mostrar);
  sidebarBubble.classList.toggle('scale-95', !mostrar);
  sidebarBubble.classList.toggle('pointer-events-none', !mostrar);
};

const alternarBurbujaHeader = (elemento, boton, mostrar) => {
  if (!elemento) return;
  elemento.classList.toggle('opacity-100', mostrar);
  elemento.classList.toggle('scale-100', mostrar);
  elemento.classList.toggle('opacity-0', !mostrar);
  elemento.classList.toggle('scale-95', !mostrar);
  elemento.classList.toggle('pointer-events-none', !mostrar);
  boton?.setAttribute('aria-expanded', String(mostrar));
};

const closeSidebarBubble = () => {
  if (activeMenuKey === null && sidebarBubble?.classList.contains('opacity-0')) return;
  alternarBurbujaSidebar(false);
  activeMenuKey = null;
};

const closeHeaderBubbles = () => {
  if (notiBubble?.classList.contains('scale-100')) {
    alternarBurbujaHeader(notiBubble, notiBtn, false);
  }
  if (profileBubble?.classList.contains('scale-100')) {
    alternarBurbujaHeader(profileBubble, profileBtn, false);
  }
};

const closeAllBubbles = () => {
  closeSidebarBubble();
  closeHeaderBubbles();
};

const resaltarRutaActiva = () => {
  if (!sidebar) return;
  const estaExpandido = sidebar.getAttribute('data-expanded') === 'true';

  sidebar.querySelectorAll('.menu-item-container').forEach((container) => {
    const btn = container.querySelector('.menu-btn');
    const accordion = container.querySelector('.accordion-content');
    const chevron = container.querySelector('.chevron');
    const enlaces = Array.from(container.querySelectorAll('a[href]'));

    enlaces.forEach((enlace) => {
      const hrefNormalizado = (enlace.getAttribute('href') || '').replace(/\/+$/, '') || '/';
      if (hrefNormalizado === rutaActual) {
        enlace.classList.remove('text-slate-500', 'text-slate-600');
        enlace.classList.add('text-marca', 'bg-marca-50', 'font-semibold', 'atlas-menu-activo');
        if (btn && btn !== enlace) {
          btn.classList.remove('text-slate-600');
          btn.classList.add('text-marca', 'bg-marca-50/90', 'font-semibold', 'atlas-menu-activo');
        }
        if (estaExpandido && accordion) {
          accordion.setAttribute('data-open', 'true');
          if (chevron) chevron.style.transform = 'rotate(180deg)';
        }
      }
    });
  });
};

let timerTransicionSidebar = null;

const aplicarEstadoSidebar = (expandido) => {
  const estaExpandido = Boolean(expandido);
  document.documentElement.setAttribute('data-sidebar-expanded', String(estaExpandido));
  sidebar?.setAttribute('data-expanded', String(estaExpandido));
  mainContent?.classList.toggle('ml-64', estaExpandido);
  mainContent?.classList.toggle('ml-20', !estaExpandido);
  hamburgerBtn?.setAttribute('aria-expanded', String(estaExpandido));

  if (!estaExpandido) {
    document.querySelectorAll('.accordion-content').forEach((acc) => {
      acc.setAttribute('data-open', 'false');
    });
    document.querySelectorAll('.chevron').forEach((chev) => {
      chev.style.transform = 'rotate(0deg)';
    });
  }
};

const inicializarEstadoSidebar = () => {
  let expandidoGuardado = true;
  try {
    expandidoGuardado = window.localStorage.getItem(CLAVE_SIDEBAR_EXPANDIDO) !== 'false';
  } catch {
    expandidoGuardado = true;
  }
  aplicarEstadoSidebar(expandidoGuardado);
};

const alternarSidebar = () => {
  const isExpanded = sidebar.getAttribute('data-expanded') === 'true';
  const siguienteExpandido = !isExpanded;
  closeAllBubbles();

  document.body.classList.add('atlas-sidebar-transicion');
  if (timerTransicionSidebar) window.clearTimeout(timerTransicionSidebar);
  timerTransicionSidebar = window.setTimeout(() => {
    document.body.classList.remove('atlas-sidebar-transicion');
    timerTransicionSidebar = null;
  }, 190);

  aplicarEstadoSidebar(siguienteExpandido);
  try {
    window.localStorage.setItem(CLAVE_SIDEBAR_EXPANDIDO, String(siguienteExpandido));
  } catch {
    // Ignorar si localStorage no está disponible
  }
};

const alternarAcordeon = (accordion, chevron) => {
  if (!accordion) return;
  const isOpen = accordion.getAttribute('data-open') === 'true';

  document.querySelectorAll('.accordion-content').forEach((acc) => acc.setAttribute('data-open', 'false'));
  document.querySelectorAll('.chevron').forEach((chev) => (chev.style.transform = 'rotate(0deg)'));

  if (!isOpen) {
    accordion.setAttribute('data-open', 'true');
    if (chevron) chevron.style.transform = 'rotate(180deg)';
  }
};

const mostrarBurbujaMenu = (btn, menuKey) => {
  const items = menusData[menuKey];
  if (!items || items.length === 0 || !sidebarBubble || !sidebarBubbleList) {
    closeSidebarBubble();
    return;
  }

  if (activeMenuKey === menuKey && sidebarBubble.classList.contains('opacity-100')) {
    closeSidebarBubble();
    return;
  }

  sidebarBubbleList.innerHTML = items
    .map((item) => {
      const esActivo = item.url.replace(/\/+$/, '') === rutaActual;
      const clasesEstado = esActivo
        ? 'text-marca bg-marca-50 font-semibold atlas-menu-activo'
        : 'text-slate-600 hover:text-marca hover:bg-marca-50/80';
      return `<li><a href="${item.url}" class="block px-4 py-2 mx-1.5 rounded-xl transition-colors duration-150 ${clasesEstado}">${item.label}</a></li>`;
    })
    .join('');

  const rect = btn.getBoundingClientRect();
  const sidebarRect = sidebar.getBoundingClientRect();
  sidebarBubble.style.top = `${rect.top}px`;
  sidebarBubble.style.left = `${Math.round(sidebarRect.right + 12)}px`;
  alternarBurbujaSidebar(true);

  setTimeout(() => {
    const bubbleRect = sidebarBubble.getBoundingClientRect();
    if (bubbleRect.bottom > window.innerHeight) {
      sidebarBubble.style.top = `${Math.max(16, window.innerHeight - bubbleRect.height - 20)}px`;
    }
  }, 40);

  activeMenuKey = menuKey;
};

const toggleHeaderBubble = (bubbleToToggle, btn, evento) => {
  if (!bubbleToToggle) return;
  evento.stopPropagation();
  closeSidebarBubble();
  const isTargetOpen = bubbleToToggle.classList.contains('scale-100');
  closeHeaderBubbles();
  if (!isTargetOpen) alternarBurbujaHeader(bubbleToToggle, btn, true);
};

if (sidebar && mainContent && hamburgerBtn) {
  inicializarEstadoSidebar();
  inicializarTemaSidebar();
  resaltarRutaActiva();

  // Reactivar transiciones solo después del primer pintado para eliminar flashes al cargar
  window.requestAnimationFrame(() => {
    window.requestAnimationFrame(() => {
      document.documentElement.removeAttribute('data-sidebar-boot');
    });
  });

  hamburgerBtn.addEventListener('click', alternarSidebar);

  document.querySelectorAll('.menu-item-container').forEach((container) => {
    const btn = container.querySelector('.menu-btn');
    const menuKey = container.getAttribute('data-menu');
    const accordion = container.querySelector('.accordion-content');
    const chevron = container.querySelector('.chevron');

    if (btn && btn.tagName === 'BUTTON') {
      btn.addEventListener('click', (evento) => {
        evento.stopPropagation();
        closeHeaderBubbles();
        const isExpanded = sidebar.getAttribute('data-expanded') === 'true';
        isExpanded ? alternarAcordeon(accordion, chevron) : mostrarBurbujaMenu(btn, menuKey);
      });
    }
  });

  notiBtn?.addEventListener('click', (evento) => toggleHeaderBubble(notiBubble, notiBtn, evento));
  profileBtn?.addEventListener('click', (evento) => toggleHeaderBubble(profileBubble, profileBtn, evento));

  document.addEventListener('click', (evento) => {
    if (sidebarBubble && !sidebarBubble.contains(evento.target)) closeSidebarBubble();
    if ((!notiBubble || !notiBubble.contains(evento.target)) && (!profileBubble || !profileBubble.contains(evento.target))) {
      closeHeaderBubbles();
    }
  });

  document.addEventListener('keydown', (evento) => {
    if (evento.key === 'Escape') closeAllBubbles();
  });

  mainContent.addEventListener('scroll', closeAllBubbles, { passive: true });
  sidebar.addEventListener('scroll', closeSidebarBubble, { passive: true });
  sidebarBubble?.addEventListener('click', (evento) => evento.stopPropagation());
  notiBubble?.addEventListener('click', (evento) => evento.stopPropagation());
  profileBubble?.addEventListener('click', (evento) => evento.stopPropagation());
}
