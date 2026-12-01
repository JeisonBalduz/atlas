8954350
# Matriz de Reglas de Elegibilidad de Beneficios — Contrato Colectivo INCES (Atlas V3)

Este documento define las **características exactas, rangos de edad, estatus laborales, parentescos, estado civil, nivel académico, antigüedad, discapacidad y recaudos documentales** requeridos para optar a cada uno de los **37 beneficios** registrados en la tabla `tipo_beneficios` de PostgreSQL, conforme a la **Convención Colectiva INCES**.

---

## 1. Catálogos Reales de Base de Datos (Referencia para Validaciones)

| Tabla BD | Valores Reales Registrados (`id` → nombre) |
|---|---|
| `empleados.estatus_actual` | `1` Activo en nómina · `2` Documentos pendientes · `3` Sin contratar · `0` Inactivo / Egresado |
| `estatus` (`estatus_id`) | `1` Contratado · `2` Cooperativa *(inactivo)* · `3` Pendiente · `4` Empleado · `5` Estudiante · `6` **Jubilado** · `7` Maestro *(inactivo)* · `8` Obrero · `9` Pasante · `10` Tributo · `11` Vigilancia · `12` Contratado *(inactivo)* |
| `estado_civil` (`estado_civil_id`) | `1` Soltero · `2` **Casado** · `3` Divorciado · `4` Viudo · `5` **Estado de derecho (Unión Estable de Hecho)** · `6` N/A |
| `tipo_parentesco` (`parentesco_id`) | `1` **Madre** · `2` **Padre** · `3` **Hijo** · `4` **Hija** · `5` **Hermano** · `6` **Cónyuge** |
| `nivel_academicos` (`nivel_academico_id` / `jerarquia`) | `1` Primaria (`1`) · `2` Secundaria (`2`) · `3` Técnico Medio (`3`) · `4` **TSU** (`4`) · `5` **Licenciatura** (`5`) · `6` **Ingeniería** (`6`) · `7` **Especialización** (`7`) · `8` **Maestría** (`8`) · `9` **Doctorado** (`9`) · `10` **Postdoctorado** (`10`) |
| `detalle_discapacidad` | Presencia de registro vinculado a `persona_id` (carnet CONAPDIS / INPSASEL). **Exime el límite de edad en hijos/hijas y habilita Cl. 49.** |

> **Regla general de estatus activo:** Para beneficios de personal activo se exige `empleados.estatus_actual = 1` y un `estatus` laboral activo (`Empleado`, `Obrero`, `Contratado`, `Maestro`, `Tributo`, `Vigilancia`). Para beneficios de jubilados/pensionados se valida que el texto normalizado de `estatus` contenga `jubilado` o `pensionado` (actualmente `estatus_id = 6`).

---

## 2. Resumen Rápido por Edad y Parentesco (Familiares)

| Rango de Edad / Condición del Familiar | Parentescos Válidos (`parentesco_id`) | Beneficios a los que Opta (`tpbeneficio_id`) |
|---|---|---|
| **Recién nacido / Adopción** (≤ 1 año o por evento de nacimiento/adopción) | Hijo (`3`), Hija (`4`) | **#24** Nacimiento y Adopción (Cl. 46) |
| **≤ 6 años** (0 a 6 años inclusive) | Hijo (`3`), Hija (`4`) | **#25** Educación Inicial / Preescolar (Cl. 47) · **#26** Prima por Hijos e Hijas (Cl. 48) |
| **≤ 12 años** (0 a 12 años inclusive) | Hijo (`3`), Hija (`4`) | **#30** Juguetes y Día del Niño (Cl. 52) · **#32** Actividades / Fiesta de Fin de Año (Cl. 54 — *mixto*) |
| **3 a 15 años** (inclusive) | Hijo (`3`), Hija (`4`) | **#31** Plan Vacacional (Cl. 53) |
| **≤ 25 años** (estudiantes) | Hijo (`3`), Hija (`4`) | **#28** Útiles Escolares (Cl. 50) · **#29** Becas de Estudio (Cl. 51) · **#20** Tratamientos Correctivos (Cl. 40 — *mixto*) |
| **≤ 27 años** | Hijo (`3`), Hija (`4`) | **#21** HCM, Vida, Accidentes y Funerarios (Cl. 41 — *mixto*) |
| **Sin límite de edad** (Cónyuge y Padres) | Madre (`1`), Padre (`2`), Cónyuge (`6`) | **#19** Servicio Médico Primario (Cl. 39) · **#20** Tratamientos Correctivos (Cl. 40) · **#21** HCM y Funerarios (Cl. 41) |
| **Sin límite de edad CON DISCAPACIDAD** (`detalle_discapacidad` / CONAPDIS) | Hijo (`3`), Hija (`4`), y Hermano (`5`) dependiente en Cl. 49 | **#27** Ayuda por Discapacidad / Diversidad Funcional (Cl. 49) · **#20** Tratamientos Correctivos (Cl. 40) · **#21** HCM y Funerarios (Cl. 41) · **#19** Servicio Médico Primario (Cl. 39) |

---

## 3. Categoría A — Beneficios MIXTOS (`ambito = 'ambos'`)

Aplican tanto al **Empleado Titular** como a sus **Familiares**, pero cada uno se evalúa con sus propias reglas.

| ID BD | Beneficio (`tipo_beneficios`) | Cláusula | Requisitos del Empleado (Titular) | Requisitos del Familiar | Periodicidad / Tope Anual | Documentos (`tpdocumentos_id`) |
|---:|---|---|---|---|---|---|
| **19** | Servicio Médico Primario Preventivo y Primeros Auxilios *(incluye Traslado de Emergencia Cl. 60)* | Cl. 39 y Cl. 60 | Activos, contratados, maestros, obreros, jubilados y pensionados. Sin límite de edad. | Cónyuge (`6`), Madre (`1`), Padre (`2`), Hijo (`3`), Hija (`4`). Sin límite de edad. | Por consulta / evento (`max_anio: 0`) | Ninguno |
| **20** | Ayudas Especiales para Tratamientos Correctivos (Lentes, Prótesis, Odontología y Botas Ortopédicas) | Cl. 40 | Activos, contratados, jubilados y pensionados. Sin límite de edad. | Cónyuge (`6`), Madre (`1`) y Padre (`2`) **sin límite de edad**; Hijo (`3`) e Hija (`4`) **≤ 25 años**; Hijo/Hija **con discapacidad certificada sin límite de edad**. | Por prescripción / hasta 4 al año (`max_anio: 4`) | `11` Informe Médico |
| **21** | Plan de Asistencia Médica (HCM, Póliza de Vida, Accidentes y Servicios Funerarios) | Cl. 41 | Titular sin límite de edad: activos, contratados, maestros, obreros, jubilados y pensionados. | Cónyuge (`6`), Madre (`1`) y Padre (`2`) **sin límite de edad**; Hijo (`3`) e Hija (`4`) **≤ 27 años**; Hijo/Hija **con discapacidad certificada (CONAPDIS) sin límite de edad**. | Por evento médico / año-póliza (`max_anio: 0`) | `11` Informe Médico o `22` Acta de Defunción |
| **32** | Actividades de Fin de Año (Fiesta Navideña y Recreacional) | Cl. 54 | Activos, contratados, maestros activos, obreros, jubilados y pensionados. | Exclusivamente Hijo (`3`) e Hija (`4`) con **edad ≤ 12 años** (actividad recreacional infantil). | Anual (`max_anio: 1`) | Ninguno |

---

## 4. Categoría B — Beneficios EXCLUSIVOS del Empleado (`ambito = 'empleado'`)

Solo pueden ser otorgados al **Empleado Titular** (nunca a familiares).

| ID BD | Beneficio (`tipo_beneficios`) | Cláusula | Estatus Requerido | Edad / Antigüedad / Condición Adicional | Periodicidad / Tope Anual | Documentos (`tpdocumentos_id`) |
|---:|---|---|---|---|---|---|
| **1** | Asignación de Uniformes y Dotación de Trabajo | Cl. 11 | Activo (`estatus_actual = 1`) | Según cargo y área operativa/administrativa asignada. | Hasta 3 entregas/año (`max_anio: 3`) | Ninguno |
| **2** | Gastos de Movilización Local | Cl. 12 | Activo (`estatus_actual = 1`) | Personal activo con labores fuera de sede natural. | Por evento / mensual (`max_anio: 0`) | Ninguno |
| **3** | Viáticos y Asignaciones de Viaje | Cl. 13 | Activo (`estatus_actual = 1`) | Personal activo en comisión de viaje autorizada. | Por comisión (`max_anio: 0`) | Ninguno |
| **4** | Permisos Remunerados (Estudios, Médicos, Personales y Familiares) | Cl. 14 | Activo (`estatus_actual = 1`) | Según causal justificada (máx. 3 permisos/mes según protocolo RRHH). | Por evento (`max_anio: 0`) | Ninguno |
| **5** | Prima de Profesionalización | Cl. 24 | Activo (`estatus_actual = 1`) | **Nivel académico acreditado** con `jerarquia >= 4`: TSU (`4`), Licenciatura (`5`), Ingeniería (`6`), Especialización (`7`), Maestría (`8`), Doctorado (`9`) o Postdoctorado (`10`). | Por nivel acreditado (`max_anio: 2`) | `8` Título TSU/Univ. o `9` Postgrado |
| **6** | Prima por Antigüedad | Cl. 25 | Activo (`estatus_actual = 1`) | **Antigüedad ≥ 1 año** de servicio continuo (calculada desde `detalle_ingreso.fecha_ingreso`). | Mensual (`max_anio: 12`) | Ninguno |
| **7** | Evaluación de Desempeño y Eficiencia | Cl. 26 | Activo (`estatus_actual = 1`) | Personal activo evaluado en el período semestral. | Semestral (`max_anio: 2`) | Ninguno |
| **8** | Bono de Producción y Recaudación | Cl. 27 | Activo (`estatus_actual = 1`) | Personal activo en nómina. | Anual (`max_anio: 1`) | Ninguno |
| **9** | Compensación por Sustitución | Cl. 28 | Activo (`estatus_actual = 1`) | Personal activo que cubre suplencia/sustitución de cargo superior. | Mensual (`max_anio: 12`) | Ninguno |
| **10** | Vacaciones Colectivas y Bono Vacacional | Cl. 29 | Activo (`estatus_actual = 1`) | Antigüedad ≥ 1 año (o proporcional en colectivas). | Anual (`max_anio: 1`) | Ninguno |
| **11** | Bonificación de Fin de Año | Cl. 30 | Activo, Jubilado o Pensionado | Personal activo en nómina, jubilado o pensionado. | Anual (`max_anio: 1`) | Ninguno |
| **12** | Prestaciones Sociales e Intereses | Cl. 31 | Activo (`estatus_actual = 1`) | Personal activo conforme a LOTTT. | Trimestral / Anual (`max_anio: 4`) | Ninguno |
| **13** | Beneficio de Alimentación (Tickets / Carga Electrónica) y Complemento | Cl. 32 | Activo (`estatus_actual = 1`) | Personal activo en nómina. | Mensual (`max_anio: 12`) | Ninguno |
| **14** | Servicio de Comedores | Cl. 33 | Activo, Jubilado o Pensionado | Acceso institucional (denegado si está de reposo o vacaciones activas). | Mensual (`max_anio: 12`) | Ninguno |
| **15** | Aporte de Caja de Ahorros e Incentivo al Ahorro | Cl. 34–35 | Activo, Jubilado o Pensionado | **Antigüedad ≥ 3 meses** para Incentivo al Ahorro (Cl. 35) y constancia de afiliación. | Mensual / Anual (`max_anio: 12`) | `13` Constancia Caja de Ahorros |
| **16** | Bonificación por Años de Servicio (Quinquenios) | Cl. 36 | Activo (`estatus_actual = 1`) | **Antigüedad ≥ 5 años** (múltiplos de 5 años: 5, 10, 15, 20, 25... años de servicio). | Quinquenal (`max_anio: 1`) | Ninguno |
| **17** | Ayuda para Mantenimiento de Vehículos y Motos | Cl. 37 | Activo (`estatus_actual = 1`) | Personal motorizado o con vehículo asignado a labores. | Mensual / evento (`max_anio: 12`) | `16` Comprobante de solicitud |
| **18** | Plan Socialista de Ayuda y Solidaridad en Vivienda y Hábitat | Cl. 38 | Activo (`estatus_actual = 1`) | Personal activo con solicitud habitacional. | Por solicitud (`max_anio: 2`) | `16` Comprobante de solicitud |
| **22** | Juegos Deportivos y Eventos de Recreación | Cl. 43–44 | Activo, Jubilado o Pensionado | Personal activo, jubilado o pensionado participante. | Anual / evento (`max_anio: 4`) | Ninguno |
| **23** | Ayuda por Matrimonio o Unión Estable de Hecho | Cl. 45 | Activo (`estatus_actual = 1`) | **Estado civil obligatorio:** `Casado` (`estado_civil_id = 2`) o `Estado de derecho / Unión Estable de Hecho` (`estado_civil_id = 5`). | Por evento nupcial (`max_anio: 1`) | `4` Acta de Matrimonio o `5` Unión Estable |
| **33** | Suministro de Leche por Exposición a Sustancias Nocivas | Cl. 59 | Activo (`estatus_actual = 1`) | Personal activo en áreas de riesgo, talleres, mantenimiento o exposición a sustancias tóxicas (evaluado por cargo/departamento o elegibilidad técnica). | Mensual (`max_anio: 12`) | Ninguno |
| **34** | Plan Integral de Formación, Autoformación y Mejoramiento Técnico-Profesional | Cl. 63 | Activo (`estatus_actual = 1`) | Personal activo en formación técnica/profesional. | Semestral (`max_anio: 6`) | Ninguno |
| **35** | Contribución para Adquisición de Textos y Útiles Escolares del Trabajador | Cl. 67 | Activo (`estatus_actual = 1`) | Personal activo cursando estudios en cualquier nivel (acreditado con constancia/horario). | Por período escolar (`max_anio: 3`) | `6` Constancia de Estudio y `7` Horario |
| **36** | Beca o Contribución Social para Estudios de Pregrado y Postgrado | Cl. 68 | Activo (`estatus_actual = 1`) | Personal activo cursando estudios universitarios (pregrado o postgrado). | Mensual (`max_anio: 12`) | `6` Constancia de Estudio y `7` Horario |
| **37** | Bono Familiar, Medicinas y Plan de Esparcimiento para Jubilados y Pensionados | Cl. 87–89 | **Exclusivo Jubilado / Pensionado** (`estatus_id = 6` o estatus que contenga `jubilado`/`pensionado`) | No aplica a personal activo regular ni a familiares directos. | Mensual / Anual (`max_anio: 12`) | Ninguno |

---

## 5. Categoría C — Beneficios EXCLUSIVOS de Familiares (`ambito = 'familiar'`)

Solo pueden ser otorgados a **Familiares registrados** en la tabla `familiares` (nunca al titular directamente).

| ID BD | Beneficio (`tipo_beneficios`) | Cláusula | Parentescos Permitidos (`parentesco_id`) | Edad Exacta Requerida | Excepción / Condición de Discapacidad | Periodicidad / Tope Anual | Documentos (`tpdocumentos_id`) |
|---:|---|---|---|---|---|---|---|
| **24** | Ayuda por Nacimiento y Adopción | Cl. 46 | Hijo (`3`), Hija (`4`) | **Recién nacido o recién adoptado** (referencia automatizada: edad ≤ 1 año, o acreditación por sentencia de adopción). | N/A | Por cada hijo nacido/adoptado (`max_anio: 4`) | `3` Partida de Nacimiento o `14` Sentencia Adopción |
| **25** | Centro de Educación Inicial y Preescolar / Subsidio de Matrícula y Mensualidad | Cl. 47 | Hijo (`3`), Hija (`4`) | **0 a 6 años inclusive** (`edad <= 6`). | N/A | Matrícula + 12 mensualidades (`max_anio: 13`) | `6` Constancia Inscripción y `3` Partida Nacimiento |
| **26** | Prima por Hijos e Hijas | Cl. 48 | Hijo (`3`), Hija (`4`) | **0 a 6 años inclusive** (`edad <= 6`). | N/A | Mensual (`max_anio: 12`) | `3` Partida de Nacimiento |
| **27** | Ayuda a Hijos e Hijas con Discapacidad o Diversidad Funcional | Cl. 49 | Hijo (`3`), Hija (`4`), Hermano (`5`) dependiente | **Sin límite de edad**. | **OBLIGATORIO** tener discapacidad certificada en `detalle_discapacidad` (CONAPDIS). Para Hermano (`5`) exige sentencia judicial de dependencia (`14`). | Mensual (`max_anio: 12`) | `10` Certificación CONAPDIS (`14` si es hermano) |
| **28** | Ayuda para Útiles Escolares | Cl. 50 | Hijo (`3`), Hija (`4`) | **≤ 25 años** (`edad >= 3 && edad <= 25`, diferenciando tramo escolar Primaria/Media ≤ 17 y Universitario 18–25 en la descripción). | Si tiene discapacidad estudiando, se valida con constancia. | Anual por inicio escolar (`max_anio: 1`) | `6` Comprobante de Inscripción |
| **29** | Becas de Estudio para Hijos e Hijas | Cl. 51 | Hijo (`3`), Hija (`4`) | **≤ 25 años** (`edad >= 5 && edad <= 25`, niveles Primaria, Media y Universitaria). | Exige constancia de estudio vigente. | Mensual (`max_anio: 12`) | `6` Constancia de Estudio |
| **30** | Ayuda para Juguetes y Día del Niño | Cl. 52 | Hijo (`3`), Hija (`4`) | **0 a 12 años inclusive** (`edad <= 12`). | N/A | Hasta 2 entregas/año: Julio y Noviembre (`max_anio: 2`) | Ninguno |
| **31** | Plan Vacacional para Hijos e Hijas | Cl. 53 | Hijo (`3`), Hija (`4`) | **3 a 15 años inclusive** (`edad >= 3 && edad <= 15`). | N/A | Anual en vacaciones escolares (`max_anio: 1`) | Ninguno |

---

## 6. Reglas de Evaluación Automática en el Motor (`ElegibilidadBeneficiosService`)

1. **Cálculo de edad exacta:** Se calcula en años cumplidos desde `personas.fecha_nacimiento` respecto a la fecha actual (`DateTimeImmutable::diff()`). Si `fecha_nacimiento` es nula, los beneficios con restricción de edad se marcan como no elegibles por dato incompleto.
2. **Cálculo de antigüedad:** Se obtiene la fecha de ingreso más antigua del empleado en `detalle_movimiento` + `detalle_ingreso.fecha_ingreso`. Permite calcular años cumplidos (`>= 1` para Cl. 25, `>= 5` para Cl. 36) y meses cumplidos (`>= 3` para Cl. 35 Incentivo al Ahorro).
3. **Detección de discapacidad certificada:** Un registro en `detalle_discapacidad` para el `persona_id` del familiar habilita automáticamente:
   - Elegibilidad directa para **#27 (Cl. 49)**.
   - Exención total del límite de edad para **#20 (Cl. 40 — Tratamientos Correctivos)** y **#21 (Cl. 41 — HCM y Funerarios)** en hijos e hijas.
4. **Cruce con beneficios ya asignados:** Para cada beneficio elegible (tanto del empleado titular como de cada familiar), el motor cruza contra `detalle_beneficio` del año vigente e indica:
   - `ya_asignado` (`true`/`false`),
   - `estatus_asignacion` (`Aprobado`, `Pendiente`, `Negado` o `null`),
   - `motivo_elegibilidad` (explicación breve legible en español, ej. *"Hijo de 8 años (≤ 12 años — Cl. 54)"*, *"Titular Activo con nivel Licenciatura — Cl. 24"*, *"Titular Casado — Cl. 45"*).
