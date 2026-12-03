# Arquitectura del sistema

## Vista general

```mermaid
flowchart LR
    subgraph Entrada["Puerta de ingreso"]
        CAM["Webcam"]
    end

    subgraph Captura["Módulo de captura"]
        PY["Python + OpenCV\nlector de QR"]
    end

    subgraph Servidor["Servidor local (LAN)"]
        DB[("MySQL\ncontrol_asistencia")]
        WEB["PHP\nsistema web"]
    end

    USR["Supervisor / RRHH"]

    CAM --> PY
    PY -->|"registra ingreso"| DB
    WEB -->|"consulta reportes"| DB
    USR --> WEB
```

## Flujo de registro de ingreso

```mermaid
sequenceDiagram
    actor T as Trabajador
    participant C as Cámara + Python
    participant D as MySQL
    participant W as Sistema web

    T->>C: Muestra su código QR
    C->>D: Busca trabajador por codigo_qr
    D-->>C: Datos y horario
    alt Ya registró hoy
        C-->>C: Avisa "Ingreso ya registrado"
    else Primer ingreso del día
        C->>C: Calcula minutos de tardanza
        C->>D: INSERT en registros_asistencia
        D-->>C: OK
    end
    W->>D: Consulta vw_reporte_asistencia
    D-->>W: Registros del día
    W-->>T: Reporte visible para RRHH
```

## Decisiones de diseño

- **Un registro por trabajador y día**: la tabla `registros_asistencia` tiene una clave única `(trabajador_id, fecha)`, así se evita duplicar ingresos.
- **Tardanza calculada al registrar**: se guarda en `minutos_tardanza` para que los reportes no dependan de recalcular cada vez.
- **Código QR independiente del DNI**: el campo `codigo_qr` permite reemplazar un código perdido sin cambiar los datos del trabajador.
- **Credenciales fuera del repositorio**: la conexión se configura con archivos `.env` que no se versionan.
- **Red LAN**: el servidor PHP y MySQL quedan en el equipo central; los supervisores acceden por la IP local.
