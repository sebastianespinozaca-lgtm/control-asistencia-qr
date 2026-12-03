"""
Lector de códigos QR para el control de ingreso de personal.

Flujo:
1. Abre la webcam instalada en la entrada.
2. Detecta el código QR con OpenCV.
3. Busca al trabajador en MySQL por su código QR.
4. Calcula la tardanza según su horario y registra la hora de entrada.
5. Si el trabajador ya registró su ingreso hoy, avisa y no duplica el registro.

Ejecutar desde la raíz del proyecto:
    .\\.venv\\Scripts\\python.exe captura-qr\\main.py
"""

from __future__ import annotations

import os
import time
from datetime import date, datetime, timedelta
from pathlib import Path

import cv2
import mysql.connector
from dotenv import load_dotenv

# Carga las variables del archivo .env que está junto a este script.
load_dotenv(Path(__file__).with_name(".env"))

DB_CONFIG = {
    "host": os.getenv("DB_HOST", "127.0.0.1"),
    "port": int(os.getenv("DB_PORT", "3306")),
    "database": os.getenv("DB_NAME", "control_asistencia"),
    "user": os.getenv("DB_USER", "root"),
    "password": os.getenv("DB_PASSWORD", ""),
}

CAMARA_INDICE = int(os.getenv("CAMARA_INDICE", "0"))
PUERTA = os.getenv("PUERTA", "Principal")

# Evita registrar el mismo QR muchas veces por segundo.
SEGUNDOS_ANTES_DE_REPETIR = 5
# Tiempo que el mensaje permanece en pantalla.
SEGUNDOS_DE_MENSAJE = 3

mensaje_actual = ""
mensaje_hasta = 0.0


def conectar() -> mysql.connector.MySQLConnection:
    """Abre la conexión con MySQL."""
    return mysql.connector.connect(**DB_CONFIG)


def buscar_trabajador(conexion, codigo_qr: str):
    """Devuelve los datos del trabajador dueño del código QR (o None)."""
    consulta = """
        SELECT t.id, t.dni, t.nombres, t.apellidos,
               h.hora_entrada, h.tolerancia_minutos
        FROM trabajadores t
        LEFT JOIN horarios h ON h.id = t.horario_id
        WHERE t.codigo_qr = %s AND t.activo = 1
        LIMIT 1
    """
    with conexion.cursor(dictionary=True) as cursor:
        cursor.execute(consulta, (codigo_qr,))
        return cursor.fetchone()


def ya_registro_hoy(conexion, trabajador_id: int) -> bool:
    """Indica si el trabajador ya tiene un registro de ingreso para hoy."""
    with conexion.cursor() as cursor:
        cursor.execute(
            """
            SELECT 1
            FROM registros_asistencia
            WHERE trabajador_id = %s AND fecha = %s
            LIMIT 1
            """,
            (trabajador_id, date.today()),
        )
        return cursor.fetchone() is not None


def registrar_ingreso(
    conexion,
    trabajador_id: int,
    hora_entrada,
    minutos_tardanza: int,
) -> None:
    """Inserta el registro de ingreso del día."""
    with conexion.cursor() as cursor:
        cursor.execute(
            """
            INSERT INTO registros_asistencia
                (trabajador_id, fecha, hora_entrada, minutos_tardanza, puerta)
            VALUES (%s, %s, %s, %s, %s)
            """,
            (trabajador_id, date.today(), hora_entrada, minutos_tardanza, PUERTA),
        )
    conexion.commit()


def a_hora(valor):
    """Convierte un campo TIME de MySQL (timedelta) a datetime.time."""
    if isinstance(valor, timedelta):
        return (datetime.min + valor).time()
    if isinstance(valor, str):
        return datetime.strptime(valor, "%H:%M:%S").time()
    return valor


def calcular_tardanza(hora_entrada, hora_oficial, tolerancia_minutos: int) -> int:
    """
    Minutos de tardanza = max(0, hora_entrada - (hora_oficial + tolerancia)).
    """
    if hora_oficial is None:
        return 0

    hoy = date.today()
    limite = datetime.combine(hoy, hora_oficial) + timedelta(minutes=tolerancia_minutos)
    ingreso = datetime.combine(hoy, hora_entrada)
    minutos = int((ingreso - limite).total_seconds() // 60)

    return max(0, minutos)


def mostrar_mensaje(texto: str) -> None:
    """Muestra un mensaje temporal en la ventana de la cámara."""
    global mensaje_actual, mensaje_hasta
    mensaje_actual = sin_acentos(texto)
    mensaje_hasta = time.time() + SEGUNDOS_DE_MENSAJE


def sin_acentos(texto: str) -> str:
    """OpenCV no dibuja bien los acentos, así que los reemplazamos."""
    reemplazos = str.maketrans(
        "áéíóúÁÉÍÓÚñÑüÜ",
        "aeiouAEIOUnNuU",
    )
    return texto.translate(reemplazos)


def procesar_codigo(conexion, codigo: str) -> None:
    """Busca al trabajador y registra su ingreso si corresponde."""
    trabajador = buscar_trabajador(conexion, codigo)

    if trabajador is None:
        print(f"[AVISO] Código no registrado: {codigo}")
        mostrar_mensaje("QR no registrado")
        return

    if ya_registro_hoy(conexion, trabajador["id"]):
        nombre = f"{trabajador['nombres']} {trabajador['apellidos']}"
        print(f"[AVISO] {nombre} ya registró su ingreso hoy.")
        mostrar_mensaje("Ingreso ya registrado")
        return

    ahora = datetime.now().time().replace(microsecond=0)
    hora_oficial = a_hora(trabajador["hora_entrada"])
    tolerancia = int(trabajador["tolerancia_minutos"] or 0)
    tardanza = calcular_tardanza(ahora, hora_oficial, tolerancia)

    registrar_ingreso(conexion, trabajador["id"], ahora, tardanza)

    nombre = f"{trabajador['nombres']} {trabajador['apellidos']}"
    print(f"[OK] {nombre} | entrada {ahora} | tardanza {tardanza} min")
    mostrar_mensaje(f"{nombre}: {tardanza} min")


def dibujar_marco(frame, puntos) -> None:
    """Dibuja un rectángulo alrededor del código QR detectado."""
    if puntos is None:
        return

    puntos = puntos.astype(int)
    for i in range(len(puntos[0])):
        inicio = tuple(puntos[0][i])
        fin = tuple(puntos[0][(i + 1) % len(puntos[0])])
        cv2.line(frame, inicio, fin, (37, 99, 235), 2)


def abrir_camara() -> cv2.VideoCapture:
    """Abre la webcam y devuelve el objeto de captura."""
    camara = cv2.VideoCapture(CAMARA_INDICE, cv2.CAP_DSHOW)

    if not camara.isOpened():
        camara = cv2.VideoCapture(CAMARA_INDICE)

    return camara


def main() -> None:
    print("Conectando a MySQL...")
    try:
        conexion = conectar()
    except mysql.connector.Error as error:
        print(f"[ERROR] No se pudo conectar a MySQL: {error}")
        print("Revisa captura-qr/.env y que MySQL esté iniciado en XAMPP.")
        return

    camara = abrir_camara()
    if not camara.isOpened():
        print(f"[ERROR] No se pudo abrir la cámara {CAMARA_INDICE}.")
        conexion.close()
        return

    detector = cv2.QRCodeDetector()
    ultima_lectura: dict[str, float] = {}

    print("Lector QR iniciado. Presiona Q para salir.")

    try:
        while True:
            ok, frame = camara.read()
            if not ok:
                print("[ERROR] No se pudo leer la cámara.")
                break

            codigo, puntos, _ = detector.detectAndDecode(frame)
            dibujar_marco(frame, puntos)

            if codigo:
                ahora = time.time()
                if ahora - ultima_lectura.get(codigo, 0.0) > SEGUNDOS_ANTES_DE_REPETIR:
                    ultima_lectura[codigo] = ahora
                    try:
                        procesar_codigo(conexion, codigo)
                    except mysql.connector.Error as error:
                        print(f"[ERROR] Base de datos: {error}")
                        mostrar_mensaje("Error de base de datos")
                        try:
                            conexion.reconnect(attempts=1, delay=1)
                        except mysql.connector.Error:
                            pass

            if mensaje_actual and time.time() < mensaje_hasta:
                alto, ancho = frame.shape[:2]
                cv2.rectangle(frame, (0, alto - 44), (ancho, alto), (15, 23, 42), -1)
                cv2.putText(
                    frame,
                    mensaje_actual,
                    (12, alto - 14),
                    cv2.FONT_HERSHEY_SIMPLEX,
                    0.7,
                    (134, 239, 172),
                    2,
                )

            cv2.imshow("Control de asistencia QR", frame)

            tecla = cv2.waitKey(1) & 0xFF
            if tecla in (ord("q"), ord("Q"), 27):
                break
    finally:
        camara.release()
        cv2.destroyAllWindows()
        conexion.close()
        print("Lector QR detenido.")


if __name__ == "__main__":
    main()
