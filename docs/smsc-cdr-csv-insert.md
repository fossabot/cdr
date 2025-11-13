# Manual de Instalación y Operación - Sistema de Procesamiento SMSC

## ✨ Resumen del Flujo

```
[Servidor SFTP remoto]
     |
     v
[smsc_sync_simplified.sh]  -- descarga CSVs
     |
     v
[InsertCdrSmsFile.sh]  -- lanza procesamiento
     |
     v
[dolphin:smsc:process]  -- Symfony CLI
     |
     v
[SmscProcessorService.php]  -- inserta en base PostgreSQL
```

---

## 1. Requisitos del Sistema

* Linux (Rocky Linux 9 o similar)
* `lftp` instalado (con soporte para SFTP)
* Usuario: `usrdolphin`, grupo: `cdr`
* Base de datos PostgreSQL accesible y configurada

---

## 2. Instalación Paso a Paso

### 2.1 Instalación de Dependencias

```bash
sudo dnf install -y lftp openssh-clients
```

---

### 2.2 Creación de Directorios

```bash
sudo mkdir -p /usr/local/DATA/SMSC/processed /usr/local/DATA/SMSC/error
sudo mkdir -p /home/usrdolphin/logs/smsc_sync
sudo chown usrdolphin:cdr /usr/local/DATA/SMSC -R
sudo chown usrdolphin:cdr /home/usrdolphin/logs/smsc_sync
```

---

### 2.3 Configuración del Entorno `.env.smsc`

```ini
REMOTE_SERVER=10.1.129.205
REMOTE_USER=root
REMOTE_PASSWORD=dolphintetra
REMOTE_DIR=/usr/local/DATA/FEED/smsc

LOCAL_DIR=/usr/local/DATA/SMSC
PROCESSED_DIR=/usr/local/DATA/SMSC/processed
ERROR_DIR=/usr/local/DATA/SMSC/error

FILE_PATTERN=*.csv
SYNC_INTERVAL=90
MOVE_AFTER_SYNC=true

LOG_DIR=/var/log/smsc_sync

ZABBIX_SERVER=zabbix.empresa.com
ZABBIX_PORT=10051
ZABBIX_HOST=smsc.dolphin.pe
```

Guardar como: `/home/usrdolphin/scripts/.env.smsc`

---

### 2.4 Instalación del Script de Sincronización

```bash
cp smsc_sync_simplified.sh /home/usrdolphin/scripts/
chmod +x /home/usrdolphin/scripts/smsc_sync_simplified.sh
cp .env.smsc /home/usrdolphin/scripts/
chmod 600 /home/usrdolphin/scripts/.env.smsc
```

---

### 2.5 Creación del Servicio systemd

Archivo: `/etc/systemd/system/smsc-sync.service`

```ini
[Unit]
Description=SMSC Synchronization Service
After=network.target

[Service]
Type=simple
User=usrdolphin
Group=cdr
WorkingDirectory=/home/usrdolphin/scripts
EnvironmentFile=/home/usrdolphin/scripts/.env.smsc
ExecStart=/home/usrdolphin/scripts/smsc_sync_simplified.sh --loop
Restart=always
RestartSec=60
StandardOutput=append:/var/log/smsc_sync/systemd-output.log
StandardError=append:/var/log/smsc_sync/systemd-error.log

[Install]
WantedBy=multi-user.target
```

Activar:

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now smsc-sync.service
```

---

### 2.6 Configuración de Logrotate

Archivo: `/etc/logrotate.d/smsc-sync`

```conf
/home/usrdolphin/logs/smsc_sync/*.log {
    daily
    rotate 30
    compress
    delaycompress
    missingok
    notifempty
    create 0640 usrdolphin cdr
    sharedscripts
    dateext
    dateformat .%Y-%m-%d
    postrotate
        systemctl reload-or-restart smsc-sync.service >/dev/null 2>&1 || true
    endscript
}
```

Validar:

```bash
sudo logrotate -d /etc/logrotate.d/smsc-sync
sudo logrotate -f /etc/logrotate.d/smsc-sync
```

---

## 3. Creación de Tablas en PostgreSQL

Antes de procesar archivos CSV, asegúrate de tener creadas las siguientes tablas:

```sql
CREATE TABLE public.cdr_smsc (
                                sms_type VARCHAR(3) NOT NULL,
                                date_time TIMESTAMP NOT NULL,
                                origin VARCHAR(255) NOT NULL,
                                destination VARCHAR(255) NOT NULL,
                                imsi VARCHAR(255),
                                vlr VARCHAR(255),
                                msc VARCHAR(255),
                                error_code VARCHAR(255),
                                sender_msc VARCHAR(255),
                                bearer VARCHAR(255),
                                msg_ref VARCHAR(255) NOT NULL,
                                global_red VARCHAR(255) NOT NULL,
                                network VARCHAR(255) NOT NULL,
                                hash_row VARCHAR(64) NOT NULL,
                                PRIMARY KEY (date_time,hash_row)
) PARTITION BY RANGE (date_time);


CREATE TABLE smsc_partitions.cdr_smsc_2025
   PARTITION OF public.cdr_smsc
   FOR VALUES FROM ('2025-01-01 00:00:00') TO ('2025-12-31 23:59:59');

CREATE TABLE smsc_partitions.cdr_smsc_2026
   PARTITION OF public.cdr_smsc
   FOR VALUES FROM ('2026-01-01 00:00:00') TO ('2026-12-31 23:59:59');

CREATE INDEX idx_cdr_smsc_2025_date_time ON smsc_partitions.cdr_smsc_2025 (date_time);
CREATE INDEX idx_cdr_smsc_2026_date_time ON smsc_partitions.cdr_smsc_2026 (date_time);


```

Estas columnas deben coincidir con los encabezados de los archivos CSV. Ajusta según el diseño real si hay cambios.

---

## 4. Procesamiento de Archivos CSV

### 4.0 Mapeo de Campos CSV → Tabla `cdr_smsc`

A continuación se detalla el mapeo esperado entre los encabezados del archivo CSV y las columnas en la base de datos:

| Encabezado CSV    | Columna en PostgreSQL | Tipo        | Obligatorio |
| ----------------- | --------------------- | ----------- | ----------- |
| `smsc_id`         | `smsc_id`             | VARCHAR(20) | Sí          |
| `telefono`        | `telefono`            | VARCHAR(20) | Sí          |
| `fecha_envio`     | `fecha_envio`         | TIMESTAMP   | Sí          |
| `fecha_recepcion` | `fecha_recepcion`     | TIMESTAMP   | No          |
| `mensaje`         | `mensaje`             | TEXT        | No          |
| `estado`          | `estado`              | VARCHAR(10) | No          |
| `operador`        | `operador`            | VARCHAR(20) | No          |

* El encabezado del archivo CSV debe coincidir exactamente con los nombres arriba listados.
* Los registros que no contengan los campos obligatorios serán descartados por el validador.
* Las fechas deben tener formato ISO 8601 o equivalente reconocido por PostgreSQL.

### 4.1 Script: `InsertCdrSmsFile.sh`

```bash
#!/bin/bash
BASE_PATH=$(realpath "$(dirname "$0")/..")
COMMAND="php $BASE_PATH/vendor/bin/laminas dolphin:smsc:process --scan-days=1"

if pgrep -f "$COMMAND" > /dev/null; then
    echo "Process is already running."
else
    echo "Starting CDR processing..."
    exec $COMMAND
fi
```

### 4.2 Cron para procesamiento

Archivo: `/etc/cron.d/smsc-processing`

```cron
*/10 * * * * usrdolphin /home/usrdolphin/scripts/InsertCdrSmsFile.sh >> /var/log/smsc_sync/processing.log 2>&1
```

---

## 5. Debugging y Logs

### Logs importantes:

| Archivo              | Propósito                               |
| -------------------- | --------------------------------------- |
| `smsc_sync.log`      | Resultado del proceso de sincronización |
| `zabbix_metrics.log` | Métricas para monitoreo                 |
| `systemd-output.log` | Logs del servicio systemd               |
| `processing.log`     | Resultado del procesamiento PHP         |

### Guía "a prueba de tontos" para debug:

1. **¿Se descargaron archivos?**

   ```bash
   tail -n 20 /var/log/smsc_sync/smsc_sync.log
   ```

    * Busca líneas como: `Descargados: X archivos nuevos`
    * Si dice `ERROR: Falló`, verifica conectividad con el servidor remoto.

2. **¿El procesamiento PHP se ejecutó?**

   ```bash
   tail -n 20 /var/log/smsc_sync/processing.log
   ```

    * Deberías ver mensajes como: `Procesando archivo X.csv`, `Insertados: Y registros`
    * Si no hay nada, revisa si el cron realmente ejecuta `InsertCdrSmsFile.sh`.

3. **¿Qué archivo generó error?**

   ```bash
   grep -i error /var/log/smsc_sync/processing.log
   ```

    * También puedes buscar "invalid" o "rechazado" para ver filas descartadas.

4. **Ver último archivo procesado con éxito:**

   ```bash
   grep -i "Procesando archivo" /var/log/smsc_sync/processing.log | tail -n1
   ```

5. **¿Está corriendo el servicio de sincronización?**

   ```bash
   ./smsc_sync_simplified.sh --status
   systemctl status smsc-sync.service
   ```

6. **Errores frecuentes:**

    * Archivo malformado (faltan columnas obligatorias)
    * Fechas inválidas (verifica formato de `fecha_envio`)
    * Archivo incompleto si fue descargado mientras se escribía

### Comandos útiles:

```bash
tail -f /var/log/smsc_sync/smsc_sync.log
tail -f /var/log/smsc_sync/processing.log
./smsc_sync_simplified.sh --status
```

### Logs importantes:

| Archivo              | Propósito                               |
| -------------------- | --------------------------------------- |
| `smsc_sync.log`      | Resultado del proceso de sincronización |
| `zabbix_metrics.log` | Métricas para monitoreo                 |
| `systemd-output.log` | Logs del servicio systemd               |
| `processing.log`     | Resultado del procesamiento PHP         |

### Comandos útiles:

```bash
tail -f /var/log/smsc_sync/smsc_sync.log
tail -f /var/log/smsc_sync/processing.log
./smsc_sync_simplified.sh --status
```

---

## 6. Limpieza Automática (opcional)

Archivo: `/etc/cron.d/smsc-cleanup`

```cron
0 2 * * * usrdolphin find /usr/local/DATA/SMSC/processed -type f -mtime +30 -delete
30 2 * * * usrdolphin find /usr/local/DATA/SMSC -maxdepth 1 -type f -name "*.csv" -mtime +7 -delete
```

---

## 7. Métricas para Zabbix

Las siguientes claves se registran en `zabbix_metrics.log`:

* `smsc.sync.duration`
* `smsc.sync.running`
* `smsc.files.success`
* `smsc.files.error`

---

## 8. Historial de Cambios

### v1.0.3 (Enero 2025)

* Descarga individual por `mget`
* Filtro temporal activo

### v1.0.1

* Exclusión de archivos del minuto actual
* Mayor eficiencia y menos redundancia

### v1.0.0

* Implementación inicial
* Integración con `systemd`, `logrotate`, `cron`, Zabbix
