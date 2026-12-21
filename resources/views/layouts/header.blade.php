{{-- HEADER FLOTANTE FORMAL TIPO CARD (Esquinas equilibradas, sin blur costoso) --}}
<header class="relative z-40 flex items-center justify-between gap-4 mb-5 bg-white px-3 sm:px-4 py-2.5 rounded-2xl shadow-atlas w-full">
    {{-- Izquierda: Hamburguesa (Toggle Sidebar) y Logo --}}
    <div class="flex items-center gap-3 sm:gap-4 shrink-0">
        <button id="hamburger-btn"
            type="button"
            aria-label="Alternar menú lateral"
            class="cursor-pointer p-2 transition-[color,background-color,transform] duration-150 text-zinc-600 hover:text-marca rounded-xl hover:bg-marca-50 active:scale-95 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2">
            <i data-lucide="menu" class="w-5 h-5 shrink-0"></i>
        </button>
        <img src="/assets/icons/inces.png" width="84" height="28" decoding="async" title="INCES" alt="Logo INCES" class="hidden object-contain w-auto h-7 sm:block">
    </div>

    {{-- Centro: Buscador --}}
    <div class="flex justify-center flex-1">
        <div class="relative hidden w-full max-w-lg sm:block">
            <label for="header-search" class="sr-only">Buscar empleados, documentos, registros</label>
            <i data-lucide="search" class="absolute w-4 h-4 -translate-y-1/2 left-3.5 top-1/2 text-zinc-400 shrink-0 pointer-events-none"></i>
            <input id="header-search" type="search" placeholder="Buscar empleados, documentos, registros..."
                class="pl-10 pr-4 py-2 bg-slate-50 border border-slate-200/80 rounded-xl text-sm font-medium text-zinc-900 placeholder:text-zinc-500 w-full focus:outline-none focus:bg-white focus:ring-2 focus:ring-marca-500/20 focus:border-marca-400 transition-[background-color,border-color,box-shadow] duration-150">
        </div>
    </div>

    {{-- Derecha: Acciones sincronizadas --}}
    <div class="flex items-center gap-1.5 sm:gap-2">
        {{-- Alternar tema del menú lateral (Oscuro grafito / Claro blanco) --}}
        <button id="btn-tema-sidebar"
            type="button"
            title="Cambiar tema del menú lateral (Oscuro / Claro)"
            aria-label="Cambiar tema del menú lateral"
            aria-pressed="true"
            class="cursor-pointer p-2 text-zinc-600 hover:text-marca transition-[color,background-color,transform] duration-150 rounded-xl hover:bg-marca-50 active:scale-95 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2">
            <i data-lucide="moon" data-icono-tema-oscuro class="hidden w-5 h-5 shrink-0"></i>
            <i data-lucide="sun" data-icono-tema-claro class="w-5 h-5 shrink-0"></i>
        </button>

        {{-- Acceso directo a Configuración del Sidebar (/configuracion) --}}
        <a id="btn-header-configuracion"
            href="/configuracion"
            title="Configuración de apariencia"
            aria-label="Ir a configuración de apariencia"
            class="cursor-pointer p-2 text-zinc-600 hover:text-marca transition-[color,background-color,transform] duration-150 rounded-xl hover:bg-marca-50 active:scale-95 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2">
            <i data-lucide="settings" class="w-5 h-5 shrink-0"></i>
        </a>

        {{-- Notificaciones --}}
        <div class="relative">
            <button id="noti-btn"
                type="button"
                aria-label="Ver notificaciones"
                aria-haspopup="true"
                aria-expanded="false"
                class="cursor-pointer p-2 text-zinc-600 hover:text-marca transition-[color,background-color,transform] duration-150 rounded-xl hover:bg-marca-50 active:scale-95 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 relative">
                <i data-lucide="bell" class="w-5 h-5 shrink-0"></i>
                <span class="box-content absolute w-2 h-2 border-2 border-white rounded-full top-1.5 right-1.5 bg-red-500"></span>
            </button>
            {{-- Burbuja Blanca Notificaciones --}}
            <div id="noti-bubble"
                class="mt-2 absolute right-0 top-[calc(100%+8px)] w-80 bg-white rounded-2xl shadow-atlas-modal opacity-0 pointer-events-none transform scale-95 origin-top-right transition-[opacity,transform] duration-160 ease-(--ease-atlas-out) z-110 p-2">
                <div class="flex items-center justify-between px-3 py-2.5 border-b border-slate-100">
                    <span class="font-display text-sm font-bold text-zinc-900">Notificaciones</span>
                </div>
                <ul class="flex flex-col mt-1">
                    <li class="flex items-start gap-3 px-3 py-2.5 transition-colors duration-140 border-b cursor-pointer hover:bg-marca-50/50 rounded-xl border-slate-50 last:border-0">
                        <div class="w-8 h-8 rounded-lg bg-marca-50 flex items-center justify-center shrink-0 mt-0.5">
                            <i data-lucide="palmtree" class="w-4 h-4 text-marca"></i>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-zinc-900">Solicitud de vacaciones</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-zinc-500">Carlos Mendoza ha solicitado 15 días hábiles a partir del próximo mes.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3 px-3 py-2.5 transition-colors duration-140 cursor-pointer hover:bg-marca-50/50 rounded-xl">
                        <div class="w-8 h-8 rounded-lg bg-marca-50 flex items-center justify-center shrink-0 mt-0.5">
                            <i data-lucide="user-plus" class="w-4 h-4 text-marca"></i>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-zinc-900">Nuevo ingreso</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-zinc-500">Revisar documentación de Ana López antes de su inducción.</p>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Perfil --}}
        <div class="relative flex items-center pl-3 ml-1 border-l border-slate-200/70 sm:pl-4">
            <div class="flex-col items-end justify-center hidden mr-3 sm:flex">
                <span class="text-sm font-semibold leading-none text-zinc-900">{{ $usuario->username ?? $usuario->empleado_nombre ?? $usuario->nombre_usuario ?? 'Usuario' }}</span>
                <div class="flex items-center gap-1.5 mt-1.5">
                    <span class="relative flex w-2 h-2">
                        <span class="relative inline-flex w-2 h-2 rounded-full bg-green-600"></span>
                    </span>
                    <span class="text-[10px] font-bold text-zinc-500 uppercase tracking-wider leading-none">Activo</span>
                </div>
            </div>

            <button id="profile-btn"
                type="button"
                aria-label="Menú de perfil de usuario"
                aria-haspopup="true"
                aria-expanded="false"
                class="cursor-pointer flex items-center gap-2 p-1 pr-2 transition-[background-color,transform] duration-150 rounded-xl hover:bg-marca-50/70 active:scale-[0.97] focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2">
                @php
                    $nombreHeader = trim((string) ($usuario->username ?? $usuario->empleado_nombre ?? $usuario->nombre_usuario ?? 'U'));
                    $partesHeader = preg_split('/\s+/', $nombreHeader, -1, PREG_SPLIT_NO_EMPTY) ?: ['U'];
                    $inicialesHeader = strtoupper(mb_substr($partesHeader[0], 0, 1) . (isset($partesHeader[1]) ? mb_substr($partesHeader[1], 0, 1) : mb_substr($partesHeader[0], 1, 1)));
                @endphp
                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-marca text-xs font-bold text-white" aria-hidden="true">
                    {{ $inicialesHeader !== '' ? $inicialesHeader : 'U' }}
                </span>
                <i data-lucide="chevron-down" class="hidden w-4 h-4 text-zinc-500 md:block"></i>
            </button>

            {{-- Burbuja Blanca Perfil --}}
            <div id="profile-bubble"
                class="mt-2 absolute right-0 top-[calc(100%+8px)] w-52 bg-white rounded-2xl shadow-atlas-modal opacity-0 pointer-events-none transform scale-95 origin-top-right transition-[opacity,transform] duration-160 ease-(--ease-atlas-out) z-110 p-2">
                <ul class="flex flex-col text-sm font-medium" role="menu">
                    <li role="none">
                        <a href="/mi-portal/perfil" role="menuitem"
                            class="px-3 py-2 hover:bg-marca-50/60 text-zinc-700 hover:text-marca rounded-xl transition-colors duration-140 flex items-center gap-2.5">
                            <i data-lucide="user" class="w-4 h-4 shrink-0 text-zinc-500"></i> Perfil
                        </a>
                    </li>
                    <li role="none">
                        <a href="/configuracion" role="menuitem"
                            class="px-3 py-2 hover:bg-marca-50/60 text-zinc-700 hover:text-marca rounded-xl transition-colors duration-140 flex items-center gap-2.5">
                            <i data-lucide="settings" class="w-4 h-4 shrink-0 text-zinc-500"></i> Configuración
                        </a>
                    </li>
                    <li role="separator" class="h-px mx-2 my-1 bg-slate-100 list-none"></li>
                    <li role="none">
                        <a href="/cerrar_sesion" role="menuitem"
                            class="px-3 py-2 hover:bg-red-50 text-red-700 hover:text-red-800 rounded-xl transition-colors duration-140 flex items-center gap-2.5">
                            <i data-lucide="log-out" class="w-4 h-4 text-red-600 shrink-0"></i> Salir
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</header>
