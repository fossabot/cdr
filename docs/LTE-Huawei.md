# Actualización del Manual de Uso: Procesador de CDR Huawei LTE

## Características de Manejo de Archivos

### Filtrado de Archivos

El sistema está configurado para procesar **únicamente** los siguientes tipos de archivos:
- `Chinalco_ApnQoS.csv`
- `Chinalco_PrbUsed.csv`
- `Chinalco_Throughput.csv`

Cualquier otro archivo con formato `Chinalco_*.csv` (como Latency, PacketLoss, etc.) será automáticamente ignorado y no generará errores en el sistema. Este filtrado se realiza mediante una lista explícita de archivos permitidos, lo que mejora la eficiencia y robustez del procesamiento.

### Nombres de Archivo Únicos

El sistema genera identificadores únicos para cada archivo, concatenando el directorio de fecha con el nombre del archivo (ejemplo: `20241001_kpi_huawei/Chinalco_ApnQoS.csv`). Esto permite procesar correctamente archivos con el mismo nombre ubicados en diferentes directorios de fecha.

### Estructura de los Archivos CSV

Los archivos CSV de Huawei LTE tienen una estructura particular:

- Comienzan con varias líneas de metadatos (fecha, usuario, etc.)
- Contienen una línea que indica `"Total X Records"`
- La siguiente línea contiene los encabezados de columnas
- Luego comienzan los datos reales

El procesador está diseñado para detectar automáticamente dónde comienzan los datos, independientemente del número de líneas de metadatos.

### Procesamiento de Campos Complejos

#### Procesamiento del Campo "Cell" en archivos Throughput y PrbUsed

Los archivos `Chinalco_Throughput.csv` y `Chinalco_PrbUsed.csv` contienen un campo "Cell" que incluye múltiples piezas de información en un formato como:
```
eNodeB Function Name=QUILLA, Local Cell ID=0, Cell Name=QUILLA_1, eNodeB ID=1, Cell FDD TDD indication=CELL_TDD
```

El procesador extrae automáticamente los siguientes datos de este campo:

| Para throughput_data        | Para prb_usage_data       |
|-----------------------------|---------------------------|
| `enb_fn_name` (QUILLA)      | `cell_id` (QUILLA)        |
| `local_cellid` (0)          | `local_cell_id` (0)       |
| `cellname` (QUILLA_1)       | `cell_name` (QUILLA_1)    |
| `enb_id` (1)                | `enb_id` (1)              |
| `cell_indication` (CELL_TDD)| *(no se almacena)*        |

#### Procesamiento del Campo "APN" en archivos ApnQoS

Los archivos `Chinalco_ApnQoS.csv` contienen un campo "APN" con un formato como:
```
nodeName=ugw, APN=voice-video
```

El procesador extrae automáticamente el valor de `APN` de esta cadena y lo almacena en el campo `apn_name` en la tabla `apn_traffic_data`.

### Manejo de Valores Especiales

El sistema implementa un manejo robusto de valores especiales que pueden aparecer en los archivos CSV:

- **Valores "NIL"**: Cuando aparecen en campos numéricos (como en PrbUsed o Throughput), se convierten automáticamente a 0 o NULL según el contexto.
- **Valores vacíos**: Se procesan adecuadamente con valores predeterminados para evitar errores.
- **Valores no numéricos en campos numéricos**: Se convierten a los tipos apropiados con validación.

Este manejo de valores especiales mejora significativamente la robustez del procesador frente a datos inconsistentes o incompletos.

## Tablas de Base de Datos

El procesador utiliza cuatro tablas principales en el esquema `huawei_lte`:

### huawei_lte.lte_files_metadata

Tabla que registra información sobre cada archivo procesado.

### huawei_lte.apn_traffic_data

Almacena datos de tráfico por APN:

- `apn_name`: Contiene el valor extraído del campo "APN" (por ejemplo, "voice-video", "iot", "heavy-fleet").

### huawei_lte.prb_usage_data

Almacena datos de uso de PRB:

- `cell_id`: Contiene el nombre de la función eNodeB (por ejemplo, "QUILLA", "NATIVIDAD").
- `local_cell_id`: Contiene el ID local de la celda (0, 1, 2).
- `cell_name`: Contiene el nombre específico de la celda (por ejemplo, "QUILLA_1", "NATIVIDAD_3").
- `enb_id`: Contiene el ID del eNodeB.

### huawei_lte.throughput_data

Almacena datos de throughput:

- `enb_fn_name`: Contiene el nombre de la función eNodeB (por ejemplo, "QUILLA", "NATIVIDAD").
- `local_cellid`: Contiene el ID local de la celda (0, 1, 2).
- `cellname`: Contiene el nombre específico de la celda (por ejemplo, "QUILLA_1", "NATIVIDAD_3").
- `enb_id`: Contiene el ID del eNodeB.
- `cell_indication`: Contiene la indicación de tipo de celda (por ejemplo, "CELL_TDD").

## Consultas Útiles para Análisis

### Análisis de Throughput por eNodeB y Celda

```sql
SELECT 
    DATE_TRUNC('day', starttime) AS day,
    enb,
    enb_fn_name, 
    cellname,
    local_cellid,
    MAX(thrp_dl) / 1024 / 1024 AS max_throughput_dl_mbps,
    MAX(thrp_ul) / 1024 / 1024 AS max_throughput_ul_mbps
FROM huawei_lte.throughput_data
WHERE starttime BETWEEN '2025-03-01' AND '2025-03-31'
GROUP BY day, enb, enb_fn_name, cellname, local_cellid
ORDER BY day DESC, max_throughput_dl_mbps DESC;
```

### Análisis de Uso de PRB por Celda

```sql
SELECT 
    DATE_TRUNC('day', start_time) AS day,
    ne_name,
    cell_id,
    cell_name,
    local_cell_id,
    AVG(prb_dl_used_avg) AS avg_dl_prb_usage,
    AVG(prb_ul_used_avg) AS avg_ul_prb_usage
FROM huawei_lte.prb_usage_data
WHERE start_time BETWEEN '2025-03-01' AND '2025-03-31'
GROUP BY day, ne_name, cell_id, cell_name, local_cell_id
ORDER BY day DESC, avg_dl_prb_usage DESC;
```

### Análisis de Tráfico por APN

```sql
SELECT 
    DATE_TRUNC('day', start_time) AS day,
    ne_name,
    apn_name,
    SUM(downlink_traffic_kb + uplink_traffic_kb) / 1024 / 1024 AS total_traffic_gb
FROM huawei_lte.apn_traffic_data
WHERE start_time BETWEEN '2025-03-01' AND '2025-03-31'
GROUP BY day, ne_name, apn_name
ORDER BY day DESC, total_traffic_gb DESC;
```

## Historial de Versiones

- **1.3.0** (Marzo 2025):
    - Mejorado el procesamiento del campo "Cell" para extraer correctamente información de eNodeB y celdas
    - Mejorado el procesamiento del campo "APN" para extraer el valor real de APN
    - Actualizada la documentación con ejemplos de consultas para los nuevos campos
    - Optimizados los casos de manejo de valores especiales y valores nulos

- **1.2.0** (Marzo 2025):
    - Implementado filtrado explícito de archivos (solo ApnQoS, PrbUsed, Throughput)
    - Corregido el mapeo en archivos Throughput (Cell → enb_fn_name)
    - Mejorado el manejo de valores especiales como NIL/NULL
    - Optimizada la integración con Zabbix para métricas detalladas

- **1.1.0** (Marzo 2025):
    - Implementado manejo de nombres de archivo únicos para evitar conflictos
    - Optimización de índices para mejoras de rendimiento
    - Actualización de documentación con detalles completos de base de datos

- **1.0.0** (Febrero 2025):
    - Implementación inicial del procesador
    - Soporte para archivos Chinalco_ApnQoS.csv, Chinalco_PrbUsed.csv y Chinalco_Throughput.csv
    - Esquema de base de datos con particionamiento automático
    - Integración con sistema de monitoreo Zabbix