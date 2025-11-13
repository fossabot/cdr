# Documentación: Función para Crear Particiones Mensuales

## Script de Creación

```sql
CREATE OR REPLACE FUNCTION public.create_monthly_partitions_for_all_tables(
    start_date_str TEXT, 
    end_date_str TEXT
) RETURNS TABLE (
    schema_name TEXT,
    table_name TEXT,
    partition_name TEXT,
    start_range TIMESTAMP,
    end_range TIMESTAMP,
    status TEXT
) AS $$
DECLARE
    partition_tables RECORD;
    part_boundary TEXT;
    part_column TEXT;
    current_year INT;
    current_month INT;
    end_year INT;
    end_month INT;
    start_date TIMESTAMP;
    end_date TIMESTAMP;
    partition_name TEXT;
    partition_exists BOOLEAN;
    sql_command TEXT;
    is_timestamp_with_tz BOOLEAN;
BEGIN
    -- Validate date format (YYYY-MM)
    IF start_date_str !~ '^[0-9]{4}-[0-9]{2}$' OR end_date_str !~ '^[0-9]{4}-[0-9]{2}$' THEN
        RAISE EXCEPTION 'Invalid date format. Please use YYYY-MM format.';
    END IF;
    
    -- Extract year and month
    current_year := CAST(split_part(start_date_str, '-', 1) AS INT);
    current_month := CAST(split_part(start_date_str, '-', 2) AS INT);
    end_year := CAST(split_part(end_date_str, '-', 1) AS INT);
    end_month := CAST(split_part(end_date_str, '-', 2) AS INT);
    
    -- Validate month range (1-12)
    IF current_month < 1 OR current_month > 12 OR end_month < 1 OR end_month > 12 THEN
        RAISE EXCEPTION 'Month must be between 1 and 12.';
    END IF;
    
    -- Validate start date is not after end date
    IF current_year > end_year OR (current_year = end_year AND current_month > end_month) THEN
        RAISE EXCEPTION 'Start date cannot be after end date.';
    END IF;

    -- Query all partitioned tables and their partition column info
    FOR partition_tables IN 
        WITH partition_info AS (
            SELECT 
                n.nspname AS schema_name,
                c.relname AS table_name,
                pg_get_partkeydef(c.oid) AS partition_key
            FROM pg_class c
            JOIN pg_namespace n ON n.oid = c.relnamespace
            WHERE c.relkind = 'p' -- partitioned table
            AND n.nspname IN ('airspan_lte', 'huawei_lte', 'mcptt_cdr', 'huawei_oss')
        )
        SELECT 
            pi.schema_name,
            pi.table_name,
            pi.partition_key,
            -- Extract the partition column and handle quoted identifiers
            CASE 
                WHEN position('"' in pi.partition_key) > 0 
                THEN substring(pi.partition_key FROM '"([^"]*)"')
                ELSE substring(pi.partition_key FROM 'RANGE\s*\(\s*([^)\s]*)')
            END AS partition_column,
            -- Get column data type
            CASE WHEN a.attname IS NOT NULL AND t.typname = 'timestamptz' THEN true ELSE false END AS is_timestamptz
        FROM partition_info pi
        LEFT JOIN pg_attribute a ON a.attrelid = (pi.schema_name || '.' || pi.table_name)::regclass 
            AND a.attname = (
                CASE 
                    WHEN position('"' in pi.partition_key) > 0 
                    THEN substring(pi.partition_key FROM '"([^"]*)"')
                    ELSE substring(pi.partition_key FROM 'RANGE\s*\(\s*([^)\s]*)')
                END
            )
        LEFT JOIN pg_type t ON a.atttypid = t.oid
        ORDER BY pi.schema_name, pi.table_name
    LOOP
        -- Loop through each month in the date range
        WHILE (current_year < end_year OR (current_year = end_year AND current_month <= end_month)) LOOP
            -- Calculate start and end dates for the partition
            start_date := make_date(current_year, current_month, 1)::TIMESTAMP;
            
            -- Calculate end date (first day of next month)
            IF current_month = 12 THEN
                end_date := make_date(current_year + 1, 1, 1)::TIMESTAMP;
            ELSE
                end_date := make_date(current_year, current_month + 1, 1)::TIMESTAMP;
            END IF;
            
            -- Format the partition name based on schema convention
            partition_name := partition_tables.table_name || '_y' || current_year || 'm' || LPAD(current_month::TEXT, 2, '0');
            
            -- Check if partition already exists
            SELECT EXISTS (
                SELECT 1
                FROM pg_class c
                JOIN pg_namespace n ON n.oid = c.relnamespace
                WHERE n.nspname = partition_tables.schema_name
                AND c.relname = partition_name
            ) INTO partition_exists;
            
            -- Create partition if it doesn't exist
            IF NOT partition_exists THEN
                BEGIN
                    -- Handle quotes for column names that are reserved words
                    part_column := CASE 
                        WHEN partition_tables.partition_column IN ('timestamp', 'date', 'user', 'group', 'order', 'references')
                        THEN '"' || partition_tables.partition_column || '"'
                        ELSE partition_tables.partition_column
                    END;
                    
                    -- Apply timezone handling if needed
                    IF partition_tables.is_timestamptz THEN
                        sql_command := format(
                            'CREATE TABLE %I.%I PARTITION OF %I.%I FOR VALUES FROM (%L::timestamptz) TO (%L::timestamptz)',
                            partition_tables.schema_name,
                            partition_name,
                            partition_tables.schema_name,
                            partition_tables.table_name,
                            start_date,
                            end_date
                        );
                    ELSE
                        sql_command := format(
                            'CREATE TABLE %I.%I PARTITION OF %I.%I FOR VALUES FROM (%L) TO (%L)',
                            partition_tables.schema_name,
                            partition_name,
                            partition_tables.schema_name,
                            partition_tables.table_name,
                            start_date,
                            end_date
                        );
                    END IF;
                    
                    RAISE NOTICE 'Executing: %', sql_command;
                    EXECUTE sql_command;
                    
                    -- Return information about created partition
                    schema_name := partition_tables.schema_name;
                    table_name := partition_tables.table_name;
                    start_range := start_date;
                    end_range := end_date - INTERVAL '1 microsecond';
                    status := 'Created';
                    RETURN NEXT;
                EXCEPTION WHEN OTHERS THEN
                    -- Return error information
                    schema_name := partition_tables.schema_name;
                    table_name := partition_tables.table_name;
                    start_range := start_date;
                    end_range := end_date - INTERVAL '1 microsecond';
                    status := 'Error: ' || SQLERRM;
                    RETURN NEXT;
                END;
            ELSE
                -- Return information that partition already exists
                schema_name := partition_tables.schema_name;
                table_name := partition_tables.table_name;
                start_range := start_date;
                end_range := end_date - INTERVAL '1 microsecond';
                status := 'Already exists';
                RETURN NEXT;
            END IF;
            
            -- Move to next month
            IF current_month = 12 THEN
                current_year := current_year + 1;
                current_month := 1;
            ELSE
                current_month := current_month + 1;
            END IF;
        END LOOP;
        
        -- Reset to start date for next table
        current_year := CAST(split_part(start_date_str, '-', 1) AS INT);
        current_month := CAST(split_part(start_date_str, '-', 2) AS INT);
    END LOOP;
    
    RETURN;
END;
$$ LANGUAGE plpgsql;
```

## Descripción General

La función `public.create_monthly_partitions_for_all_tables` es una herramienta de administración de base de datos que automatiza la creación de particiones mensuales para todas las tablas particionadas en los esquemas relevantes del sistema CDR. Esta función verifica la existencia de particiones antes de crearlas, evitando errores por duplicación.

## Propósito

El particionamiento de tablas por rango de fechas es crucial para:

- Mejorar el rendimiento de consultas con grandes volúmenes de datos
- Facilitar el mantenimiento de datos históricos
- Optimizar operaciones de eliminación de datos antiguos
- Reducir tiempos de respuesta en consultas que filtran por fecha

Esta función automatiza el proceso, eliminando la necesidad de crear manualmente cada partición y reduciendo el riesgo de errores humanos.

## Funcionamiento

La función:

1. Identifica todas las tablas particionadas en los esquemas especificados
2. Extrae información sobre la columna de particionamiento y su tipo de datos
3. Para cada tabla y cada mes en el rango de fechas especificado:
    - Genera un nombre de partición siguiendo la convención `tabla_yYYYYmMM`
    - Verifica si la partición ya existe
    - Crea la partición si no existe
    - Maneja correctamente palabras reservadas como "timestamp"
    - Aplica el formato correcto según el tipo de datos (con o sin zona horaria)

## Parámetros

| Parámetro | Tipo | Descripción | Formato |
|-----------|------|-------------|---------|
| `start_date_str` | TEXT | Fecha de inicio para la generación de particiones | YYYY-MM (ej: "2024-01") |
| `end_date_str` | TEXT | Fecha de fin para la generación de particiones | YYYY-MM (ej: "2024-12") |

## Valores de Retorno

La función devuelve una tabla con la siguiente información para cada operación:

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `schema_name` | TEXT | Nombre del esquema de la tabla |
| `table_name` | TEXT | Nombre de la tabla particionada |
| `partition_name` | TEXT | Nombre de la partición (generada o existente) |
| `start_range` | TIMESTAMP | Fecha/hora de inicio del rango de la partición |
| `end_range` | TIMESTAMP | Fecha/hora de fin del rango de la partición |
| `status` | TEXT | Estado de la operación: "Created", "Already exists" o mensaje de error |

## Esquemas Soportados

La función está configurada para trabajar con los siguientes esquemas:

- `airspan_lte` - Datos de tráfico Airspan LTE
- `huawei_lte` - Datos de tráfico Huawei LTE
- `mcptt_cdr` - Datos de CDR MCPtt
- `huawei_oss` - Datos de alertas Huawei OSS

## Ejemplos de Uso

### Crear particiones para un año completo

```sql
SELECT * FROM public.create_monthly_partitions_for_all_tables('2024-01', '2024-12');
```

### Crear particiones para un trimestre específico

```sql
SELECT * FROM public.create_monthly_partitions_for_all_tables('2024-04', '2024-06');
```

### Crear particiones para datos históricos

```sql
SELECT * FROM public.create_monthly_partitions_for_all_tables('2023-01', '2023-12');
```

## Automatización con Cron

Se recomienda programar la ejecución mensual de esta función para crear automáticamente las particiones del mes siguiente. Esto se puede configurar como una tarea cron:

```bash
# Ejecutar el primer día de cada mes a las 02:00 AM
0 2 1 * * postgres psql -d nombre_base_datos -c "SELECT * FROM public.create_monthly_partitions_for_all_tables(to_char(current_date, 'YYYY-MM'), to_char(current_date + interval '3 months', 'YYYY-MM'));" >> /var/log/postgres/partition_creation.log 2>&1
```

## Solución de Problemas Comunes

### Errores de Permisos

Si aparecen errores relacionados con permisos:

```
ERROR: permission denied for schema [esquema]
```

Asegúrese de que el usuario que ejecuta la función tenga permisos CREATE en todos los esquemas relevantes.

### Errores de Partición Existente

Si el error indica que la partición ya existe (a pesar de que la función debería evitar este error):

```
ERROR: relation "[esquema].[nombre_partición]" already exists
```

Esto podría indicar una inconsistencia en el catálogo de PostgreSQL. Verifique manualmente la existencia de la partición:

```sql
SELECT * FROM pg_class c
JOIN pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname = '[esquema]' AND c.relname = '[nombre_partición]';
```

### Errores en la Columna de Particionamiento

Si aparecen errores relacionados con la columna de particionamiento:

```
ERROR: cannot resolve type of partition column
```

Verifique que la función esté interpretando correctamente los nombres de columna y tipos de datos:

```sql
SELECT a.attname, t.typname
FROM pg_attribute a
JOIN pg_type t ON a.atttypid = t.oid
WHERE a.attrelid = '[esquema].[tabla]'::regclass;
```

## Mantenimiento

Esta función no crea índices en las particiones automáticamente. Si es necesario, los índices deben crearse manualmente o mediante una función separada. Además, considere implementar políticas de retención para eliminar o archivar particiones antiguas cuando ya no sean necesarias.

## Notas Adicionales

- Las particiones se crean con el rango desde el primer día del mes a las 00:00:00 hasta el primer día del siguiente mes a las 00:00:00.
- Para mostrar todas las particiones existentes, puede usar:

```sql
SELECT
    nmsp_parent.nspname AS esquema,
    parent.relname AS tabla_principal,
    child.relname AS particion
FROM pg_inherits
JOIN pg_class parent ON pg_inherits.inhparent = parent.oid
JOIN pg_class child ON pg_inherits.inhrelid = child.oid
JOIN pg_namespace nmsp_parent ON nmsp_parent.oid = parent.relnamespace
JOIN pg_namespace nmsp_child ON nmsp_child.oid = child.relnamespace
WHERE nmsp_parent.nspname IN ('airspan_lte', 'huawei_lte', 'mcptt_cdr', 'huawei_oss')
ORDER BY 1, 2, 3;
```