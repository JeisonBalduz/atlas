# Guía de Skills instaladas en Atlas

Este documento describe qué hace y para qué sirve cada **skill** instalada en este proyecto (`.agents/skills/`) y a nivel global (`~/.agents/skills/`).

**Total:** 26 skills en el proyecto + 1 skill global = **27 skills**.

---

## 1. Diseño UI/UX, Frontend y Tailwind

| Skill | Ubicación | Qué hace y para qué sirve |
|---|---|---|
| **`frontend-design`** | Proyecto | Guía para crear diseños visuales distintivos e intencionales (estética, tipografía, jerarquía) evitando plantillas genéricas al construir o rediseñar interfaces. |
| **`ui-ux-pro-max`** | Proyecto | Inteligencia de diseño UI/UX para web, móvil y escritorio. Incluye datos locales buscables de estilos, paletas, combinaciones tipográficas, guías UX, iconos, presets GSAP y tipos de gráficos. |
| **`impeccable`** | Proyecto | Diseñar, rediseñar, auditar, pulir, simplificar o animar interfaces frontend (dashboards, formularios, landing pages, estados vacíos, accesibilidad, tokens y `DESIGN.md`). *Nota: el instalador mostró alertas de seguridad (Socket/Snyk Critical) — revísala antes de usarla.* |
| **`emil-design-eng`** | Proyecto | Filosofía de ingeniería de diseño de Emil Kowalski para pulir microinteracciones y detalles de UI (hover/press, popovers, tooltips, transiciones vs keyframes, `clip-path`, arrastre). *Nota: Snyk marcó riesgo Medium.* |
| **`web-design-guidelines`** | Proyecto | Audita y revisa código de interfaz contra las guías de buenas prácticas web (accesibilidad, UX y estándares de UI). |
| **`tailwind-design-flux`** | Proyecto (carpeta `tailwind`) | Audita, refactoriza y genera HTML/Tailwind CSS elegante, responsivo y minimalista. Detecta malas prácticas, elimina CSS innecesario y aplica la paleta de la marca. |
| **`atlas-bento-grid`** | Proyecto | Estructura vistas de dashboard usando el patrón **Bento Grid** (CSS Grid de 12 columnas) adaptado al entorno Atlas (tarjetas, métricas, gráficos). |
| **`modern-web-guidance`** | Proyecto | Buenas prácticas modernas de HTML/CSS y JS del lado del cliente: modales/popovers, dark mode, *view transitions*, *scroll-driven animations*, formularios, validación, accesibilidad y Core Web Vitals. |
| **`vercel-react-best-practices`** | Proyecto | Reglas de optimización de rendimiento para React y Next.js de Vercel Engineering (útil solo si trabajas con React/Next.js). |

---

## 2. Animaciones y Movimiento

| Skill | Ubicación | Qué hace y para qué sirve |
|---|---|---|
| **`apple-design`** | Proyecto | Principios de diseño e interacciones fluidas estilo Apple llevados a la web: animaciones *spring*, gestos drag/swipe, momentum, transiciones interrumpibles, materiales translúcidos, tipografía y *reduced-motion*. |
| **`improve-animations`** | Proyecto | Analiza el código de animaciones de un proyecto y genera una auditoría priorizada con planes de mejora (solo lectura; planifica las mejoras sin modificar el código). |
| **`animation-performance`** | Proyecto | Mantiene las animaciones fluidas dentro del presupuesto de frames (60fps): propiedades compositables en GPU, evitar bloqueo del hilo principal, uso correcto de `will-change` y diagnóstico de tirones (*jank*). |

---

## 3. Backend, Base de Datos y Arquitectura

| Skill | Ubicación | Qué hace y para qué sirve |
|---|---|---|
| **`php-pro`** | Proyecto | Buenas prácticas de PHP moderno (8.3+): tipado estricto, PHPStan nivel 9, estándares PSR, controladores, middleware, migraciones, pruebas PHPUnit/Pest, DTOs, Value Objects, inyección de dependencias y APIs REST/GraphQL. |
| **`postgres`** | Proyecto | Optimización y funciones avanzadas de PostgreSQL: análisis con `EXPLAIN`, operaciones `JSONB`, extensiones, replicación, ajuste de `VACUUM` y monitoreo de rendimiento. |
| **`eloquent-best-practices`** | Proyecto | Buenas prácticas para **Eloquent ORM** (`illuminate/database`): carga ansiosa (*eager loading*) para evitar N+1, selección mínima de columnas, manejo de relaciones y optimización de consultas. *Fuente: `iserter/laravel-claude-agents` (1.3K installs, Safe / Low Risk).* |
| **`laravel-database-optimization`** | Proyecto | Guía completa (33 reglas en 9 categorías, Laravel 13 / `illuminate/database` 13.x) para optimización de base de datos: indexado, paginación eficiente, caché, transacciones, migraciones y depuración de consultas lentas. *Fuente: `asyrafhussin/agent-skills` (1.3K installs, Safe / Low Risk).* |
| **`programador-full-stack`** | Proyecto | Actúa como ingeniero/arquitecto Full Stack senior para arquitectura de software, diagramas UML, diseño SQL, frontend, backend, DevOps/CI-CD y pruebas, aplicando **SOLID**, **DRY** y Arquitectura Limpia. |

---

## 4. Ahorro de Tokens y Contexto

| Skill | Ubicación | Qué hace y para qué sirve |
|---|---|---|
| **`token-efficiency`** | Proyecto | Buenas prácticas para reducir el consumo de tokens: lectura eficiente de archivos, ejecución de comandos y manejo compacto de salidas. |
| **`token-optimization`** | Proyecto | Catálogo de estrategias para bajar costos y ajustar el uso de contexto: medición, caching de prompts, compresión, enmascaramiento de observaciones y salidas concisas. |
| **`context-compression`** | Proyecto | Técnicas para comprimir sesiones largas, crear resúmenes estructurados y documentos de *handoff* que conserven decisiones, archivos, riesgos y próximos pasos. |

---

## 5. Negocio (INCES) y Productividad Personal

| Skill | Ubicación | Qué hace y para qué sirve |
|---|---|---|
| **`talento-humano`** | Proyecto | Gestiona flujos de RRHH del INCES: permisos, reposos médicos, cálculo de vacaciones, ingresos, liquidaciones y beneficios bajo el Contrato Colectivo. |
| **`analisis-critico`** | Proyecto | Análisis profundo y pensamiento crítico para evaluar problemas, tomar decisiones complejas y desglosar situaciones de forma rigurosa. |
| **`generar-ideas-nuevas`** | Proyecto | Convierte contenido existente en 5 conceptos creativos nuevos. |
| **`focus-my-energy`** | Proyecto | Ayuda a adaptar tu carga de trabajo a tu nivel de energía en lugar de solo al calendario. |
| **`refleja-tu-forma-de-expresarte`** | Proyecto | Refleja tu estilo de escritura a partir de lo que redactas en las aplicaciones de Workspace. |

---

## 6. Descubrimiento de Skills (Global)

| Skill | Ubicación | Qué hace y para qué sirve |
|---|---|---|
| **`find-skills`** | Global (`~/.agents/skills/`) | Ayuda a buscar e instalar nuevas skills desde el ecosistema abierto (`skills.sh`) mediante `npx skills find` y `npx skills add`. |

---

## 7. Pruebas y Automatización Web

| Skill | Ubicación | Qué hace y para qué sirve |
|---|---|---|
| **`playwright-skill`** | Proyecto | Automatización de navegador con Playwright: detecta servidores locales, escribe y ejecuta scripts de prueba reutilizables, capturas de pantalla, checks responsivos, validación UX, flujos de login y verificación de enlaces. *Fuente: `lackeyjb/playwright-skill` (Gen Safe, Socket 0 alerts, Snyk Med Risk).* |

---

## Recomendación rápida para ahorrar tokens

- Cada skill instalada suma su nombre y descripción al contexto base de cada petición. Si ves skills que no usas (por ejemplo `vercel-react-best-practices` si Atlas es PHP/Twig, o las de productividad personal), puedes eliminarlas de `.agents/skills/` para aligerar cada turno.
- Usa `/compact` cuando una conversación se vuelva larga y abre chats nuevos para tareas distintas.
