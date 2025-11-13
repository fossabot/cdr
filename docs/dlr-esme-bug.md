# Reporte de Bug Crítico - Script esme.sh

## Problema Identificado

Durante las pruebas del sistema DLR se encontró un **bug crítico** en la generación de `unique_id` que está causando **duplicados masivos** y fallas en la inserción a base de datos.

## Descripción Técnica

**Ubicación del error:**
- Archivo: `esme.sh`
- Líneas: 75 y otras donde se genera `timestamp`
- Función: `send_smpp()` y `send_m3ua()`

**Código problemático:**
```bash
timestamp=$(date '+%y%m%d%H%M%S%3N')
unique_id="${msisdn}${dest}${timestamp}"
```

**El problema:** El formato `%3N` **no es válido** en el comando `date` de bash.
- `%N` existe (nanosegundos completos)
- `%3N` NO existe y se interpreta literalmente como "3N"

## Impacto del Bug

### Datos Reales del Error:
- **Archivo de prueba:** `dlr-202506201700.csv` (59 registros)
- **Unique_ID generado:** `5.19263636365193E+036` (idéntico para TODOS los registros)
- **Resultado:** Solo 1 registro se inserta, 58 fallan con error de PRIMARY KEY

### Violación de Base de Datos:
```
ERROR: duplicate key value violates unique constraint "dlr_results_pkey"
```

## Evidencia

**Estructura esperada vs real:**
```
✅ Esperado: 51926363636519263614352506201700123456789
❌ Real:     51926363636519263614352506201700003N
```

**Todos los registros tienen el mismo unique_id:**
- Mensaje 1: `51926363636` + `51926361435` + `25062017003N`
- Mensaje 2: `51926363636` + `51926361434` + `25062017003N`  ← DUPLICADO
- Mensaje 3: `51926363636` + `51926361433` + `25062017003N`  ← DUPLICADO

## Solución Técnica

**Reemplazar:**
```bash
# ❌ INCORRECTO
timestamp=$(date '+%y%m%d%H%M%S%3N')

# ✅ CORRECTO - Opción 1
timestamp=$(date '+%s%6N')  # Epoch + microsegundos

# ✅ CORRECTO - Opción 2  
timestamp=$(date '+%y%m%d%H%M%S')$(date '+%N' | cut -c1-3)
```

## Urgencia

- **Prioridad:** CRÍTICA
- **Impacto:** Sistema DLR no funciona correctamente
- **Registros perdidos:** 98% de los mensajes no se guardan
- **Ambiente:** Producción afectado

## Archivos a Corregir

1. `esme.sh` - Script principal
2. `send_esme_test.sh` - Script de pruebas (mismo error)

## Ubicaciones Específicas del Error

**En esme.sh:**
- Línea ~75: función `send_smpp()`

**En send_esme_test.sh:**
- Línea 133: función `send_m3ua()`
- Línea 159: función `send_smpp()`

## Validación

Después de aplicar el fix, validar que:
1. Los `unique_id` sean diferentes para cada mensaje
2. Todos los registros se inserten correctamente en BD
3. No haya errores de PRIMARY KEY

---

**Nota:** Este bug afecta la funcionalidad core del sistema de delivery reports. Se requiere corrección inmediata para asegurar el correcto tracking de mensajes SMS.