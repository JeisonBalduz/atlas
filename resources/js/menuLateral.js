const menusData = {
  inicio: null,
  mi_portal: [
    { label: 'Vacaciones', url: '/mi-portal/vacaciones' },
    { label: 'Permisos y Reposos', url: '/mi-portal/ausencias' },
    { label: 'Perfil', url: '/mi-portal/perfil' },
    { label: 'Carga Familiar', url: '/mi-portal/familiares' },
  ],
  nomina: [
    { label: 'Registrar empleado', url: '/empleado/registrar' },
    { label: 'Registrar familiar', url: '/empleado/registrar/familiar' },
    { label: 'Ver Empleados', url: '/empleado/registros' },
    { label: 'Ver Familiares', url: '/empleado/registros/familiar' },
    { label: 'Registro de Jubilados', url: '/jubilados' },
  ],
  movimientos: [
    { label: 'Ingresos (Postulantes)', url: '/ingresos' },
    { label: 'Revisión Jefatura', url: '/ingresos/jefatura' },
    { label: 'Egresos', url: '/egresos' },
    { label: 'Traslados', url: '/traslados' },
    { label: 'Historial de Movimientos', url: '/movimientos/historial' },
  ],
  tablasmaestras: [{ label: 'Tablas maestras', url: '/tablasmaestras' }],
  beneficios: [
    { label: 'Asignar beneficio', url: '/beneficios' },
    { label: 'Precarga de beneficios', url: '/beneficios/precarga' },
    { label: 'Detalles generales', url: '/beneficios/detalles' },
    { label: 'Póliza HCM', url: '/hcm' },
  ],
  vacaciones: [
    { label: 'Gestionar vacaciones', url: '/vacaciones' },
    { label: 'Precarga de vacaciones', url: '/vacaciones/colectivas/precarga' },
    { label: 'Detalles generales', url: '/vacaciones/detalles' },
  ],
  ausencias: [
    { label: 'Permisos y reposos', url: '/ausencia' },
    { label: 'Detalles generales', url: '/ausencia/detalles' },
  ],
  asistencias: [
    { label: 'Gestionar Asistencias', url: '/asistencia' },
    { label: 'Marcar Asistencia', url: '/asistencia/empleado' },
  ],
  usuarios: [
    { label: 'Gestionar Usuarios', url: '/usuarios' },
    { label: 'Roles y Permisos', url: '/roles-permisos' },
  ],
  archivo: [
    { label: 'Ficha técnica', url: '/ficha-tecnica' },
    { label: 'Cargar archivos', url: '/archivos/cargar' },
    { label: 'Archivos', url: '/archivos' },
  ],
  administrador: [
    { label: 'Base de datos', url: '/base-datos' },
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

let activeMenuKey = null;
const rutaActual = window.location.pathname.replace(/\/+$/, '') || '/';

const aplicarTemaSidebar = (tema) => {
  const esOscuro = tema === 'dark';
  const valorTema = esOscuro ? 'dark' : 'light';

  sidebar?.setAttribute('data-theme', valorTema);
  sidebarBubble?.setAttribute('data-theme', valorTema);

  if (btnTemaSidebar) {
    btnTemaSidebar.setAttribute('aria-pressed', String(esOscuro));
    btnTemaSidebar.title = esOscuro
      ? 'Cambiar menú lateral a blanco'
      : 'Cambiar menú lateral a oscuro';
    const iconoOscuro = btnTemaSidebar.querySelector('[data-icono-tema-oscuro]');
    const iconoClaro = btnTemaSidebar.querySelector('[data-icono-tema-claro]');
    iconoOscuro?.classList.toggle('hidden', esOscuro);
    iconoClaro?.classList.toggle('hidden', !esOscuro);
  }
};

const inicializarTemaSidebar = () => {
  let temaGuardado = 'light';
  try {
    temaGuardado = window.localStorage.getItem(CLAVE_TEMA_SIDEBAR) === 'dark' ? 'dark' : 'light';
  } catch {
    temaGuardado = 'light';
  }
  aplicarTemaSidebar(temaGuardado);

  btnTemaSidebar?.addEventListener('click', () => {
    const actual = sidebar?.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    const siguiente = actual === 'dark' ? 'light' : 'dark';
    aplicarTemaSidebar(siguiente);
    try {
      window.localStorage.setItem(CLAVE_TEMA_SIDEBAR, siguiente);
    } catch {
      // Ignorar si localStorage no está disponible
    }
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

const alternarBurbujaHeader = (elemento, mostrar) => {
  if (!elemento) return;
  elemento.classList.toggle('opacity-100', mostrar);
  elemento.classList.toggle('scale-y-100', mostrar);
  elemento.classList.toggle('opacity-0', !mostrar);
  elemento.classList.toggle('scale-y-0', !mostrar);
  elemento.classList.toggle('pointer-events-none', !mostrar);
};

const closeSidebarBubble = () => {
  alternarBurbujaSidebar(false);
  activeMenuKey = null;
};

const closeHeaderBubbles = () => {
  alternarBurbujaHeader(notiBubble, false);
  alternarBurbujaHeader(profileBubble, false);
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

const alternarSidebar = () => {
  const isExpanded = sidebar.getAttribute('data-expanded') === 'true';
  closeAllBubbles();

  document.body.classList.add('atlas-sidebar-transicion');
  if (timerTransicionSidebar) window.clearTimeout(timerTransicionSidebar);
  timerTransicionSidebar = window.setTimeout(() => {
    document.body.classList.remove('atlas-sidebar-transicion');
    timerTransicionSidebar = null;
  }, 220);

  sidebar.setAttribute('data-expanded', String(!isExpanded));
  mainContent.classList.toggle('ml-64', !isExpanded);
  mainContent.classList.toggle('ml-20', isExpanded);

  if (isExpanded) {
    document.querySelectorAll('.accordion-content').forEach((acc) => {
      acc.setAttribute('data-open', 'false');
    });
    document.querySelectorAll('.chevron').forEach((chev) => {
      chev.style.transform = 'rotate(0deg)';
    });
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
  const todosItems = menusData[menuKey];
  if (!todosItems || !sidebarBubble || !sidebarBubbleList) {
    closeSidebarBubble();
    return;
  }

  // Filtrar estrictamente por los enlaces permitidos ya renderizados en el acordeón DOM
  const contenedorMenu = btn.closest('.menu-item-container');
  const urlsPermitidas = contenedorMenu
    ? new Set(
        Array.from(contenedorMenu.querySelectorAll('.accordion-content a[href]')).map(
          (a) => (a.getAttribute('href') || '').replace(/\/+$/, '') || '/'
        )
      )
    : null;
  const items = urlsPermitidas && urlsPermitidas.size > 0
    ? todosItems.filter((item) => urlsPermitidas.has((item.url || '').replace(/\/+$/, '') || '/'))
    : todosItems;

  if (items.length === 0) {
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
      return `<li><a href="${item.url}" class="block px-4 py-2.5 mx-1.5 rounded-xl transition-all duration-200 ${clasesEstado}">${item.label}</a></li>`;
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

const toggleHeaderBubble = (bubbleToToggle, evento) => {
  if (!bubbleToToggle) return;
  evento.stopPropagation();
  closeSidebarBubble();
  const isTargetOpen = bubbleToToggle.classList.contains('scale-y-100');
  closeHeaderBubbles();
  if (!isTargetOpen) alternarBurbujaHeader(bubbleToToggle, true);
};

if (sidebar && mainContent && hamburgerBtn) {
  inicializarTemaSidebar();
  resaltarRutaActiva();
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

  notiBtn?.addEventListener('click', (evento) => toggleHeaderBubble(notiBubble, evento));
  profileBtn?.addEventListener('click', (evento) => toggleHeaderBubble(profileBubble, evento));

  document.addEventListener('click', (evento) => {
    if (sidebarBubble && !sidebarBubble.contains(evento.target)) closeSidebarBubble();
    if ((!notiBubble || !notiBubble.contains(evento.target)) && (!profileBubble || !profileBubble.contains(evento.target))) {
      closeHeaderBubbles();
    }
  });

  mainContent.addEventListener('scroll', closeAllBubbles);
  sidebar.addEventListener('scroll', closeSidebarBubble);
  sidebarBubble?.addEventListener('click', (evento) => evento.stopPropagation());
  notiBubble?.addEventListener('click', (evento) => evento.stopPropagation());
  profileBubble?.addEventListener('click', (evento) => evento.stopPropagation());
}
