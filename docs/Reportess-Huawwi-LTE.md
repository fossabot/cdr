# Manual de Vistas para Sistema de Captura de CDR

## 1. Vista Horaria de Throughput por Celda
**Nombre**: `huawei_lte.mv_hourly_cell_throughput`

**Propósito**: Esta vista materializada almacena datos de rendimiento de red (throughput) agregados por hora para cada celda de la red Huawei LTE.

**Uso**:
- Consultar el throughput horario por celda para un período específico.
- Base para análisis históricos de comportamiento de tráfico de red.
- Fuente para reportes diarios y mensuales de carga de red.

**Columnas principales**:
- `anno`, `mes`, `dia`, `hora`: Componentes de fecha/hora.
- `ne_name`: Nombre del eNodeB (estación base).
- `cell_id`: Identificador de la celda.
- `thrp_bits`: Throughput total (DL+UL) en bits.
- `thrp_bps`: Throughput en bits por segundo.
- `thrp_Mbps`: Throughput en Megabits por segundo.

**Ejemplo de consulta**:
```sql
SELECT * FROM huawei_lte.mv_hourly_cell_throughput
WHERE anno = 2024 AND mes = 10 AND dia = 15
ORDER BY hora, ne_name, cell_id;
```

**Actualización**: Esta vista se actualiza diariamente a través de un proceso programado. Para actualizarla manualmente se ejecuta:
```sql
REFRESH MATERIALIZED VIEW huawei_lte.mv_hourly_cell_throughput;
```

## 2. Vista de Throughput Máximo Diario por Celda
**Nombre**: `huawei_lte.mv_daily_cell_max_throughput`

**Propósito**: Esta vista materializada captura el valor máximo de throughput por día para cada celda, junto con la hora en que ocurrió ese máximo.

**Uso**:
- Análisis de picos de tráfico para planificación de capacidad.
- Identificación de patrones de carga máxima.
- Componente principal para la generación de reportes regulatorios para el MTC.

**Columnas principales**:
- `anno`, `mes`, `dia`: Componentes de fecha.
- `ne_name`: Nombre del eNodeB.
- `cell_id`: Identificador de la celda.
- `hora_max`: Hora del día en que se registró el máximo throughput.
- `thrp_bits`, `thrp_bps`, `thrp_Mbps`: Métricas de throughput máximo.

**Ejemplo de consulta**:
```sql
SELECT * FROM huawei_lte.mv_daily_cell_max_throughput
WHERE anno = 2024 AND mes = 10
ORDER BY dia, ne_name, cell_id;
```

**Actualización**: Esta vista se actualiza diariamente después de `mv_hourly_cell_throughput`. Para actualizarla manualmente se ejecuta:
```sql
REFRESH MATERIALIZED VIEW huawei_lte.mv_daily_cell_max_throughput;
```

## 3. Vista para Reporte MTC Mensual
**Nombre**: `huawei_lte.mv_monthly_mtc_report`

**Propósito**: Esta vista materializada compila todos los datos necesarios para el reporte mensual obligatorio al Ministerio de Transportes y Comunicaciones (MTC), integrando información de throughput máximo con datos de ubicación y especificaciones técnicas de cada celda.

**Uso**:
- Generación directa del reporte regulatorio mensual para el MTC.
- Validación de compliance con requisitos regulatorios.
- Análisis de cobertura y rendimiento por áreas geográficas.

**Columnas principales**:
- `anno`, `mes`, `dia`: Fecha del throughput máximo.
- `estacion`: Nombre de la estación base (eNodeB).
- `cell_id`: Identificador de la celda.
- `hora_max`: Hora del día en que se registró el máximo throughput.
- `thrp_Mbps`: Throughput máximo en Mbps.
- `distrito`, `provincia`: Ubicación geográfica.
- `area`: Área de cobertura.
- `rango`: Clasificación interna.
- `bw`: Ancho de banda asignado.
- `freq`: Frecuencia de operación.

**Ejemplo de consulta**:
```sql
SELECT * FROM huawei_lte.mv_monthly_mtc_report
WHERE anno = 2024 AND mes = 10
ORDER BY provincia, distrito, estacion, cell_id;
```

**Actualización**: Esta vista se actualiza una vez al mes, después del cierre del período. Para actualizarla manualmente se ejecuta:
```sql
REFRESH MATERIALIZED VIEW huawei_lte.mv_monthly_mtc_report;
```

## Flujo del Proceso de Vistas

1. Los datos de CDR se cargan diariamente en la tabla `huawei_lte.throughput_data` a través del sistema de procesamiento.

2. Cada día se actualiza la vista `mv_hourly_cell_throughput` para agregar los datos por hora.

3. Inmediatamente después, se actualiza `mv_daily_cell_max_throughput` para capturar los valores máximos por día.

4. Al final del mes, se actualiza `mv_monthly_mtc_report` para preparar el reporte regulatorio.

5. El equipo técnico genera el archivo Excel o CSV desde `mv_monthly_mtc_report` para enviarlo al MTC.

## Índices y Optimización

Cada vista materializada incluye índices optimizados para mejorar el rendimiento de las consultas:

- `idx_mv_hourly_cell_throughput` (anno, mes, dia, hora, ne_name, cell_id)
- `idx_mv_daily_cell_max_throughput` (anno, mes, dia, ne_name, cell_id)
- `idx_mv_monthly_mtc_report_date` (anno, mes, dia)
- `idx_mv_monthly_mtc_report_cell` (estacion, cell_id)
- `idx_mv_monthly_mtc_report_location` (provincia, distrito)

Estos índices permiten consultas rápidas para diferentes patrones de acceso comunes.

## Consideraciones de Mantenimiento

- Las vistas materializadas ocupan espacio en disco adicional, pero ofrecen un rendimiento significativamente mejor que las consultas ad-hoc.
- El proceso de actualización (`REFRESH`) puede ser intensivo en recursos, por lo que se recomienda programarlo en horarios de baja actividad.
- Para actualizaciones manuales fuera de la programación regular, se debe seguir el orden correcto: primero `mv_hourly_cell_throughput`, luego `mv_daily_cell_max_throughput`, y finalmente `mv_monthly_mtc_report`.
- Verificar regularmente el espacio disponible en la base de datos y considerar archivar vistas materializadas históricas según la política de retención.