# Manual Completo DLR - Sistema de Archivos CSV

## 📝 ¿Qué cambia?

### Antes (Problema)

* `esme.sh` y `dlr.php` escribían directamente a PostgreSQL.
* Resultado: sobrecarga de la base de datos y errores de columnas.

### Después (Solución Actual)

* Los procesos se dividen en dos partes:

    * **Creación de registros** (nuevos ingresos)
    * **Actualización de registros existentes** (cambios de estado)

---

## 🏗️ Parte 1: Creación de Registros (esme.sh)

### 📂 Archivo generado

* **Nombre:** `dlr-YYYYMMDDHHII.csv`
* **Ubicación:** `/usr/src/core/dlrs/`
* **Cabecera:**

  ```csv
  origin,destination,status_id,system_id,unique_id,ope_dest,timestamp
  ```

### 🔧 Proceso

1. `esme.sh` genera el CSV por minuto con headers si no existe.
2. Verifica espacio en disco.
3. Escribe los datos.
4. Envía métricas Zabbix.
5. Registra en log local.

### 🔀 Flujo Básico

```text
esme.sh
  └──> verifica espacio en disco
        └──> genera archivo CSV con headers (si no existe)
              └──> escribe línea
                    └──> logea acción
                          └──> envía métrica
```

### 🧾 Fragmento relevante de `esme.sh`

```bash
DLR_OUTPUT_DIR="/usr/src/core/dlrs"
CSV_FILENAME="dlr-$(date '+%Y%m%d%H%M').csv"
CSV_PATH="$DLR_OUTPUT_DIR/$CSV_FILENAME"

if [ ! -f "$CSV_PATH" ]; then
    echo "origin,destination,status_id,system_id,unique_id,ope_dest,timestamp" > "$CSV_PATH"
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] Creado archivo CSV con header: $CSV_FILENAME" >> /usr/src/core/logs/esme.log
fi

# Agregar datos
echo "$LINEA_DE_DATOS" >> "$CSV_PATH"
echo "[$(date '+%Y-%m-%d %H:%M:%S')] Línea agregada: $LINEA_DE_DATOS" >> /usr/src/core/logs/esme.log
```

### 🧾 Logs importantes

* `/usr/src/core/logs/esme.log`
* Zabbix:

    * `esme.dlr.records.written`
    * `esme.disk.space.critical`

---

## ⚒️ Parte 2: Actualización de Registros (dlr.php)

### 📂 Archivo generado

* **Nombre:** `dlr-updates-YYYYMMDDHHII.csv`
* **Ubicación:** `/usr/src/core/dlrs/`
* **Cabecera:**

  ```csv
  unique_id,status_id,timestamp
  ```

### 🔧 Proceso

1. `dlr.php` genera la línea de actualización desde su lógica interna.
2. Llama a la función `appendToDlrUpdateFile($line)`.
3. La función crea el archivo con cabecera si no existe, o agrega la línea si ya está creado.
4. Se escribe por minuto según la hora del sistema.
5. Registra log en Apache (`dlr.log`).

### 🔀 Flujo Básico

```text
dlr.php
  └──> genera línea de update
        └──> llama a appendToDlrUpdateFile()
              └──> verifica carpeta
                    └──> crea archivo si no existe (con header)
                          └──> agrega línea
                                └──> logea acción
```

### 🧲 Código relevante desde `dlr.php`

```php
define('DLR_UPDATE_DIR', '/usr/src/core/dlrs');

def appendToDlrUpdateFile($line)
{
    if (!is_dir(DLR_UPDATE_DIR)) {
        mkdir(DLR_UPDATE_DIR, 0775, true);
    }

    $timestamp = time();
    $filename = sprintf('dlr-updates-%s.csv', date('YmdHi', $timestamp));
    $filepath = DLR_UPDATE_DIR . DIRECTORY_SEPARATOR . $filename;

    $isNewFile = !file_exists($filepath);
    $fp = fopen($filepath, 'a');

    if (!$fp) {
        error_log("[ERROR] No se pudo abrir archivo: $filepath");
        return false;
    }

    if ($isNewFile) {
        fwrite($fp, "unique_id,status_id,timestamp\n");
        error_log("[INFO] Creado archivo updates con header: $filename");
    }

    fwrite($fp, $line . "\n");
    fclose($fp);
    error_log("[INFO] Línea agregada a $filename: $line");
    return true;
}

// Ejemplo de uso:
$unique_id = uniqid('sms_');
$status_id = 2;
$timestamp = date('Y/m/d H:i:s');
$line = $unique_id . "," . $status_id . "," . $timestamp;
appendToDlrUpdateFile($line);
```

### 🧾 Logs importantes

* `/var/log/httpd/dlr.log`
* También registra a través de `error_log()` en el sistema (puede variar según configuración de PHP)

---

## 📌 Detalles Técnicos Adicionales

### Formato de timestamp

* Ambos CSVs usan formato: `YYYY/MM/DD HH:MM:SS`

### Cabeceras correctas garantizan:

* Mapeo correcto en procesamiento posterior.
* Inserción de columnas en orden.
* Compatibilidad con loader en base de datos.

### Seguridad del proceso

* Validación de espacio en disco antes de escribir (en esme.sh).
* Escritura controlada por minuto.
* Separación completa de responsabilidades: escribir ≠ procesar.

---

## 🧪 Validación y monitoreo

```bash
# Últimos archivos generados
ls -lt /usr/src/core/dlrs/ | head

# Ver contenido y headers
head -1 /usr/src/core/dlrs/dlr-*.csv
head -1 /usr/src/core/dlrs/dlr-updates-*.csv

# Ver logs
tail -f /usr/src/core/logs/esme.log
tail -f /var/log/httpd/dlr.log

# Métricas de Zabbix (solo esme.sh)
cat /var/log/dlr-pipe-zabbix-metrics.log
```

---

## ✅ Checklist post-implementación

* [x] Archivos `dlr-YYYYMMDDHHII.csv` generados con headers
* [x] Archivos `dlr-updates-YYYYMMDDHHII.csv` generados con headers
* [x] Logs registrando correctamente cada acción
* [x] Directorio `/usr/src/core/dlrs/` con permisos adecuados
* [x] Separación clara entre creación y actualización
* [x] Uso de pipe eliminado del proceso de actualizaciones

---

## 📞 Soporte y mantenimiento

* Problemas de espacio: revisar disco y logs
* Problemas de escritura: revisar permisos y existencia de directorios
* Registros faltantes: validar lógica de generación

**Contacto soporte:** [soporte@empresa.com](mailto:soporte@empresa.com)
