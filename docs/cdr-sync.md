# Documentación del Sistema de Procesamiento CDR

## Componentes del Sistema

### 1. Sincronización CDR (cdr_sync_user.sh)
- Sincroniza archivos CDR de servidores PGW cada 2 minutos
- Descarga archivos de ayer, hoy y mañana
- Utiliza LFTP con SSL para transferencia segura
- Gestiona archivos pequeños (<100 bytes) en directorio ATHONET
- Incluye métricas completas para Zabbix
- Implementado como servicio systemd con modo daemon

### 2. Procesamiento CDR (procesa.sh)
- Convierte archivos CDR a formato CSV usando ASN2TXT
- Valida integridad y tamaño de archivos
- Implementa manejo de errores y logging
- Registra métricas de procesamiento vía Zabbix
- Soporta mecanismos de reintento automático
- Mantiene logs detallados del procesamiento

### 3. Gestión de Permisos (check_cdr_permissions.sh)
- Asegura propiedad correcta (usrdolphin:cdr)
- Configura permisos de directorios (775)
- Configura permisos de archivos (664)
- Valida acceso a directorios padre
- Crea directorios faltantes automáticamente
- Proporciona reportes completos de permisos

## Estructura de Directorios

```
/usr/local/DATA/
├── bin/
│   ├── asn2txt
│   ├── asn1config.xml
│   └── *.asn1
├── CDR/
│   ├── PGW1/
│   ├── PGW2/
│   └── TMP/
└── FEED/

/home/DATA-CDR/
└── PROCESADOS/
    └── YYYY-MM-DD/

/var/log/cdr_sync/
├── cdr-csv-processing.log
└── cdr-csv-zabbix-metrics.log
```

## Requisitos de Configuración

### Usuario y Grupo del Sistema
- Usuario Principal: usrdolphin
- Grupo Principal: cdr
- Acceso sudo requerido para operaciones de procesamiento

### Permisos del Sistema de Archivos
- Directorios: 775 (drwxrwxr-x)
- Archivos: 664 (rw-rw-r--)
- Directorios temporales: 775
- Directorios de logs: 775

### Configuración de Red
- Acceso FTP a servidores PGW (172.26.0.201, 172.26.0.202)
- Soporte SSL/TLS para conexiones FTP
- Credenciales gestionadas vía configuración

## Integración de Monitoreo

### Métricas Zabbix

#### Métricas de Sincronización
- sync_start: Inicio del proceso
- sync_end: Finalización del proceso
- sync.duration: Tiempo total de procesamiento
- files.processed: Número de archivos procesados
- files.errors: Conteo de errores
- files.small: Conteo de archivos pequeños
- files.copy.success: Copias exitosas
- files.copy.failed: Copias fallidas
- storage.usage: Estadísticas de uso de disco

#### Métricas de Procesamiento
- process.error: Errores de procesamiento
- conversion.error: Fallos de conversión
- validation.error: Fallos de validación
- csv.repaired: Conteo de CSV reparados
- csv.lines: Conteo de líneas por archivo
- csv.size: Métricas de tamaño de archivo
- processing.time: Duración del procesamiento
- move.error: Errores de movimiento de archivos
- final.status: Estado de finalización del proceso

### Configuración de Rotación de Logs

1. Crear archivo de configuración:
```bash
sudo nano /etc/logrotate.d/cdr-sync
```

2. Agregar configuración:
```
/var/log/cdr_sync/*.log {
    daily
    rotate 30
    compress
    delaycompress
    missingok
    notifempty
    create 640 usrdolphin usrdolphin
    postrotate
        systemctl reload cdr-sync.service >/dev/null 2>&1 || true
    endscript
}
```

3. Verificar sintaxis:
```bash
logrotate -d /etc/logrotate.d/cdr-sync
```

4. Ajustar permisos:
```bash
sudo chown root:root /etc/logrotate.d/cdr-sync
sudo chmod 644 /etc/logrotate.d/cdr-sync
```

5. Prueba forzada:
```bash
sudo logrotate -f /etc/logrotate.d/cdr-sync
```

### Archivos de Log
- Logs de procesamiento: /var/log/cdr_sync/cdr-csv-processing.log
- Métricas Zabbix: /var/log/cdr_sync/cdr-csv-zabbix-metrics.log
- Logs del sistema: journalctl -u cdr-sync

## Procedimientos Operativos

### Configuración del Servicio Systemd

Archivo: `/etc/systemd/system/cdr-sync.service`
```ini
[Unit]
Description=CDR Sync Daemon
After=network.target

[Service]
Type=simple
ExecStart=/home/usrdolphin/scripts/cdr_sync_user.sh --loop
PIDFile=/home/usrdolphin/.run/cdr-sync.pid
Restart=always
RestartSec=60
User=usrdolphin
Group=cdr
UMask=0007

[Install]
WantedBy=multi-user.default.target
```

### Gestión del Servicio
```bash
systemctl start cdr-sync
systemctl stop cdr-sync
systemctl status cdr-sync
systemctl restart cdr-sync
```

### Operaciones Manuales
```bash
# Sincronización única
/home/usrdolphin/scripts/cdr_sync_user.sh --once

# Operación continua
/home/usrdolphin/scripts/cdr_sync_user.sh --loop

# Verificación de estado
/home/usrdolphin/scripts/cdr_sync_user.sh --status
```

### Verificación de Permisos
```bash
# Verificar y corregir permisos
sudo ./check_cdr_permissions.sh

# Verificar rutas específicas
ls -la /usr/local/DATA/CDR
ls -la /var/log/cdr_sync
```

## Manejo de Errores y Recuperación

### Problemas Comunes y Soluciones

1. Fallos de Conexión FTP
   - Verificar conectividad de red
   - Revisar configuración SSL
   - Validar credenciales
   - Confirmar disponibilidad del servidor

2. Errores de Procesamiento
   - Revisar configuración ASN2TXT
   - Verificar integridad del archivo
   - Asegurar espacio en disco suficiente
   - Revisar dependencias de bibliotecas

3. Problemas de Permisos
   - Ejecutar script de verificación
   - Verificar membresías usuario/grupo
   - Revisar permisos de directorios padre
   - Validar configuración sudo

### Procedimientos de Recuperación

1. Sincronización Fallida
   - Revisar logs de error
   - Verificar conectividad
   - Ejecutar sincronización manual
   - Revisar estado del sistema de archivos

2. Procesamiento Fallido
   - Revisar logs de procesamiento
   - Verificar permisos
   - Ejecutar procesamiento manual
   - Limpiar archivos temporales si necesario

## Tareas de Mantenimiento

### Tareas Diarias
- Monitorear archivos de log
- Revisar métricas Zabbix
- Verificar sincronizaciones exitosas
- Revisar uso de disco

### Tareas Semanales
- Revisar patrones de error
- Limpiar directorios temporales
- Verificar procedimientos de backup
- Revisar recursos del sistema

### Tareas Mensuales
- Rotar logs antiguos
- Archivar archivos procesados
- Revisar métricas de rendimiento
- Actualizar documentación

## Consideraciones de Seguridad

### Control de Acceso
- Acceso de usuario restringido
- Conexiones FTP seguras
- Archivos de log protegidos
- Operaciones monitoreadas

### Protección de Datos
- Transferencias encriptadas
- Permisos seguros de archivos
- Rutas de acceso controladas
- Logging de auditoría

### Cumplimiento
- Auditorías regulares
- Validación de permisos
- Monitoreo de accesos
- Actualizaciones de seguridad