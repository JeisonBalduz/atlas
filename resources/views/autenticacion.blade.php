@extends('layouts.app')

@section('titulo', 'autenticacion')

@push('styles')
    <link rel="stylesheet" href="/css/autenticacion.css">
@endpush

@section('contenido')

    <section id="vista-autenticacion" class="flex min-h-svh w-full flex-col md:flex-row">
        <!-- Columna visual institucional (Visible solo en desktop) -->
        <div class="relative hidden md:flex md:w-1/2 flex-col justify-end p-8 md:p-14 overflow-hidden">
            <img src="/assets/img/fondo.webp" fetchpriority="high" decoding="async" alt="Taller de formación técnica"
                class="absolute inset-0 h-full w-full object-cover" />

            <div class="absolute inset-0 autenticacion-overlay"></div>
        </div>

        <!-- Formulario (Flexible y adaptado a móviles, sobre fondo blanco con degradado suave de marca) -->
        <div class="flex flex-1 w-full md:w-1/2 items-center justify-center p-6 sm:p-8 md:p-12">
            <form id="form-autenticacion" class="w-full max-w-sm" novalidate>
                <!-- Cabecera del Formulario -->
                <div class="mb-6 flex flex-col items-center justify-center text-center">
                    <img src="/assets/icons/logo_atlas.svg" width="64" height="64" decoding="async" alt="Logo Atlas" class="mb-4 h-16 w-16 object-contain" />
                    <h2 data-animar-texto class="font-display text-2xl font-bold text-zinc-900 tracking-tight">
                        Inicia sesión en tu cuenta
                    </h2>
                    <p data-animar-texto class="mt-2 text-sm text-zinc-500">
                        Introduce tu usuario y contraseña a continuación para iniciar sesión
                    </p>
                </div>

                <!-- Input: Usuario -->
                @component('components.input', [
                    'label' => 'Usuario',
                    'id' => 'usuario',
                    'name' => 'usuario',
                    'leftIcon' => 'user',
                    'placeholder' => 'Usuario',
                    'maxlength' => 40,
                    'autocomplete' => 'username',
                    'required' => true,
                ])
                @endcomponent

                <!-- Input: Contraseña con su cabecera accesible -->
                <div class="mt-5 mb-1.5 flex items-center justify-between text-sm">
                    <label for="clave" class="font-medium text-zinc-900 cursor-pointer">
                        Contraseña
                    </label>
                    <a href="#"
                        class="text-zinc-500 hover:text-marca underline underline-offset-4 transition-colors duration-180">
                        ¿Olvidaste tu contraseña?
                    </a>
                </div>

                @component('components.input', [
                    'id' => 'clave',
                    'name' => 'clave',
                    'type' => 'password',
                    'leftIcon' => 'lock',
                    'rightIcon' => 'eye',
                    'placeholder' => '••••••••',
                    'maxlength' => 64,
                    'autocomplete' => 'current-password',
                    'required' => true
                ])
                @endcomponent

                <!-- Contenedor de Error Dinámico -->
                <p id="login__error" role="alert"
                    class="login__error hidden mt-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-red-800">
                </p>

                <!-- Botón de Acción Principal (Negro elegante) -->
                <button type="submit" id="btn-entrar"
                    class="mt-6 flex w-full items-center justify-center rounded-xl bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-white shadow-atlas-card transition-[transform,background-color] duration-250 ease-(--ease-atlas-tactile) hover:bg-zinc-800 hover:-translate-y-0.5 active:scale-[0.975] focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2 disabled:opacity-50 cursor-pointer">
                    Iniciar Sesión
                </button>

                <!-- Registro / Soporte -->
                <div class="mt-6 flex items-center justify-center gap-1 text-sm">
                    <span class="text-zinc-500">¿No tienes cuenta?</span>
                    <a href="#"
                        class="font-semibold text-zinc-900 underline underline-offset-4 hover:text-marca transition-colors duration-180">
                        Solicitar
                    </a>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    <script type="module" src="./js/autenticacion.js"></script>
@endpush
