#!/bin/bash
# Script para crear y monitorear archivos CSV de CDR SMSC

# Cargar configuración
source /etc/db_cdr.conf

# Configuración de logging
log_file="${log_file:-/var/log/cdr-smsc-processing.log}"

# Función para registrar mensajes
log_message() {
    local message="$(date '+%Y-%m-%d %H:%M:%S') - INFO: $1"
    echo "$message"
    echo "$message" >> "$log_file" 2>/dev/null || echo "No se pudo escribir en el log $log_file" >&2
}

# Función para registrar errores
log_error() {
    local message="$(date '+%Y-%m-%d %H:%M:%S') - ERROR: $1"
    echo "$message" >&2
    echo "$message" >> "$log_file" 2>/dev/null || echo "No se pudo escribir en el log $log_file" >&2
}

# Validar y crear el directorio de almacenamiento CSV si no existe
if [ ! -d "$csv_storage_dir" ]; then
    log_message "Directorio de almacenamiento CSV no existe. Creando: $csv_storage_dir"
    mkdir -p "$csv_storage_dir"

    # Verificar si la creación fue exitosa
    if [ ! -d "$csv_storage_dir" ]; then
        log_error "No se pudo crear el directorio $csv_storage_dir"
        exit 1
    fi

    # Asegurar permisos correctos
    chmod 775 "$csv_storage_dir"
    log_message "Directorio creado correctamente con permisos 775"
fi

# Verificar y eliminar el FIFO si ya existe
FIFO_PATH="/tmp/mt_cdrs_tail.pipe"
if [ -e "$FIFO_PATH" ]; then
    log_message "FIFO ya existe. Eliminando el antiguo..."
    rm -f "$FIFO_PATH"
fi

# Variable para almacenar el archivo actual
current_csv_file=""
current_date_minute=""
file_count=0
record_count=0

log_message "Iniciando monitoreo de archivos CDR en /usr/src/core/cdrs/mt_cdrs.tmp"
log_message "Los archivos CSV se crearán en: $csv_storage_dir (un archivo por minuto)"

# Implementar monitoreo de creación de archivos
monitor_creation() {
    while true; do
        file_list=$(find "$csv_storage_dir" -name "cdr_smsc_*.csv" -type f 2>/dev/null)
        if [ -n "$file_list" ]; then
            current_count=$(echo "$file_list" | wc -l)

            if [ "$current_count" -gt "$file_count" ]; then
                log_message "¡Detectados nuevos archivos! Total actual: $current_count"
                echo "$file_list" | tail -5
                file_count=$current_count
            fi
        fi

        sleep 10
    done
}

# Iniciar monitoreo en segundo plano
monitor_creation &
monitor_pid=$!

# Función para limpieza al salir
cleanup() {
    log_message "Deteniendo monitoreo..."
    if [ -n "$monitor_pid" ]; then
        kill $monitor_pid 2>/dev/null
    fi
    if [ -n "$tail_pid" ]; then
        kill $tail_pid 2>/dev/null
    fi
    # Cerrar el archivo temporal de tail si existe
    if [ -e "$FIFO_PATH" ]; then
        rm -f "$FIFO_PATH"
    fi
    log_message "Proceso finalizado. Archivos creados: $file_count, Registros procesados: $record_count"
    exit 0
}

# Función para extraer fecha formateada del campo 'fecha'
extract_date_minute() {
    local input_date="$1"
    # Formato de fecha: 2025/05/19 09:04:27
    # Extrae YYYYMMDDHHMM para agrupación por minuto
    echo "$input_date" | sed -E 's/^([0-9]{4})\/([0-9]{2})\/([0-9]{2}) ([0-9]{2}):([0-9]{2}):.*/\1\2\3\4\5/'
}

# Capturar señales para limpieza
trap cleanup SIGINT SIGTERM EXIT

# Procesar el archivo de CDR usando un enfoque más compatible
log_message "Comenzando procesamiento de datos desde /usr/src/core/cdrs/mt_cdrs.tmp"

# Crear un named pipe (FIFO) para tail
mkfifo "$FIFO_PATH"
chmod 644 "$FIFO_PATH"

# Ejecutar tail en segundo plano y redirigir a la pipe
tail -n0 -F /usr/src/core/cdrs/mt_cdrs.tmp > "$FIFO_PATH" &
tail_pid=$!

# Verificar que el archivo fuente existe
if [ ! -f "/usr/src/core/cdrs/mt_cdrs.tmp" ]; then
    log_error "El archivo fuente /usr/src/core/cdrs/mt_cdrs.tmp no existe"
    log_message "Esperando la creación del archivo fuente..."
    # Esperar un tiempo razonable
    sleep 30
    # Verificar de nuevo
    if [ ! -f "/usr/src/core/cdrs/mt_cdrs.tmp" ]; then
        log_error "El archivo fuente sigue sin existir después de esperar. Saliendo."
        cleanup
        exit 1
    fi
fi

# Mostrar un mensaje indicando que estamos esperando datos
log_message "Esperando datos de CDR. El script está listo para procesar..."

# Leer de la pipe
while IFS=, read -r fecha a b c d e f g h; do
    # Limpiar el retorno de carro del último campo
    h=${h//$'\r'/}

    # Extraer fecha y minuto para el nombre del archivo
    date_minute=$(extract_date_minute "$fecha")

    # Si date_minute está vacío, es posible que el formato de fecha sea diferente
    if [ -z "$date_minute" ]; then
        log_error "No se pudo extraer la fecha/minuto de: '$fecha'. Usando fecha actual."
        date_minute=$(date '+%Y%m%d%H%M')
    fi

    # Verificar si necesitamos crear un nuevo archivo CSV basado en la fecha del registro
    if [ "$date_minute" != "$current_date_minute" ]; then
        if [ -n "$current_csv_file" ]; then
            # Verificar archivo anterior si existía
            if [ -f "$current_csv_file" ]; then
                file_size=$(stat -c%s "$current_csv_file")
                record_lines=$(wc -l < "$current_csv_file")
                log_message "Archivo anterior cerrado: $current_csv_file (Tamaño: $file_size bytes, Registros: $((record_lines-1)))"
            fi
        fi

        current_date_minute="$date_minute"
        current_csv_file="${csv_storage_dir}/cdr_smsc_${current_date_minute}.csv"

        # Verificar si ya existe (podríamos estar procesando datos fuera de orden)
        if [ ! -f "$current_csv_file" ]; then
            # Agregar encabezado al nuevo archivo
            echo "sms_type,date_time,origin,destination,imsi,vlr,msc,error_code,msg_ref,global_red" > "$current_csv_file"
            log_message "Creando nuevo archivo CSV: $current_csv_file (basado en fecha del registro: $fecha)"
            file_count=$((file_count + 1))
        else
            log_message "Continuando con archivo existente: $current_csv_file (basado en fecha del registro: $fecha)"
        fi
    fi

    # Escribir la línea en el archivo CSV
    echo "MT,$fecha,$a,$b,$c,$d,$e,$f,$g,$h" >> "$current_csv_file"
    record_count=$((record_count + 1))

    # Mostrar progreso cada 100 registros
    if [ $((record_count % 100)) -eq 0 ]; then
        log_message "Procesados $record_count registros, archivo actual: $(basename "$current_csv_file")"
    fi
done < "$FIFO_PATH"

# No debería llegar aquí a menos que el tail se detenga
log_error "El proceso de tail se ha detenido inesperadamente"
cleanup