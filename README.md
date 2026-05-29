# MUSELINK - Sistema de Gestión Escolar Musical

Sistema web para la gestión de estudiantes, clases, instrumentos y evaluaciones en instituciones de formación musical.

## Requisitos

- PHP 7.2+
- MySQL / MariaDB
- Extensiones: PDO, MySQLi, GD (para imágenes)

## Instalación

1. Importar `muselink.sql` en la base de datos
2. Configurar credenciales en `db.php`
3. Subir todos los archivos al servidor
4. Ingresar con usuario por defecto:
   - **Usuario:** `master`
   - **Contraseña:** (crear con `crear_master.php` o pedir al administrador)

## Estructura de la Base de Datos

### Tablas principales

| Tabla | Descripción |
|-------|------------|
| `usuarios` | Usuarios del sistema con roles y permisos JSON |
| `estudiantes` | Estudiantes con `programa` y `agrupacion` (instrumento) |
| `representantes` | Representantes (madre, padre, legal) |
| `clases` | Clases con nivel, tipo, horario y profesor |
| `inscripciones_clases` | Inscripción de estudiantes a clases |
| `evaluaciones` | Notas y evaluaciones por lapso |
| `asistencia` | Registro de asistencia a clases |
| `instrumentos` | Inventario de instrumentos |
| `asignaciones_instrumentos` | Asignación de instrumentos a estudiantes |
| `programas` | Programas académicos (Iniciación, Alma Llanera, Coral, Orquestal) |
| `catedras` | Cátedras académicas |
| `categorias_instrumentos` | Categorías para el inventario |
| `niveles` | Niveles académicos |
| `horarios` | Bloques de horario predefinidos |
| `configuracion_exportacion` | Configuración para exportar documentos |
| `logs` | Registro de actividad del sistema |
| `logs_intentos` | Registro de intentos de login |

### Campos clave en `estudiantes`

- **`programa`** — Programa académico (Iniciación, Alma Llanera, Coral, Orquestal). Se selecciona de la tabla `programas`.
- **`agrupacion`** — Instrumento musical del estudiante (Violín, Cuatro, Guitarra, etc.). Campo opcional.
- **`ci`** — Cédula de identidad del estudiante. **Campo opcional.**

## Roles y Permisos

### Roles del sistema

| Rol | Descripción |
|-----|------------|
| `super_master` | Acceso total al sistema, incluyendo `reset_sistema.php` |
| `directora` | Acceso completo a gestión académica |
| `coordinadora` | Gestión de clases y estudiantes |
| `secretaria` | Registro de estudiantes y notas |
| `control_seguimiento` | Reportes y consultas |
| `admin_bienes` | Gestión de instrumentos y asignaciones |

### Permisos disponibles

| Permiso | Descripción |
|---------|------------|
| `estudiantes_crear` | Crear nuevos estudiantes |
| `estudiantes_editar` | Editar datos de estudiantes |
| `estudiantes_retirar` | Retirar/egresar estudiantes |
| `clases_gestionar` | Gestionar clases |
| `instrumentos_asignar` | Asignar instrumentos a estudiantes |
| `instrumentos_gestionar` | Gestionar inventario de instrumentos |
| `notas_cargar` | Cargar y gestionar notas |
| `asistencia_registrar` | Registrar asistencia |
| `reportes_ver` | Ver reportes |
| `exportar_datos` | Exportar datos (PDF, Excel, CSV) |
| `usuarios_gestionar` | Gestionar usuarios del sistema |
| `mantenimiento` | Mantenimiento del sistema |

Los permisos se asignan desde `master_key.php` y se almacenan como JSON en `usuarios.permisos`.

## Archivos del Sistema

### Autenticación y Seguridad

| Archivo | Función |
|---------|---------|
| `login.php` | Inicio de sesión |
| `logout.php` | Cierre de sesión |
| `auth.php` | Funciones de autenticación, roles y permisos |
| `db.php` | Conexión a la base de datos (incluye migración automática) |
| `recuperar_password.php` | Recuperación de contraseña |
| `crear_master.php` | Crear usuario Super Master inicial |
| `master_key.php` | Panel de administración: usuarios, permisos y programas |

### Gestión de Estudiantes

| Archivo | Función |
|---------|---------|
| `registro.php` | Registro de nuevo estudiante (con programa e instrumento) |
| `edit.php` | Edición de datos del estudiante |
| `gestion_estudiantes.php` | Listado y gestión de estudiantes |
| `consultar.php` | Ficha completa del estudiante |
| `delete.php` | Eliminación de estudiantes |
| `buscar_estudiante_ajax.php` | Búsqueda AJAX de estudiantes |

### Gestión Académica

| Archivo | Función |
|---------|---------|
| `gestion_clases.php` | Gestión de clases |
| `inscribir_estudiante.php` | Inscripción de estudiantes a clases |
| `cargar_notas.php` | Carga y consulta de notas/evaluaciones |
| `asistencia_clase.php` | Registro de asistencia |

### Gestión de Instrumentos

| Archivo | Función |
|---------|---------|
| `gestion_instrumentos.php` | Inventario de instrumentos |
| `asignar_instrumento.php` | Asignación de instrumento a estudiante |
| `devolver_instrumento.php` | Devolución de instrumento |

### Reportes y Exportación

| Archivo | Función |
|---------|---------|
| `reporte_estudiantes.php` | Reporte de estudiantes por programa |
| `reporte_ejecutivo.php` | Reporte ejecutivo con estadísticas |
| `exportar_lista.php` | Exportar lista de estudiantes |
| `exportar_pdf.php` | Exportar ficha individual en PDF |
| `exportar_csv.php` | Exportar datos en CSV |
| `exportar_avanzado.php` | Exportación avanzada con filtros |
| `exportar_individual.php` | Exportar datos de un estudiante |
| `exportar_individual_excel.php` | Exportar estudiante a Excel |
| `exportar_taller.php` | Exportar reporte de taller |
| `exportar_taller_excel.php` | Exportar taller a Excel |
| `exportar_todas_clases.php` | Exportar todas las clases |

### Administración

| Archivo | Función |
|---------|---------|
| `index.php` | Panel principal con dashboard y filtros |
| `reset_sistema.php` | Mantenimiento: limpiar datos, resetear contadores |
| `ver_logs.php` | Visualización de logs del sistema |
| `config_mail.php` | Configuración de correo |
| `notificaciones_correo.php` | Envío de notificaciones |
| `upload_config.php` | Configuración de subida de archivos |
| `funciones.php` | Funciones auxiliares globales |
| `sweetalert.php` | Alertas del sistema |

### Documentación

| Archivo | Función |
|---------|---------|
| `muselink.sql` | Esquema completo de la base de datos |
| `README.md` | Este archivo |

## Migración Automática

`db.php` ejecuta una migración automática al iniciar sesión:

1. Si la columna `programa` no existe en `estudiantes`, la crea
2. Mapea valores antiguos de `agrupacion` a `programa` según el tipo de instrumento:

| Valor en `agrupacion` (antes) | `programa` (nuevo) |
|------------------------------|-------------------|
| `Iniciacion 4/5/6 años` | Iniciación |
| `Coro Infantil`, `Coral` | Coral |
| `Violín`, `Viola`, `Flauta...`, `Piano`, etc. | Orquestal |
| `Cuatro`, `Guitarra`, `Arpa`, `Maraca`, etc. | Alma Llanera |

## Programas Académicos

Los programas se gestionan desde `master_key.php` en la sección "Programas". Por defecto:

- **Iniciación** — Formación inicial (4-6 años)
- **Alma Llanera** — Música tradicional venezolana
- **Coral** — Canto coral
- **Orquestal** — Instrumentos de orquesta

Se pueden agregar, editar o eliminar programas desde el panel de administración.

## Mantenimiento

`reset_sistema.php` permite:

### Acciones globales
- **Limpiar Todo** — Elimina datos de todas las tablas (conserva usuarios)
- **Reset Completo** — Limpia todo + restaura datos base (programas, catedras, etc.)
- **Reset Contadores** — Reinicia AUTO_INCREMENT de todas las tablas
- **Solo Activos** — Elimina estudiantes inactivos/retirados/egresados

### Acciones por módulo
- **Limpiar Logs** — Elimina registros de actividad
- **Reset Programas** — Restaura los 4 programas por defecto
- **Reset Clases** — Elimina clases, inscripciones y asistencia
- **Reset Instrumentos** — Elimina instrumentos y asignaciones
- **Limpiar Devueltos** — Elimina asignaciones devueltas y libera instrumentos

## Desarrollo

### Convenciones de código

- PHP sin etiquetas de cierre `?>` al final
- HTML con Bootstrap 5 + Font Awesome 6
- Las consultas SQL usan PDO con prepared statements
- Los permisos se verifican con `requerirPermiso('permiso')` o `tienePermiso('permiso')`
- Los logs se registran con `registrarLog($pdo, $accion, $tabla, $registro_id)`
- Los mensajes al usuario usan SweetAlert2

### Notas sobre columnas

- `programa` = categoría académica (Iniciación, Orquestal, etc.)
- `agrupacion` = instrumento musical específico (Violín, Cuatro, etc.)
