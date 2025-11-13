# Manual de Procesamiento CDR SMSC (MT/MO)

> **Versión actualizada ordenada por flujo, sin colectores obsoletos y con secciones de debugging mejoradas.**

---

## 1. Introducción

Este manual documenta el sistema de procesamiento de registros CDR (Call Detail Records) provenientes de mensajes SMS (Mobile Terminated y Mobile Originated) del SMSC. El sistema genera archivos CSV por minuto que contienen los datos procesados y transformados. Posteriormente, estos archivos pueden ser importados a una base de datos PostgreSQL particionada mediante un componente externo.

> **Importante:** Ningún script documentado en este manual realiza inserciones en la base de datos directamente.

---

## 2. Flujo de Procesamiento

### 2.1. Descripción General

El flujo de datos ocurre en dos etapas principales por cada tipo de mensaje (MT y MO):

```
/usr/src/core/cdrs/mt_cdrs.tmp  ─┬─► cdr_mt_smsc_process.sh ─► CSV por minuto
/usr/src/core/cdrs/mo_cdrs.tmp  ─┬─► cdr_mo_smsc_process.sh ─► CSV por minuto
```

Estos CSV se almacenan en el directorio:

```
/usr/local/DATA/FEED/smsc/
```

Posteriormente, un componente externo (fuera del alcance de este manual) puede importar estos archivos a la base de datos.

---

## 3. Procesamiento de CDR por Tipo

### 3.1. Mobile Terminated (MT)

* El archivo fuente es: `/usr/src/core/cdrs/mt_cdrs.tmp`
* El script `cdr_mt_smsc_process.sh`:

   * Lee el archivo `.tmp`
   * Normaliza los campos
   * Genera un archivo CSV con 13 columnas
   * Rota el archivo por minuto usando fecha y hora

### 3.2. Mobile Originated (MO)

* El archivo fuente es: `/usr/src/core/cdrs/mo_cdrs.tmp`
* El script `cdr_mo_smsc_process.sh`:

   * Lee el archivo `.tmp`
   * Completa campos vacíos según el tipo de mensaje
   * Llama a servicios externos para obtener datos como `network`
   * Genera CSV rotativo con los mismos 13 campos que MT

---

## 4. Generación de Archivos CSV

### 4.1. Estructura de los Archivos

Todos los archivos generados tienen el siguiente formato de nombre:

```
cdr_smsc_YYYYMMDDHHMM.csv
```

Ejemplo:

```
cdr_smsc_202507091259.csv
```

Los archivos son rotados **cada minuto** y almacenados en:

```
/usr/local/DATA/FEED/smsc/
```

### 4.2. Formato de Columnas

Todos los archivos CSV generados, tanto para MT como para MO, tienen 13 columnas en el siguiente orden:

```
sms_type,date_time,origin,destination,imsi,vlr,msc,error_code,sender_msc,bearer,msg_ref,global_red,network
```

Esta estructura estática permite el procesamiento unificado de ambos tipos de mensaje.

---

## 5. Mapeo Comparativo de Campos (MT vs MO)

| Campo         | MT (lleno) | MO (lleno) | Descripción                             |
| ------------- | ---------- | ---------- | --------------------------------------- |
| `sms_type`    | ✅          | ✅          | Tipo de mensaje                         |
| `date_time`   | ✅          | ✅          | Fecha y hora del mensaje                |
| `origin`      | ✅          | ✅          | Número de origen                        |
| `destination` | ✅          | ✅          | Número de destino                       |
| `imsi`        | ✅          | ❌          | IMSI del suscriptor (solo MT)           |
| `vlr`         | ✅          | ❌          | Visitor Location Register               |
| `msc`         | ✅          | ❌          | Mobile Switching Center                 |
| `error_code`  | ✅          | ❌          | Código de error                         |
| `sender_msc`  | ❌          | ✅          | MSC origen (solo MO)                    |
| `bearer`      | ❌          | ✅          | Tipo de portador + operador (MO)        |
| `msg_ref`     | ✅          | ✅          | Referencia del mensaje                  |
| `global_red`  | ✅          | ✅          | Identificador de red global             |
| `network`     | ❌          | ✅          | Nombre del operador (detectado vía API) |

> Nota: Los campos ausentes en el archivo `.tmp` se completan como vacíos en el CSV (`,,,`) o enriquecidos por otros procesos.

---

## 6. Logs y Debugging a Prueba de Tontos

### 6.1. Ubicación del log principal

```
/var/log/cdr-smsc-processing.log
```

### 6.2. Cómo saber qué archivo CSV se generó

Usar `grep` con la palabra clave `GENERATED` o `CREATED FILE` (según el sistema):

```bash
grep -i 'generated' /var/log/cdr-smsc-processing.log | tail -n 10
```

O bien para una fecha específica:

```bash
grep 'cdr_smsc_20250709' /var/log/cdr-smsc-processing.log
```

### 6.3. Ver errores

```bash
grep -i 'error' /var/log/cdr-smsc-processing.log | tail -n 20
```

### 6.4. Seguir el log en tiempo real

```bash
tail -f /var/log/cdr-smsc-processing.log
```

---

## 7. Instalación como Servicio Systemd

### 7.1. Crear servicio para MT

Archivo: `/etc/systemd/system/cdr-mt-smsc-process.service`

```ini
[Unit]
Description=CDR MT SMSC CSV Processing Service
After=network.target

[Service]
Type=simple
User=root
ExecStart=/bin/bash /usr/local/bin/cdr_mt_smsc_process.sh
Restart=always
RestartSec=30

[Install]
WantedBy=multi-user.target
```

### 7.2. Crear servicio para MO

Archivo: `/etc/systemd/system/cdr-mo-smsc-process.service`

```ini
[Unit]
Description=CDR MO SMSC CSV Processing Service
After=network.target

[Service]
Type=simple
User=root
ExecStart=/bin/bash /usr/local/bin/cdr_mo_smsc_process.sh
Restart=always
RestartSec=30

[Install]
WantedBy=multi-user.target
```

### 7.3. Activar y arrancar los servicios

```bash
sudo systemctl daemon-reload
sudo systemctl enable cdr-mt-smsc-process
sudo systemctl enable cdr-mo-smsc-process
sudo systemctl start cdr-mt-smsc-process
sudo systemctl start cdr-mo-smsc-process
```

---

## 8. Logrotate para CDR SMSC

### 8.1. Configuración recomendada

Archivo: `/etc/logrotate.d/cdr-smsc-processing`

```conf
/var/log/cdr-smsc-processing.log {
    daily
    missingok
    rotate 14
    compress
    delaycompress
    notifempty
    create 666 root root
    postrotate
        systemctl restart cdr-mt-smsc-process.service
        systemctl restart cdr-mo-smsc-process.service
    endscript
}
```

Esto asegura que el log:

* Se rota a diario
* Conserva 14 días comprimidos
* Reinicia los servicios luego de la rotación

---

## 9. Compresión y Limpieza de Archivos CSV

### 9.1. Compresión diaria automática

Agregar una tarea cron para comprimir archivos antiguos:

```bash
sudo crontab -e
```

Agregar:

```cron
0 2 * * * find /usr/local/DATA/FEED/smsc -name "cdr_smsc_*.csv" -mtime +1 -exec gzip {} \;
```

Esto comprimirá todos los archivos CSV de más de 1 día de antigüedad a las 2 AM diariamente.

### 9.2. Limpieza semanal de comprimidos antiguos

Agregar una tarea adicional:

```cron
0 3 * * 0 find /usr/local/DATA/FEED/smsc -name "cdr_smsc_*.csv.gz" -mtime +30 -delete
```

Esto eliminará archivos `.csv.gz` con más de 30 días de antigüedad todos los domingos a las 3 AM.

---

## 10. Verificación y Mantenimiento

### 10.1. Verificar consistencia entre CSV y BD externa (si aplica)

```bash
CSV_COUNT=$(find /usr/local/DATA/FEED/smsc -name "cdr_smsc_$(date +%Y%m%d%H%M).csv" -exec wc -l {} \; 2>/dev/null | awk '{sum+=$1} END {print sum-1}')
DB_COUNT=$(psql -h <host> -U <user> -d <database> -t -c "SELECT COUNT(*) FROM cdr_smsc WHERE date_time >= NOW() - INTERVAL '1 minute';" 2>/dev/null | tr -d ' ')
echo "CSV: $CSV_COUNT / BD: $DB_COUNT"
```

### 10.2. Diagnóstico rápido

```bash
systemctl is-active cdr-mt-smsc-process
systemctl is-active cdr-mo-smsc-process
ls -la /usr/local/DATA/FEED/smsc/cdr_smsc_*.csv | tail -3
head -n 1 /usr/local/DATA/FEED/smsc/cdr_smsc_*.csv | tail -1 | awk -F, '{print "Campos:", NF}'
```

---

## 11. Seguridad y Buenas Prácticas

* Limitar permisos de archivos y directorios:

  ```bash
  chmod 700 /usr/local/bin/cdr_*_smsc_process.sh
  chmod 600 /etc/db_cdr.conf
  ```
* Usar usuarios de sistema dedicados (no root)
* Configurar monitoreo con Zabbix, Prometheus o similar
* Cifrar respaldos de archivos CSV si se almacenan por tiempo prolongado

---

## 12. Contacto y Soporte Técnico

* **Correo Soporte:** [soporte@empresa.com](mailto:soporte@empresa.com)
* **Teléfono Guardia:** +51 999 888 777
* **Sistema de Tickets:** [https://tickets.empresa.com](https://tickets.empresa.com)
* **Categoría:** SMSC/CDR

---
