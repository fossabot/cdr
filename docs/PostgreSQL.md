# Documentación PostgreSQL CDR

## 1. Estructura de Tablas

### cdr_pgw
Almacena registros CDR del PGW (Packet Gateway).
- Particionada por `recordopeningtime`
- PK: (recordopeningtime, hash_id)
- Campos principales:
    - serverimsi: IMSI del suscriptor
    - datavolumefbcuplink: Volumen de datos subida
    - datavolumedowlink: Volumen de datos bajada
    - timeofreport: Timestamp del reporte

### cdr_sgw
Almacena registros CDR del SGW (Serving Gateway).
- Particionada por `recordopeningtime`
- PK: (recordopeningtime, idcdrsgw)
- Campos principales:
    - serverimsi: IMSI del suscriptor
    - datavolumegprsuplink: Volumen datos subida
    - datavolumegprsdownlink: Volumen datos bajada

### cdr_calls
Registros de llamadas.
- Índices: BRIN y B-tree sobre calldate
- Campos principales:
    - calldate: Timestamp de la llamada
    - src: Origen
    - dst: Destino
    - duration: Duración
    - billsec: Tiempo facturable

### cdr_smsc
Registros de mensajes SMS.
- Índice B-tree sobre date_time
- Campos principales:
    - sms_type: Tipo de SMS
    - date_time: Timestamp
    - origin: Origen
    - destination: Destino

### cdr_procesado
Control de procesamiento CDR.
- PK: idcdr
- Unique: (descripcionorigen, descripcioncdr)
- Estados:
    - 0: Pendiente
    - 1: Convertido
    - 2: En Proceso
    - 3: Completado
    - 4: Error Conversión
    - 5: Error Inserción

## 2. Schemas y Particionamiento

### Schemas Requeridos
```sql
-- Crear schemas para particiones
CREATE SCHEMA partitions_pgw;
CREATE SCHEMA partitions_sgw;

-- Asignar permisos
GRANT USAGE ON SCHEMA partitions_pgw TO username;
GRANT USAGE ON SCHEMA partitions_sgw TO username;
```

### Función de Particionamiento
```sql
CREATE OR REPLACE FUNCTION public.create_monthly_partitions(
    start_date date, 
    end_date date
)
RETURNS void
LANGUAGE plpgsql
AS $function$
DECLARE
    curr_date DATE := start_date;
    partition_name TEXT;
    next_month DATE;
BEGIN
    WHILE curr_date < end_date LOOP
        next_month := curr_date + INTERVAL '1 month';

        -- Crear partición para cdr_pgw
        partition_name := 'partitions_pgw.cdr_pgw_y' || 
                         TO_CHAR(curr_date, 'YYYY') || 
                         'm' || 
                         TO_CHAR(curr_date, 'MM');
        
        EXECUTE format(
            'CREATE TABLE %I PARTITION OF cdr_pgw 
             FOR VALUES FROM (%L) TO (%L)',
            partition_name, 
            curr_date, 
            next_month
        );

        -- Crear partición para cdr_sgw
        partition_name := 'partitions_sgw.cdr_sgw_y' || 
                         TO_CHAR(curr_date, 'YYYY') || 
                         'm' || 
                         TO_CHAR(curr_date, 'MM');
        
        EXECUTE format(
            'CREATE TABLE %I PARTITION OF cdr_sgw 
             FOR VALUES FROM (%L) TO (%L)',
            partition_name, 
            curr_date, 
            next_month
        );

        curr_date := next_month;
    END LOOP;
END;
$function$;
```

### Uso de la Función

### Función create_monthly_partitions
```sql
SELECT create_monthly_partitions(
  start_date := '2024-01-01'::date,
  end_date := '2025-01-01'::date
);
```

Crea particiones mensuales para:
- cdr_pgw en esquema partitions_pgw
- cdr_sgw en esquema partitions_sgw

Convención nombres:
```
partitions_pgw.cdr_pgw_yYYYYmMM
partitions_sgw.cdr_sgw_yYYYYmMM
```

## 3. Backup y Restore

### Backup Completo
```bash
pg_dump -h localhost -U username -Fc -f backup_full.dump dbname
```

### Backup por Partición
```bash
pg_dump -h localhost -U username -t 'partitions_pgw.cdr_pgw_y202401*' \
  -t 'partitions_sgw.cdr_sgw_y202401*' -Fc -f backup_202401.dump dbname
```

### Backup Tablas No Particionadas
```bash
pg_dump -h localhost -U username \
  -t cdr_calls -t cdr_smsc -t cdr_procesado \
  -Fc -f backup_other.dump dbname
```

### Restore Completo
```bash
pg_restore -h localhost -U username -d dbname backup_full.dump
```

### Restore Específico
```bash
# Restaurar estructura
pg_restore -h localhost -U username -d dbname \
  --section=pre-data backup_full.dump

# Restaurar particiones
pg_restore -h localhost -U username -d dbname \
  -t 'partitions_pgw.cdr_pgw_y202401*' backup_202401.dump

# Restaurar índices
pg_restore -h localhost -U username -d dbname \
  --section=post-data backup_full.dump
```

## 4. Consideraciones Importantes

### Para Backup
- Usar formato custom (-Fc)
- Backup separado para tablas particionadas
- Incluir --blobs si hay datos binarios
- Considerar --jobs para paralelo

### Para Restore
1. Restaurar pre-data (esquemas, tablas)
2. Restaurar datos por partición
3. Restaurar post-data (índices, constraints)

### Mantenimiento Particiones
- Crear particiones con 3 meses anticipación
- Programar limpieza particiones antiguas
- Monitorear tamaño particiones

### Rendimiento
- BRIN vs B-tree según volumen
- Partition pruning en queries
- Índices por partición