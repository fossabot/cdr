#!/bin/bash

#########################################################################
# Script: CDR Sync
# Descripción: Sincroniza archivos CDR desde servidores PGW a sistema local
#
# El script sincroniza archivos CDR de los últimos 2 días (hoy y ayer)
# siguiendo la estructura de directorios yyyy/mm/dd. Los archivos se
# descargan primero a un directorio temporal y luego se copian a su
# ubicación final.
#
# Frecuencia de ejecución: cada 2 minutos (frecuencia de creación de CDRs)
#########################################################################

# Configuración básica
#-------------------------------------------------------------------------
# Nombres de archivos y directorios para el daemon
DAEMON_NAME="cdr-sync"
LOG_DIR="/home/usrdolphin/apps/cdr/data/logs"
LOG_FILE="$LOG_DIR/cdr_sync.log"
ZABBIX_LOG="$LOG_DIR/zabbix_sync_metrics.log"
PID_FILE="/home/usrdolphin/.run/$DAEMON_NAME.pid"

# Directorios CDR
#-------------------------------------------------------------------------
# TMPDIR: Directorio temporal donde se descargan inicialmente los archivos
# FINAL_DIR: Directorio final donde se copian los archivos
# ATHONETDIR: Directorio para archivos pequeños (< 100 bytes)
TMPDIR="/usr/local/DATA/CDR/TMP"
FINAL_DIR="/usr/local/DATA/CDR"
PGW1="172.26.0.201"
PGW2="172.26.0.202"
ATHONETDIR="/home/usrdolphin/ATHONET"

#-------------------------------------------------------------------------
# Función: log
# Descripción: Registra mensajes en el archivo de log con timestamp
#-------------------------------------------------------------------------
log() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" >> "$LOG_FILE"
}

# Función para métricas Zabbix
zabbix_log() {
    local timestamp=$(date +%s)
    local metric_name=$1
    local metric_value=$2
    local pgw=${3:-"all"}  # Si no se especifica PGW, usar "all"

    case "$metric_name" in
        "sync_start")
            # Marca el inicio de una sincronización
            echo "$timestamp cdr.sync.running[$pgw] 1" >> "${ZABBIX_LOG}"
            ;;
        "sync_end")
            # Marca el fin de una sincronización
            echo "$timestamp cdr.sync.running[$pgw] 0" >> "${ZABBIX_LOG}"
            echo "$timestamp cdr.sync.duration[$pgw] $metric_value" >> "${ZABBIX_LOG}"
            ;;
        "files_processed")
            # Número de archivos procesados
            echo "$timestamp cdr.files.processed[$pgw] $metric_value" >> "${ZABBIX_LOG}"
            ;;
        "files_error")
            # Número de errores en procesamiento de archivos
            echo "$timestamp cdr.files.errors[$pgw] $metric_value" >> "${ZABBIX_LOG}"
            ;;
        "small_files")
            # Archivos pequeños encontrados (< 100 bytes)
            echo "$timestamp cdr.files.small[$pgw] $metric_value" >> "${ZABBIX_LOG}"
            ;;
        "copy_success")
            # Archivos copiados exitosamente
            echo "$timestamp cdr.files.copy.success[$pgw] $metric_value" >> "${ZABBIX_LOG}"
            ;;
        "copy_failed")
            # Archivos que fallaron al copiarse
            echo "$timestamp cdr.files.copy.failed[$pgw] $metric_value" >> "${ZABBIX_LOG}"
            ;;
        "disk_usage")
            # Uso de disco en el directorio final
            echo "$timestamp cdr.storage.usage[$pgw] $metric_value" >> "${ZABBIX_LOG}"
            ;;
        *)
            log "ERROR: Métrica desconocida para Zabbix: $metric_name"
            return 1
            ;;
    esac

    sync
    return 0
}


#-------------------------------------------------------------------------
# Creación inicial de directorios necesarios
#-------------------------------------------------------------------------
for dir in "$LOG_DIR" "$TMPDIR" "$FINAL_DIR" "/home/usrdolphin/.run"; do
    if [ ! -d "$dir" ]; then
        mkdir -p "$dir"
        chmod 775 "$dir"
    fi
done

#-------------------------------------------------------------------------
# Funciones de manejo de PID
#-------------------------------------------------------------------------
# Crea el archivo PID
create_pid() {
    echo $$ > "$PID_FILE"
}

cleanup() {
    log "Señal de terminación recibida"
    remove_pid
    exit 0
}

# Elimina el archivo PID
remove_pid() {
    rm -f "$PID_FILE"
}

# Verifica si el proceso ya está en ejecución
check_pid() {
    if [ -f "$PID_FILE" ]; then
        local OLDPID=$(cat "$PID_FILE")
        if kill -0 "$OLDPID" 2>/dev/null; then
            echo "El proceso ya está en ejecución (PID: $OLDPID)"
            return 1
        else
            remove_pid
        fi
    fi
    return 0
}

#-------------------------------------------------------------------------
# Función: get_date_paths
# Descripción: Obtiene las rutas de directorios para hoy y ayer
# Retorna: String con las rutas en formato "yyyy/mm/dd"
#-------------------------------------------------------------------------
get_date_paths() {
    local tomorrow_path=$(date -d "tomorrow" +'%Y/%m/%d')
    local today_path=$(date +'%Y/%m/%d')
    local yesterday_path=$(date -d "yesterday" +'%Y/%m/%d')
    echo "$tomorrow_path $today_path $yesterday_path"
}

#-------------------------------------------------------------------------
# Función: create_date_dirs
# Descripción: Crea la estructura de directorios necesaria para un PGW
# Parámetros:
#   $1 - Nombre del PGW
#-------------------------------------------------------------------------
create_date_dirs() {
    local pgw=$1
    read -r tomorrow_path today_path yesterday_path <<< "$(get_date_paths)"

    # Crear directorios en la zona de descarga temporal
    mkdir -p "$TMPDIR/$pgw/$tomorrow_path"
    mkdir -p "$TMPDIR/$pgw/$today_path"
    mkdir -p "$TMPDIR/$pgw/$yesterday_path"

    # Crear directorio para el PGW
    mkdir -p "$FINAL_DIR/$pgw"

    chmod -R 775 "$TMPDIR/$pgw"
    chmod -R 775 "$FINAL_DIR/$pgw"
}

#-------------------------------------------------------------------------
# Función: copy_to_final
# Descripción: Copia archivos del directorio temporal al final
# Parámetros:
#   $1 - Nombre del PGW
#   $2 - Ruta de fecha (yyyy/mm/dd)
# Retorna: 0 si éxito, 1 si error
#-------------------------------------------------------------------------

copy_to_final() {
    local pgw=$1
    local date_path=$2
    local source_dir="$TMPDIR/$pgw/$date_path"
    local target_dir="$FINAL_DIR/$pgw"
    local copied_count=0
    local error_count=0
    local old_umask=$(umask)  # Guardar el umask actual

    log "Copiando archivos de $source_dir a $target_dir"

    if [ ! -d "$source_dir" ]; then
        log "ERROR: Directorio fuente no existe: $source_dir"
        return 1
    fi

    mkdir -p "$target_dir"

    # Establecer umask para asegurar que los archivos nuevos tengan permisos 644
    umask 022

    # Procesar cada archivo .cdr
    while IFS= read -r file; do
        local filename=$(basename "$file")

        # Omitir archivos que ya existen
        if [ -f "$target_dir/$filename" ]; then
            continue
        fi

        # Manejar archivos pequeños (< 100 bytes)
        local file_size=$(stat -c%s "$file")
        if [ "$file_size" -lt 100 ]; then
            if cp "$file" "$ATHONETDIR/"; then
                log "Archivo pequeño copiado a ATHONET: $filename"
            else
                log "ERROR: Fallo al copiar archivo pequeño a ATHONET: $filename"
                ((error_count++))
            fi
            continue
        fi

        # Copiar archivo normal
        if cp "$file" "$target_dir/"; then
            ((copied_count++))
        else
            log "ERROR: Fallo al copiar archivo: $filename"
            ((error_count++))
        fi
    done < <(find "$source_dir" -type f -name "*.cdr" 2>/dev/null)

    # Restaurar el umask original
    umask $old_umask

    log "Copiados $copied_count archivos a $target_dir (Errores: $error_count)"
    zabbix_log "files_processed" "$((copied_count + error_count))" "$pgw"
    zabbix_log "copy_success" "$copied_count" "$pgw"
    zabbix_log "copy_failed" "$error_count" "$pgw"
    return $((error_count > 0))
}


# Función para verificar si un directorio existe en el FTP
check_ftp_directory() {
    local ip=$1
    local path=$2

    # Intentar listar el directorio silenciosamente
    if lftp -u bxinterface,nRaFwuRTaT4t "ftp://$ip" -e "ls /bx/$path > /dev/null 2>&1; bye" 2>/dev/null; then
        return 0  # Directorio existe
    else
        return 1  # Directorio no existe
    fi
}

#-------------------------------------------------------------------------
# Función: fetch_files
# Descripción: Descarga archivos CDR vía FTP y los procesa
# Parámetros:
#   $1 - Nombre del PGW
#   $2 - Dirección IP del PGW
# Retorna: 0 si éxito, 1 si error
#-------------------------------------------------------------------------
fetch_files() {
    local pgw=$1
    local ip=$2
    local success=true

    log "=== Iniciando sincronización de $pgw [$ip] ==="

    read -r tomorrow_path today_path yesterday_path <<< "$(get_date_paths)"
    create_date_dirs "$pgw"


    # Configuración LFTP
    cat > ~/.lftprc << EOF
set ssl:verify-certificate no
set ftp:ssl-force true
set ftp:ssl-protect-data true
set net:timeout 30
set net:max-retries 3
EOF

  # Sincronizar archivos de ayer
  log "Sincronizando carpeta de ayer: $yesterday_path"
  if ! lftp -u bxinterface,nRaFwuRTaT4t "ftp://$ip" -e "
     cd /bx/$yesterday_path;
     lcd $TMPDIR/$pgw/$yesterday_path;
     mirror -n --parallel=3 --include-glob '*.cdr';
     bye"; then
     log "ERROR: Fallo en sincronización de carpeta anterior para $pgw [$ip]"
     success=false
  fi

  copy_to_final "$pgw" "$yesterday_path" || success=false
  log "Sincronizando carpeta de hoy: [$pgw] $today_path"
  if ! lftp -u bxinterface,nRaFwuRTaT4t "ftp://$ip" -e "
     cd /bx/$today_path;
     lcd $TMPDIR/$pgw/$today_path;
     mirror -n --parallel=3 --include-glob '*.cdr';
     bye"; then
     log "ERROR: Fallo en sincronización de carpeta actual para $pgw [$ip]"
     success=false
  fi

  copy_to_final "$pgw" "$today_path" || success=false

 if check_ftp_directory "$ip" "$tomorrow_path"; then
     log "Sincronizando carpeta de mañana: [$pgw] $tomorrow_path"
     if ! lftp -u bxinterface,nRaFwuRTaT4t "ftp://$ip" -e "
         cd /bx/$tomorrow_path;
         lcd $TMPDIR/$pgw/$tomorrow_path;
         mirror -n --parallel=3 --include-glob '*.cdr';
         bye"; then
         log "ERROR: Fallo en sincronización de carpeta de mañana para $pgw [$ip]"
         success=false
     fi
 copy_to_final "$pgw" "$tomorrow_path" || success=false
 fi





  # Estadísticas finales
  local total_files=$(find "$FINAL_DIR/$pgw" -type f -name "*.cdr" 2>/dev/null | wc -l)

  log "=== Resumen de sincronización $pgw ==="
  log "- Total archivos en $pgw: $total_files"

  $success && return 0 || return 1
}

#-------------------------------------------------------------------------
# Función: sync_process
# Descripción: Proceso principal de sincronización para todos los PGWs
#-------------------------------------------------------------------------
sync_process() {
    local start_time=$(date +%s)
    log "=== Iniciando proceso de sincronización: $(date '+%Y-%m-%d %H:%M:%S') ==="
    zabbix_log "sync_start" "1"

    local success=true
    for pgw in "PGW1:$PGW1" "PGW2:$PGW2"; do
        IFS=: read -r name ip <<< "$pgw"
        if ! fetch_files "$name" "$ip"; then
            success=false
            log "ERROR: Falló la sincronización de $name"
            zabbix_log "files_error" "1" "$name"
        fi
    done

    local end_time=$(date +%s)
    local duration=$((end_time - start_time))

    # Registrar duración y fin del proceso
    zabbix_log "sync_end" "$duration"

    # Registrar uso de disco
    local disk_usage=$(du -s "$FINAL_DIR" | cut -f1)
    zabbix_log "disk_usage" "$disk_usage"

    log "=== Proceso completado en $duration segundos ==="

    $success && return 0 || return 1
}

#-------------------------------------------------------------------------
# Verificaciones iniciales y manejo de señales
#-------------------------------------------------------------------------
if [ "$USER" != "usrdolphin" ]; then
    echo "Este script debe ejecutarse como usuario usrdolphin"
    exit 1
fi

trap cleanup SIGTERM SIGINT SIGHUP EXIT

#-------------------------------------------------------------------------
# Procesamiento de argumentos de línea de comando
#-------------------------------------------------------------------------
case "$1" in
    -h|--help)
        echo "Uso: $0 [-h|--help] [-o|--once] [-l|--loop] [-s|--status] [-k|--kill]
Opciones:
  -h, --help     Muestra esta ayuda
  -o, --once     Ejecuta una sola sincronización
  -l, --loop     Ejecuta en bucle continuo (cada 2 minutos)
  -s, --status   Muestra el estado actual del proceso
  -k, --kill     Detiene el proceso en ejecución"
        exit 0
        ;;
    -o|--once)
        if ! check_pid; then
            exit 1
        fi
        create_pid
        sync_process
        ;;
    -l|--loop)
        if ! check_pid; then
            exit 1
        fi
        create_pid
        log "Iniciando servicio CDR Sync en modo bucle"
        while true; do
            sync_process
            sleep 120  # Ejecutar cada 2 minutos
        done
        ;;
    -s|--status)
        if [ -f "$PID_FILE" ]; then
            PID=$(cat "$PID_FILE")
            if kill -0 "$PID" 2>/dev/null; then
                echo "El proceso está en ejecución (PID: $PID)"
            else
                echo "El proceso no está en ejecución (PID file huérfano encontrado)"
                remove_pid
            fi
        else
            echo "El proceso no está en ejecución"
        fi
        tail -n 10 "$LOG_FILE"
        ;;
    -k|--kill)
        if [ -f "$PID_FILE" ]; then
            PID=$(cat "$PID_FILE")
            if kill -0 "$PID" 2>/dev/null; then
                echo "Deteniendo proceso $PID..."
                kill "$PID"
            else
                echo "PID file encontrado pero proceso no existe"
                remove_pid
            fi
        else
            echo "No se encontró proceso en ejecución"
        fi
        ;;
    *)
        echo "Uso: $0 [-h|--help] [-o|--once] [-l|--loop] [-s|--status] [-k|--kill]"
        exit 1
        ;;
esac

exit 0