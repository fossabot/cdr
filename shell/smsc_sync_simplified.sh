#!/bin/bash
#
# SMSC File Synchronization Script
# Versión: 1.0.3 - Enero 2025
# Fix: Descarga individual de archivos + lógica antiguos vs recientes
#

# Obtener directorio donde está ubicado el script
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ENV_FILE="${SCRIPT_DIR}/.env.smsc"

if [[ -f "$ENV_FILE" ]]; then
   source "$ENV_FILE"
   echo "✓ Configuración cargada desde: $ENV_FILE"
else
   echo "✗ Error: Archivo $ENV_FILE no encontrado."
   echo ""
   echo "El script está en: $SCRIPT_DIR"
   echo "Se esperaba encontrar: $ENV_FILE"
   echo ""
   echo "Soluciones:"
   echo "  1. Copiar .env.smsc al directorio del script"
   echo "  2. Crear enlace simbólico: ln -s /ruta/real/.env.smsc $ENV_FILE"
   echo ""
   exit 1
fi

# Configurar variables desde .env.smsc
LOG_DIR=${LOG_DIR:-"/home/usrdolphin/logs/smsc_sync"}
PROCESS_LOG="${LOG_DIR}/smsc_sync.log"
ZABBIX_LOG="${LOG_DIR}/zabbix_metrics.log"
LOCK_FILE="/tmp/smsc-sync.lock"

# Crear directorios necesarios
mkdir -p "$LOG_DIR" "$LOCAL_DIR"

# Función para escribir en log
log() {
   local message="$1"
   local timestamp=$(date '+%Y-%m-%d %H:%M:%S')
   echo "[$timestamp] $message" >> "$PROCESS_LOG"

   # Si es modo verbose, mostrar también en salida estándar
   if [[ "$VERBOSE" == "true" ]]; then
       echo "[$timestamp] $message"
   fi
}

# Función para enviar métricas a Zabbix
send_zabbix_metric() {
   local key="$1"
   local value="$2"
   local timestamp=$(date +%s)
   echo "$timestamp smsc.$key $value" >> "$ZABBIX_LOG"
}

# Función para verificar bloqueo
check_lock() {
   if [[ -f "$LOCK_FILE" ]]; then
       local pid=$(cat "$LOCK_FILE")
       if kill -0 "$pid" 2>/dev/null; then
           return 0  # Proceso en ejecución
       else
           # Archivo de bloqueo obsoleto
           rm -f "$LOCK_FILE"
       fi
   fi

   # Crear archivo de bloqueo
   echo $$ > "$LOCK_FILE"
   return 1  # No hay proceso en ejecución
}

# Función para liberar el bloqueo
release_lock() {
   rm -f "$LOCK_FILE"
}



# Función principal de sincronización (LO MÁS SIMPLE POSIBLE)
sync_files() {
  local start_time=$(date +%s)
  local success_files=0
  local error_files=0

  log "Iniciando sincronización desde $REMOTE_SERVER:$REMOTE_DIR"
  send_zabbix_metric "sync.running" "1"

  # CONTAR ARCHIVOS EXISTENTES ANTES
  local existing_before=$(find "$LOCAL_DIR" -maxdepth 1 -type f -name "*.csv" | wc -l)

  # LFTP MÁS SIMPLE DEL MUNDO
if lftp -u "$REMOTE_USER","$REMOTE_PASSWORD" sftp://$REMOTE_SERVER << EOF
lcd $LOCAL_DIR
cd $REMOTE_DIR
mget -c $FILE_PATTERN
quit
EOF
  then
      local existing_after=$(find "$LOCAL_DIR" -maxdepth 1 -type f -name "*.csv" | wc -l)
      success_files=$((existing_after - existing_before))
      log "Descargados: $success_files archivos nuevos"
  else
      error_files=1
      log "ERROR: Falló"
  fi

  # Métricas
  local end_time=$(date +%s)
  local duration=$((end_time - start_time))
  send_zabbix_metric "sync.duration" "$duration"
  send_zabbix_metric "files.success" "$success_files"
  send_zabbix_metric "files.error" "$error_files"
  send_zabbix_metric "sync.running" "0"

  log "Completado en $duration segundos"
  return $error_files
}

# Función principal
main() {
   # Verificar si ya hay un proceso en ejecución
   if check_lock; then
       echo "Error: Ya hay otro proceso de sincronización SMSC en ejecución" >&2
       exit 1
   fi

   # Asegurar que liberamos el bloqueo al salir
   trap release_lock EXIT

   # Procesar argumentos
   case "$1" in
       --once)
           VERBOSE=${VERBOSE:-false}
           sync_files
           exit $?
           ;;
       --loop)
           VERBOSE=${VERBOSE:-false}
           log "Iniciando modo bucle. Intervalo: $SYNC_INTERVAL segundos"

           while true; do
               sync_files
               log "Esperando $SYNC_INTERVAL segundos para la próxima sincronización..."
               sleep "$SYNC_INTERVAL"
           done
           ;;
       --status)
           if check_lock; then
               release_lock
               local pid=$(cat "$LOCK_FILE")
               echo "El proceso de sincronización SMSC está en ejecución (PID: $pid)"

               # Mostrar estadísticas
               echo ""
               echo "Archivos en directorio local: $(find "$LOCAL_DIR" -maxdepth 1 -type f -name "*.csv" | wc -l)"

               # Mostrar últimas líneas del log
               echo ""
               echo "Últimas entradas del log:"
               tail -n 5 "$PROCESS_LOG"
           else
               release_lock
               echo "El proceso de sincronización SMSC no está en ejecución"

               # Mostrar resultado de la última ejecución
               echo ""
               echo "Último resultado:"
               tail -n 3 "$PROCESS_LOG"
           fi
           ;;
       --verbose)
           VERBOSE=true
           sync_files
           exit $?
           ;;
       --help|*)
           echo "Uso: $0 [OPCIONES]"
           echo ""
           echo "Opciones:"
           echo "  --once          Ejecutar una sincronización única y salir"
           echo "  --loop          Ejecutar en modo continuo (cada $SYNC_INTERVAL segundos)"
           echo "  --status        Mostrar estado actual del servicio"
           echo "  --verbose       Mostrar mensajes detallados"
           echo "  --help          Mostrar esta ayuda"
           echo ""
           exit 1
           ;;
   esac
}

# Ejecutar función principal
main "$@"