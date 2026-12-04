# Control de Asistencia QR

Sistema de control de ingreso de personal mediante códigos QR. El proyecto combina un **lector de QR con visión artificial**, una **base de datos MySQL centralizada** y un **sistema web de reportes de asistencia**.

> **Caso Propuesto 03** — SENATI
> Programa de Formación Profesional: Ingeniería de Software con Inteligencia Artificial
> Instructor: Killer Pilco Sotomayor
> Equipo: Sebastián Espinoza (líder), Eduardo Gabriel Gamboa, Jeremy Ramírez Ugarte, Charles Huaringa Valverde y Flor Carolina Trujillo

---

## ¿Qué hace el sistema?

1. Un trabajador se acerca a la cámara de la entrada con su código QR.
2. El módulo en **Python + OpenCV** detecta y lee el código.
3. Se busca al trabajador en **MySQL** y se registra automáticamente la hora de entrada.
4. El sistema calcula los **minutos de tardanza** según el horario y la tolerancia del trabajador.
5. Los supervisores y RRHH entran al **sistema web en PHP** para consultar los reportes de asistencia.

## Tecnologías

| Parte | Tecnología |
| --- | --- |
| Lectura de QR | Python 3 + OpenCV |
| Base de datos | MySQL 8 (XAMPP) |
| Sistema web | PHP 8.2, HTML, CSS, JavaScript |
| Servidor local | Apache / PHP built-in server (red LAN) |

## Estructura del repositorio

```
control-asistencia-qr/
├── captura-qr/              # Lector de códigos QR (Python + OpenCV)
│   ├── main.py
│   ├── requirements.txt
│   └── .env.example
├── database/                # Base de datos MySQL
│   ├── schema.sql           # Creación de tablas y vista de reportes
│   └── seed.sql             # Datos de ejemplo
├── docs/                    # Documentación del caso
│   ├── Caso_Propuesto_03_Control_Asistencia_QR.pdf
│   ├── arquitectura.md
│   ├── qr-prueba/           # Códigos QR de prueba para la demo
│   └── informe/             # Informe y presentación (PDF, DOCX, PPTX)
├── web/                     # Sistema web de asistencia (PHP)
│   ├── public/              # Carpeta pública (document root)
│   │   ├── index.php        # Panel de asistencia
│   │   ├── api/registros.php
│   │   ├── api/exportar.php
│   │   └── assets/
│   │       ├── css/styles.css
│   │       └── js/app.js
│   ├── src/
│   │   ├── config.php       # Carga de variables de entorno
│   │   └── Database.php     # Conexión PDO a MySQL
│   └── .env.example
├── .gitignore
└── README.md
```

## Requisitos

- **XAMPP** con PHP 8.2 o superior y MySQL (ya instalado en el equipo).
- **Python 3.11 o superior** con una webcam conectada.
- **Git** para el control de versiones.

---

## Instalación paso a paso

### 1. Iniciar MySQL

Abre el **XAMPP Control Panel** y pulsa **Start** en `MySQL` (y en `Apache` si vas a usar phpMyAdmin).

### 2. Crear la base de datos

**Opción A — phpMyAdmin (visual):**

1. Entra a <http://localhost/phpmyadmin>.
2. Pestaña **Importar** → selecciona `database/schema.sql` → **Continuar**.
3. Repite el proceso con `database/seed.sql` para cargar los datos de ejemplo.

**Opción B — consola:**

```powershell
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source database/schema.sql"
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source database/seed.sql"
```

> La opción `--default-character-set=utf8mb4` es importante en Windows: sin ella, los acentos (á, é, í, ñ) se guardan mal.
> Por defecto, el usuario `root` de XAMPP no tiene contraseña. Si le pusiste una, agrega `-p`.

### 3. Configurar el sistema web

Copia el archivo de ejemplo y ajusta tus credenciales:

```powershell
Copy-Item web\.env.example web\.env
```

Contenido de `web\.env`:

```env
APP_NAME="Control de Asistencia QR"
APP_TIMEZONE=America/Lima
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=control_asistencia
DB_USER=root
DB_PASSWORD=
```

> `web\.env` **no se sube a GitHub** (contiene credenciales). Solo se versiona `.env.example`.

### 4. Levantar el sistema web

```powershell
C:\xampp\php\php.exe -S localhost:8000 -t web\public
```

Abre <http://localhost:8000> en el navegador.

Para que otros equipos de la **red LAN** accedan, usa la IP del servidor:

```powershell
C:\xampp\php\php.exe -S 0.0.0.0:8000 -t web\public
```

### 5. Ejecutar el lector de QR (Python)

Desde la raíz del proyecto:

```powershell
py -3 -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r captura-qr\requirements.txt
Copy-Item captura-qr\.env.example captura-qr\.env
.\.venv\Scripts\python.exe captura-qr\main.py
```

> Se recomienda llamar directamente a `.venv\Scripts\python.exe` para evitar problemas con la política de ejecución de scripts de PowerShell.

Presiona **Q** en la ventana de la cámara para salir.

Si no tienes un código QR a mano, usa los de prueba de `docs/qr-prueba/` (por ejemplo `TRB-0004.png`). Puedes abrirlos en el celular y mostrarlos a la cámara.

---

## Lógica de la tardanza

La tardanza se calcula al momento de registrar el ingreso:

```
limite      = hora_oficial + tolerancia_minutos
tardanza    = max(0, minutos entre hora_entrada y limite)
```

Ejemplo: horario de entrada **08:00**, tolerancia **10 minutos** → límite **08:10**.

| Hora de ingreso | Minutos de tardanza |
| --- | --- |
| 07:58 | 0 |
| 08:12 | 2 |
| 08:25 | 15 |

## Modelo de datos

| Tabla | Descripción |
| --- | --- |
| `areas` | Áreas de la empresa (Sistemas, RRHH, Producción, etc.). |
| `horarios` | Hora oficial de entrada y tolerancia en minutos. |
| `trabajadores` | Datos del personal, su área, horario y código QR único. |
| `registros_asistencia` | Un registro por trabajador y día, con hora y tardanza. |
| `usuarios` | Usuarios del sistema web (admin, RRHH, supervisor). |
| `vw_reporte_asistencia` | Vista que une las tablas para los reportes. |

## Endpoints del sistema web

| Método | Ruta | Descripción |
| --- | --- | --- |
| GET | `/` | Panel de asistencia del día (o de la fecha indicada). |
| GET | `/api/registros.php?fecha=YYYY-MM-DD` | Registros de asistencia en formato JSON. |
| GET | `/api/exportar.php?fecha=YYYY-MM-DD` | Descarga el reporte del día en CSV (compatible con Excel). |

Ejemplo:

```
http://localhost:8000/api/registros.php?fecha=2026-12-03
```

## Usuario de prueba

| Correo | Contraseña | Rol |
| --- | --- | --- |
| `admin@empresa.pe` | `admin123` | admin |

> Cambia esta contraseña antes de usar el sistema en producción. La tabla `usuarios` ya está lista para implementar el login.

## Flujo de trabajo con Git

Se recomienda una rama por funcionalidad:

```powershell
git checkout -b feature/lector-qr
git checkout -b feature/reportes-web
git checkout -b feature/base-datos
```

Y subir los cambios con **Pull Request** hacia `main`.

## Estado del proyecto

- [x] Estructura del repositorio
- [x] Base de datos y datos de ejemplo
- [x] Panel web de asistencia (consulta)
- [x] Lector de QR en Python
- [x] Actualización automática del panel y exportación a CSV/PDF
- [ ] Login de usuarios
- [ ] Gestión de trabajadores desde la web
- [ ] Segundo punto de captura (segunda puerta)
- [ ] Pruebas con personal real

## Documentación

- [Caso propuesto (PDF)](docs/Caso_Propuesto_03_Control_Asistencia_QR.pdf)
- [Arquitectura del sistema](docs/arquitectura.md)
- [Informe del proyecto (PDF)](docs/informe/Informe_Control_Asistencia_QR.pdf) · [versión editable (DOCX)](docs/informe/Informe_Control_Asistencia_QR.docx)
- [Presentación (PDF)](docs/informe/Presentacion_Control_Asistencia_QR.pdf) · [versión editable (PPTX)](docs/informe/Presentacion_Control_Asistencia_QR.pptx)

> La presentación incluye el guion de exposición en las notas del orador de cada diapositiva.
