#!/bin/bash
# Script para crear y monitorear archivos CSV de CDR SMSC (Mobile Originated)
# Trabaja en conjunto con collect_mo.sh para inserción en BD

# Cargar configuración (usa variables que ya existen)
source /etc/db_cdr.conf

# Función para registrar mensajes
log_message() {
    local message="$(date '+%Y-%m-%d %H:%M:%S') - INFO [MO-CSV]: $1"
    echo "$message"
    echo "$message" >> "$log_file" 2>/dev/null || echo "No se pudo escribir en el log $log_file" >&2
}

# Función para registrar errores
log_error() {
    local message="$(date '+%Y-%m-%d %H:%M:%S') - ERROR [MO-CSV]: $1"
    echo "$message" >&2
    echo "$message" >> "$log_file" 2>/dev/null || echo "No se pudo escribir en el log $log_file" >&2
}

# Validar que la configuración está cargada
if [ -z "$csv_storage_dir" ]; then
    echo "ERROR: Variable csv_storage_dir no definida en /etc/db_cdr.conf"
    exit 1
fi

if [ -z "$log_file" ]; then
    echo "ERROR: Variable log_file no definida en /etc/db_cdr.conf"
    exit 1
fi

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

# Variables del script
current_csv_file=""
current_date_minute=""
record_count=0
api_calls=0
api_errors=0

# Archivo fuente (mismo que collect_mo.sh)
CDR_SOURCE="/usr/src/core/cdrs/mo_cdrs.tmp"

log_message "=== INICIANDO SERVICIO CDR MO CSV ==="
log_message "Archivo fuente: $CDR_SOURCE"
log_message "Directorio CSV: $csv_storage_dir"
log_message "Log file: $log_file"

# Función para extraer fecha formateada del campo 'fecha'
extract_date_minute() {
    local input_date="$1"
    # Formato de fecha: 2025/05/19 09:04:27
    # Extrae YYYYMMDDHHMM para agrupación por minuto
    echo "$input_date" | sed -E 's/^([0-9]{4})\/([0-9]{2})\/([0-9]{2}) ([0-9]{2}):([0-9]{2}):.*/\1\2\3\4\5/'
}

# Función para limpieza al salir
cleanup() {
    log_message "=== DETENIENDO SERVICIO CDR MO CSV ==="
    # Limpiar archivos temporales
    rm -f /tmp/mo_cdrs_tail.pipe
    log_message "Registros procesados total: $record_count"
    log_message "API calls realizadas: $api_calls (Errores: $api_errors)"
    exit 0
}

# Capturar señales para limpieza
trap cleanup SIGINT SIGTERM EXIT

# Verificar que el archivo fuente existe
if [ ! -f "$CDR_SOURCE" ]; then
    log_error "Archivo fuente no existe: $CDR_SOURCE"
    log_message "Esperando creación del archivo fuente..."
fi

# Crear un named pipe (FIFO) para tail
FIFO_PATH="/tmp/mo_cdrs_tail.pipe"
if [ -e "$FIFO_PATH" ]; then
    log_message "Eliminando FIFO anterior: $FIFO_PATH"
    rm -f "$FIFO_PATH"
fi

mkfifo "$FIFO_PATH"
log_message "FIFO creado: $FIFO_PATH"

# Ejecutar tail en segundo plano y redirigir a la pipe
tail -n0 -F "$CDR_SOURCE" > "$FIFO_PATH" &
tail_pid=$!
log_message "Proceso tail iniciado (PID: $tail_pid)"

log_message "=== ESPERANDO DATOS CDR MO ==="

# Leer de la pipe
# Leer de la pipe con nombres descriptivos
while IFS=, read -r date_time origin destination sender_msc bearer_code msg_ref global_red _ _; do
    # Limpiar el retorno de carro del último campo
    global_red=${global_red//$'\r'/}

    # Obtener el operador a través de la API
    api_calls=$((api_calls + 1))
    operator_id=$(curl -s -m 2 "http://172.30.1.250/routepath/v3/operator?number=$destination" 2>/dev/null)

    if ! [[ "$operator_id" =~ ^[0-9]+$ ]]; then
        if [ $((api_errors % 10)) -eq 0 ]; then
            log_error "Error en llamada API para número $destination. Respuesta: $operator_id"
        fi
        api_errors=$((api_errors + 1))
        operator_id="0"
    fi

    # Determinar red
    case $operator_id in
        20) network="entel" ;;
        21) network="claro" ;;
        22) network="movistar" ;;
        24) network="bitel" ;;
        27) network="cdy" ;;
        29) network="sdma" ;;
        *) network="unknown" ;;
    esac

    bearer="${bearer_code}:${operator_id}"

    # Extraer minuto de fecha
    date_minute=$(extract_date_minute "$date_time")
    if [ -z "$date_minute" ]; then
        log_error "No se pudo extraer fecha de: '$date_time'. Usando fecha actual."
        date_minute=$(date '+%Y%m%d%H%M')
    fi

    if [ "$date_minute" != "$current_date_minute" ]; then
        if [ -n "$current_csv_file" ] && [ -f "$current_csv_file" ]; then
            file_size=$(stat -c%s "$current_csv_file")
            record_lines=$(wc -l < "$current_csv_file")
            log_message "Archivo cerrado: $(basename "$current_csv_file") (${file_size} bytes, $((record_lines-1)) registros)"
        fi

        current_date_minute="$date_minute"
        current_csv_file="${csv_storage_dir}/cdr_smsc_${current_date_minute}.csv"

        if [ ! -f "$current_csv_file" ]; then
            echo "sms_type,date_time,origin,destination,imsi,vlr,msc,error_code,sender_msc,bearer,msg_ref,global_red,network" > "$current_csv_file"
            log_message "Archivo creado: $(basename "$current_csv_file")"
        else
            log_message "Archivo existente: $(basename "$current_csv_file")"
        fi
    fi

    echo "MO,$date_time,$origin,$destination,,,,,$sender_msc,$bearer,$msg_ref,$global_red,$network" >> "$current_csv_file"
    record_count=$((record_count + 1))

    if [ $((record_count % 100)) -eq 0 ]; then
        log_message "Procesados $record_count registros MO (API: $api_calls, Errores: $api_errors)"
    fi
done < "$FIFO_PATH"


# Si llegamos aquí, el tail se detuvo
log_error "El proceso tail se detuvo inesperadamente"
kill $tail_pid 2>/dev/null
cleanup