# Manual del Sistema DLR: Descarga, Procesamiento e Inserción

## → Flujo General del Sistema

```
[Servidor SMSC 1/2] → [Script Bash: Descarga Temporal] → [Validación Mínima] → [Mover a /DLR] →
[Symfony Command] → [Validación de Metadata] → [INSERT/UPDATE] → [Metadata OK/Error] → [Procesado/Error]
```

---

## 1. 🔄 SINCRONIZACIÓN DE ARCHIVOS DLR

### ✅ Script: `/home/usrdolphin/scripts/dlr-sync-cron.sh`

* Configura 2 servidores:

    * **server1**: 10.1.129.205:22 (SMSC-Primary)
    * **server2**: 10.1.129.198:2234 (SMS-Router)

* Lógica de descarga:

    * Se descargan archivos `dlr*.csv` con antigüedad entre **2 y 120 minutos**.
    * Archivos se descargan primero a `/tmp/dlr-tmp`
    * Se valida que tengan **al menos 2 líneas**.
    * Solo entonces se mueven a `/usr/local/DATA/DLR`

* Comandos:

```bash
./dlr-sync-cron.sh --status     # Ver estado
./dlr-sync-cron.sh --unlock     # Desbloquear si se colgó
DLR_DEBUG=1 ./dlr-sync-cron.sh  # Debug manual
```

* Cron recomendado:

```cron
*/2 * * * * /home/usrdolphin/scripts/dlr-sync-cron.sh > /dev/null 2>&1
```

* Logs:

    * `/home/usrdolphin/logs/dlr/dlr-sync.log`
    * `/home/usrdolphin/logs/dlr/zabbix-dlr-metrics.log`
    * `/home/usrdolphin/logs/dlr/dlr-debug.log`

---

## 2. 📁 ESTRUCTURA DE ARCHIVOS LOCAL

### Directorios:

```bash
/usr/local/DATA/DLR
/usr/local/DATA/DLR/processed
/usr/local/DATA/DLR/error
```

### Permisos:

```bash
sudo chown -R usrdolphin:cdr /usr/local/DATA/DLR
sudo chmod -R 775 /usr/local/DATA/DLR
```

### Logrotate (con `su`):

```bash
sudo tee /etc/logrotate.d/usrdolphin-simple << 'EOF'
/home/usrdolphin/logs/**/*.log {
    daily
    rotate 30
    compress
    missingok
    notifempty
    create 0644 usrdolphin cdr
    su usrdolphin cdr
}
EOF
```

---

## 3. ⚙️ CONFIGURACIÓN PHP (`dlr.global.php`)

```php
return [
  'dlr' => [
    'source_directory' => '/usr/local/DATA/DLR',
    'processed_directory' => '/usr/local/DATA/DLR/processed',
    'error_directory' => '/usr/local/DATA/DLR/error',
    'file_pattern' => '/^dlr(-updates?)?(-[a-f0-9]{8})?-\d{12}\.csv$/',
    'file_date_pattern' => '/dlr(?:-updates?)?(?:-[a-f0-9]{8})?-(\d{12})/',
    'batch_size' => 500,
    'schema' => 'public',
    'table' => 'dlr_results',
    'metadata_table' => 'dlr_files_metadata',
  ],
  'logging' => [
    'services' => [
      'dlr' => [
        'channel' => 'dlr',
        'filename' => 'dlr_processor',
        'log_level' => 'DEBUG',
        'zabbix' => ['enabled' => true],
        'slack' => ['enabled' => false]
      ]
    ]
  ]
];
```

---

## 4. 📊 BASE DE DATOS

### a. Tabla de Resultados (Particionada)

```sql




```

### b. Metadatos de Archivos

```sql
CREATE TABLE public.dlr_results (
                                  origin varchar NOT NULL,
                                  destination varchar NOT NULL,
                                  status_id varchar NOT NULL,
                                  unique_id varchar NOT NULL,
                                  system_id varchar(255) NULL,
                                  ope_dest varchar(10) NULL,
                                  dlr_timestamp timestamp NULL,
                                  created_at timestamp DEFAULT now() NULL,
                                  updated_at timestamp DEFAULT now() NULL,
                                  CONSTRAINT dlr_results_pkey PRIMARY KEY (unique_id, origin)
)
  PARTITION BY HASH (unique_id);

CREATE TABLE smsc.dlr_results_p0 PARTITION OF public.dlr_results  FOR VALUES WITH (modulus 4, remainder 0);
CREATE TABLE smsc.dlr_results_p1 PARTITION OF public.dlr_results  FOR VALUES WITH (modulus 4, remainder 1);
CREATE TABLE smsc.dlr_results_p2 PARTITION OF public.dlr_results  FOR VALUES WITH (modulus 4, remainder 2);
CREATE TABLE smsc.dlr_results_p3 PARTITION OF public.dlr_results  FOR VALUES WITH (modulus 4, remainder 3);

```

---

## 5. 🤓 PROCESAMIENTO PHP

### Comando Symfony:

```bash
php bin/console dolphin:dlr:process [opciones]
```

### Opciones comunes:

```bash
--scan-days=7           # Escanear archivos recientes
--date=20250709         # Procesar archivos de fecha
--file=/path/to/file    # Procesar archivo puntual
--force                 # Ignorar metadatos y reprocesar
--type=insert|update    # Limitar tipo de archivo
```

### Lógica interna:

* Se valida si el archivo ya fue procesado (hash y nombre)
* Se registra en `dlr_files_metadata`
* Se detecta tipo `insert` o `update` por nombre
* Se lee en lotes de 500
* Se aplica `INSERT` o `UPDATE`
* Se actualiza metadato con cantidad, tiempo y error si ocurre
* Se mueve archivo a `processed/` o `error/`

---

## 6. 🛠️ INTERPRETACIÓN DE ERRORES (Manual para Brutos)

### "No insertó nada"

* ✅ Verifica si el archivo **está en `/DLR`**
* ❌ Si no está:

    * → Revisa `dlr-sync.log` → ¿Lo descargó?
    * → Revisa si fue movido a `error/` (solo 1 línea)
* ✅ Si está:

    * Corre `--file` manualmente y observa salida
    * Revisa `dlr_processor.log`
    * Revisa en DB: `dlr_files_metadata.status` y `records_inserted`

### "Se descargó pero no pasó nada"

* Verifica:

```sql
SELECT * FROM dlr_files_metadata
WHERE filename = 'dlr-202507081200.csv';
```

* ¿Status = 'success' pero `records_inserted = 0`?

    * → Ya estaban insertados (ID duplicado)
    * → Formato vacío o basura

### "No se conectó al servidor"

```bash
sftp -P 2234 root@10.1.129.198
```

* ¿Error de clave? Revisa `server2_password`

### "Columnas faltantes"

* Verifica encabezado del CSV:

```bash
head -n 1 /usr/local/DATA/DLR/dlr-202507081200.csv
```

---

## 7. 🚀 COMANDOS RESUMEN

```bash
# Procesar todo
php bin/console dolphin:dlr:process

# Solo updates
php bin/console dolphin:dlr:process --type=update

# Procesar un archivo
php bin/console dolphin:dlr:process --file=/usr/local/DATA/DLR/dlr-202507081200.csv

# Forzar reprocesamiento
php bin/console dolphin:dlr:process --force --date=20250708
```

---

## 8. 🪡 MANTENIMIENTO

### Limpieza automática (vía cron):

```bash
find /usr/local/DATA/DLR/processed -name "dlr*.csv" -mtime +30 -delete
find /home/usrdolphin/logs/dlr -name "*.log*" -mtime +14 -delete
```

### Verificación semanal de logrotate:

```bash
logrotate -d /etc/logrotate.d/usrdolphin-simple
```

---

## 9. 📢 SOPORTE

### Preguntas clave:

* ✅ ¿Se descargó el archivo? (ver `dlr-sync.log`)
* ✅ ¿Se procesó o está en `error/`?
* ✅ ¿Está registrado en `dlr_files_metadata`?
* ✅ ¿El log PHP tiene errores?

### Si todo falla:

* Contactar a: [soporte@empresa.com](mailto:soporte@empresa.com)
