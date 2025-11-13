#!/bin/bash
#
# DLR File Synchronization Script - Versión 2.2.0
# Última actualización: Julio 2025
#
# Funcionalidades:
# - Descarga de archivos DLR desde múltiples servidores vía SFTP (lftp)
# - Validación mínima (2 líneas) antes de mover a ruta final
# - Uso de lockfile robusto con PID + hostname
# - Logging general, debug, y métricas para Zabbix
#

export TZ="America/Lima"

# ======= CONFIGURACIÓN DE SERVIDORES DLR =======
declare -A DLR_SERVERS=(
   ["server1_host"]="10.1.129.205"
   ["server1_user"]="root"
   ["server1_password"]="dolphintetra"
   ["server1_port"]="22"
   ["server1_dir"]="/usr/src/core/dlrs"
   ["server1_name"]="SMSC-Primary"

   ["server2_host"]="10.1.129.198"
   ["server2_user"]="root"
   ["server2_password"]="DOLPHINtetra2011"
   ["server2_port"]="2234"
   ["server2_dir"]="/var/www/sms-router.dolphinmobile.pe/data"
   ["server2_name"]="SMS-Router"
)

ACTIVE_SERVERS=("server1" "server2")

# ======= RUTAS Y VARIABLES =======
LOCAL_DIR="/usr/local/DATA/DLR"
TMP_DIR="/tmp/dlr-tmp"
LOG_DIR="/home/usrdolphin/logs/dlr"
ZABBIX_LOG="${LOG_DIR}/zabbix-dlr-metrics.log"
PROCESS_LOG="${LOG_DIR}/dlr-sync.log"
DEBUG_LOG="${LOG_DIR}/dlr-debug.log"
LOCK_FILE="/tmp/dlr-sync.lock"

SCRIPT_PID=$$
DEBUG_MODE="${DLR_DEBUG:-0}"

# ======= FUNCIONES =======

# Log estándar a PROCESS_LOG
log() {
   local level="${2:-INFO}"
   local message="$1"
   local timestamp=$(date '+%H:%M:%S')
   echo "[$timestamp] [$level] $message" >> "$PROCESS_LOG"
}

# Log extendido de depuración
debug_log() {
   local message="$1"
   local timestamp=$(date '+%H:%M:%S')
   echo "[$timestamp] [DEBUG] $message" >> "$DEBUG_LOG"
   [[ "$DEBUG_MODE" == "1" ]] && echo "[DEBUG] $message"
}

# Enviar métrica para Zabbix
send_metric() {
   local key="$1"
   local value="$2"
   echo "$(date +%s) smsc.$key $value" >> "$ZABBIX_LOG"
}

# Control de concurrencia con verificación de PID y hostname
check_lock() {
   if [[ -f "$LOCK_FILE" ]]; then
       IFS='|' read -r lock_pid lock_time lock_host < "$LOCK_FILE"

       if [[ "$lock_host" != "$(hostname)" ]]; then
           echo "Lockfile de otro host ($lock_host), lo eliminamos"
           rm -f "$LOCK_FILE"
       elif [[ -n "$lock_pid" ]] && kill -0 "$lock_pid" 2>/dev/null; then
           echo "Ya hay una instancia ejecutándose (PID $lock_pid)"
           exit 0
       else
           echo "Lockfile obsoleto. Limpiando..."
           rm -f "$LOCK_FILE"
       fi
   fi

   echo "${SCRIPT_PID}|$(date +%s)|$(hostname)" > "$LOCK_FILE"
}

# Eliminar lock al salir
release_lock() {
   [[ -f "$LOCK_FILE" ]] && rm -f "$LOCK_FILE"
}

# Sincroniza un servidor individual
sync_server() {
   local server_key="$1"
   local success=0
   local errors=0

   local host="${DLR_SERVERS[${server_key}_host]}"
   local user="${DLR_SERVERS[${server_key}_user]}"
   local pass="${DLR_SERVERS[${server_key}_password]}"
   local port="${DLR_SERVERS[${server_key}_port]}"
   local dir="${DLR_SERVERS[${server_key}_dir]}"
   local name="${DLR_SERVERS[${server_key}_name]}"

   debug_log "[$name] Iniciando sincronización desde $host:$port$dir"

   local before=$(find "$TMP_DIR" -maxdepth 1 -name "dlr-*.csv" | wc -l)

   if lftp -u "$user","$pass" sftp://$host:$port << EOF
lcd $TMP_DIR
cd $dir
mget -c dlr-*.csv
quit
EOF
   then
       local after=$(find "$TMP_DIR" -maxdepth 1 -name "dlr-*.csv" | wc -l)
       local count=$((after - before))

       # Validar los archivos descargados
       local valid_count=0
       for file in "$TMP_DIR"/dlr-*.csv; do
           [[ ! -f "$file" ]] && continue
           local lines
           lines=$(wc -l < "$file")
           if [[ $lines -ge 2 ]]; then
               mv "$file" "$LOCAL_DIR"/
               ((valid_count++))
           else
               log "[$name] Archivo inválido descartado: $(basename "$file")" "WARN"
               debug_log "[$name] ✗ $(basename "$file") tiene $lines línea(s), se descarta"
               rm -f "$file"
           fi
       done

       success=$valid_count

       if [[ $success -gt 0 ]]; then
           log "[$name] Descargados: $success archivos nuevos válidos"
           debug_log "[$name] ✓ Descarga válida de $success archivos"
       else
           debug_log "[$name] No hay archivos válidos nuevos"
       fi
   else
       errors=1
       log "[$name] ERROR: Falló descarga" "ERROR"
   fi

   send_metric "dlr.${server_key}.files" "$success"
   [[ $errors -gt 0 ]] && send_metric "dlr.${server_key}.errors" "$errors"

   return $errors
}

# Lógica principal: sincronizar todos los servidores activos
sync_files() {
   local start_time=$(date +%s)
   local total_errors=0

   debug_log "=== Iniciando sincronización DLR ==="
   debug_log "Hora actual: $(date)"

   # Verificar espacio disponible
   local space_kb
   space_kb=$(df "$LOCAL_DIR" | awk 'NR==2 {print $4}')
   debug_log "Espacio disponible: ${space_kb} KB"

   if [[ $space_kb -lt 50000 ]]; then
       log "ERROR: Espacio crítico ($space_kb KB)" "ERROR"
       send_metric "dlr.disk.critical" "1"
       return 1
   fi

   # Crear directorios si faltan
   mkdir -p "$LOCAL_DIR" "$TMP_DIR" "$LOG_DIR"

   # Procesar cada servidor
   for server_key in "${ACTIVE_SERVERS[@]}"; do
       debug_log "--- Procesando servidor: $server_key ---"
       if sync_server "$server_key"; then
           debug_log "✓ Servidor $server_key procesado sin errores"
       else
           ((total_errors++))
           debug_log "✗ Servidor $server_key tuvo errores"
       fi
   done

   # Métricas finales
   local duration=$(( $(date +%s) - start_time ))
   debug_log "Sincronización completada en ${duration} segundos"

   send_metric "dlr.sync.duration" "$duration"
   [[ $total_errors -gt 0 ]] && send_metric "dlr.sync.errors" "$total_errors"

   return $total_errors
}

# Mostrar estado del script (para monitoreo manual)
show_status() {
   echo "=== DLR Sync Status ==="
   echo "Hora actual: $(date)"
   echo "Servidores: ${#ACTIVE_SERVERS[@]} activos"
   echo "Archivos locales: $(find "$LOCAL_DIR" -name "dlr-*.csv" 2>/dev/null | wc -l)"

   if [[ -f "$LOCK_FILE" ]]; then
       local pid
       pid=$(cut -d'|' -f1 "$LOCK_FILE" 2>/dev/null)
       if kill -0 "$pid" 2>/dev/null; then
           echo "Estado: EJECUTÁNDOSE (PID: $pid)"
       else
           echo "Estado: BLOQUEO OBSOLETO"
       fi
   else
       echo "Estado: INACTIVO"
   fi
}

# ======= MAIN =======

# Limpiar lock al salir
trap 'release_lock; exit 0' EXIT TERM INT

# Procesar argumentos de línea de comando
case "${1:-}" in
   --status) show_status; exit 0 ;;
   --unlock) rm -f "$LOCK_FILE"; echo "Desbloqueado"; exit 0 ;;
   --debug) DEBUG_MODE=1; shift ;;
   --help)
       echo "Uso: $0 [--status|--unlock|--debug]"
       echo "Variables: DLR_DEBUG=1 para debug"
       exit 0
       ;;
esac

# Verificar permisos
[[ ! -w "$(dirname "$LOCK_FILE")" ]] && exit 1

check_lock
sync_files
exit_code=$?

[[ $exit_code -ne 0 ]] && log "Sincronización con errores" "ERROR"

exit $exit_code