@extends('layouts.app')

@section('titulo', 'Acceso Restringido')

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 pb-12 pt-6')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
{{-- CONTENEDOR PRINCIPAL CENTRADO --}}
<div class=" flex  justify-center bg-slate-50 p-4 sm:p-6 md:p-8">

    {{-- TARJETA DE ACCESO RESTRINGIDO --}}
    <div class="w-full max-w-2xl bg-white rounded-2xl shadow-atlas-card overflow-hidden">
        
        <!-- Cabecera de la Tarjeta -->
        <div class="flex items-center gap-3 px-6 py-5 border-b border-zinc-100 bg-zinc-50/30">
            <!-- Ícono de bloqueo usando un tono de advertencia (Red) -->
            <div class="w-8 h-8 rounded-full bg-red-50 flex items-center justify-center border border-red-200 shrink-0">
                <svg class="w-4 h-4 text-red-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-zinc-900">Acceso Restringido</h3>
        </div>

        <!-- Cuerpo del Mensaje -->
        <div class="p-6 md:p-8 flex flex-col">
            <h4 class="text-lg font-semibold text-zinc-900 mb-2">Acción no autorizada</h4>
            <p class="text-sm text-zinc-500 mb-8 leading-relaxed">
                El sistema ha bloqueado esta petición porque tu perfil actual no cuenta con los privilegios necesarios.
                Si consideras que deberías tener acceso, contacta al administrador del sistema.
            </p>

            <!-- Bloque de Contexto -->
            <div class="w-full bg-slate-50 rounded-2xl border border-zinc-100 p-1 mb-8">
                <div class="px-4 sm:px-5 py-4 bg-white rounded-[14px]">
                    
                    <!-- Usuario Autenticado -->
                    <div class="flex items-center justify-between py-3 border-b border-zinc-50">
                        <span class="text-sm font-medium text-zinc-500">Usuario autenticado</span>
                        <div class="flex items-center gap-2 sm:gap-3 text-right">
                            @php
                                $nombrePerm = trim((string) ($usuario->username ?? $usuario->nombre_usuario ?? 'U'));
                                $partesPerm = preg_split('/\s+/', $nombrePerm, -1, PREG_SPLIT_NO_EMPTY) ?: ['U'];
                                $inicialesPerm = strtoupper(mb_substr($partesPerm[0], 0, 1) . (isset($partesPerm[1]) ? mb_substr($partesPerm[1], 0, 1) : mb_substr($partesPerm[0], 1, 1)));
                            @endphp
                            <span class="hidden sm:inline-flex w-6 h-6 rounded-full shrink-0 items-center justify-center bg-marca text-[10px] font-bold text-white" aria-hidden="true">{{ $inicialesPerm !== '' ? $inicialesPerm : 'U' }}</span>
                            <span class="text-sm font-medium text-zinc-900">{{ $usuario->username ?? 'Usuario' }}</span>
                        </div>
                    </div>

                    <!-- Rol Actual -->
                    <div class="flex items-center justify-between py-3 border-b border-zinc-50">
                        <span class="text-sm font-medium text-zinc-500">Rol actual</span>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-zinc-700 text-white border border-zinc-700">
                            {{ $usuario->role ?? 'Sin rol' }}
                        </span>
                    </div>

                    <!-- Permiso Requerido (Técnico) -->
                    <div class="flex items-center justify-between py-3">
                        <span class="text-sm font-medium text-zinc-500">Permiso requerido</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-mono font-medium bg-red-600 text-white border border-red-600">
                            <span class="w-1.5 h-1.5 rounded-full bg-white shrink-0"></span> 
                            <span class="truncate max-w-30 sm:max-w-none">{{ $permisoRequerido ?? 'sin asignar' }}</span>
                        </span>
                    </div>
                    
                </div>
            </div>

            <!-- Botones de Acción Directa -->
            <div class="flex flex-col-reverse sm:flex-row items-center gap-3 w-full mt-auto">
                <a href="/inicio" class="w-full sm:w-auto px-5 py-2.5 text-sm font-semibold text-zinc-600 hover:text-zinc-900 hover:bg-zinc-50 border border-transparent hover:border-zinc-200 rounded-xl transition-[transform,background-color,border-color,color,opacity] text-center">
                    Ir al Inicio
                </a>
                <button type="button" onclick="window.history.back()" 
                class="cursor-pointer w-full sm:w-auto sm:ml-auto px-5 py-2.5 text-sm font-medium text-white bg-zinc-900 hover:bg-zinc-800 hover:-translate-y-0.5 rounded-xl transition-[transform,background-color,border-color,color,opacity] duration-200 shadow-[0_15px_30px_rgba(0,0,0,0.05)] focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2 text-center">
                    Regresar
                </button>
            </div>
        </div>
        
    </div>

</div>
@endsection
