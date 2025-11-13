# Proyecto 3: Procesamiento y Análisis de CDRs

## 1. Introducción

Este proyecto tiene como objetivo mejorar el procesamiento y análisis de los registros CDR (Call Detail Records) para proporcionar información valiosa a través de APIs de consulta, sumarización de consumo, y seguimiento de sesiones. El sistema generará tablas especializadas para datos de sesión y consumo que alimentarán diferentes vistas y APIs.

## 2. Antecedentes

El sistema actual procesa CDRs de datos provenientes de PGWs, pero requiere una mejora en la capacidad de análisis y generación de estadísticas. Se necesitan APIs específicas para consultas sobre sesiones, consumo y registros detallados.

## 3. Alcance

El proyecto abarca el procesamiento de los CDRs para generar dos fuentes principales de información:

1. **Sesiones**: Registrar los cambios en campos críticos (IMSI, PGW, SGW, etc.)
2. **Consumo**: Sumarizar el consumo por IMSI y Charging ID

También incluye la implementación de APIs de consulta y la integración con sistemas externos (HSS, SIG) para obtener información adicional.

## 4. Requerimientos Técnicos

### 4.1. Procesamiento de Tablas CDR

#### 4.1.1. Tabla de Sesiones
Debe registrar cambios en los siguientes campos:
- IMSI
- PGW (PGW DOLPHIN)
- SGW (SGW Operador)
- APN
- IP SESIÓN (IP cliente)
- MSISDN (número celular)
- PLMN (Operador)
- IMEI (imei equipo)
- CELDA (Celda Operador)
- TECNOLOGÍA (tecnología)
- FECHA (fecha de registro)
- FILE (archivo de registro)

#### 4.1.2. Tabla de Consumo
Debe sumarizar:
- IMSI
- PGW
- APN
- MSISDN
- PLMN
- TECNOLOGÍA
- ID consumo (id de sesión de consumo)
- FECHA INICIO REG (fecha inicio de sesión)
- FECHA (fecha de registro)
- DURACIÓN REG (duración de registro, acumulativo)
- QOS (QoS de registro)
- Consumo UP (bits)
- Consumo DOWN (bits)
- Consumo UP (Mbits)
- Consumo DOWN (Mbits)

### 4.2. APIs de Consulta

Se requieren cuatro APIs principales:

1. **API Consulta Sesión (IMSI/MSISDN)**:
    - Consulta por IMSI, devuelve los demás campos
    - Si se agrega tiempo (IMSI), devuelve registros en el rango por fecha

2. **API Consulta Consumo (IMSI/MSISDN)**:
    - Consulta por IMSI, devuelve el consumo del día
    - Si se agrega fecha, devuelve consumo desde esa fecha hasta lo actual

3. **API Consulta Registros (IMSI/MSISDN)**:
    - Consulta por IMSI, devuelve registros CDR en bruto en un rango de tiempo

4. **API Consumo Estadísticos (TODOS)**:
    - Consulta por IMSI y rango de fecha, devuelve consumo del rango
    - Consulta por campos adicionales (PGW, APN, PLMN, TECNOLOGÍA)

### 4.3. Vistas y Procesos Automatizados

#### 4.3.1. Tablas y Vistas
- **cdr_imsi_real_time**: Actualizada por trigger desde cdr_pgw
- **consumo_dia**: Actualizada cada 2 min, se limpia a las 5AM diariamente
- **cdr_pgw_RealTime_est**: Generada por proceso de resumen
- **cdr_pgw_file_est**: Generada por proceso de paginación

#### 4.3.2. Procesos Automatizados
- **Limpia Tabla**: `/usr/local/DATA/cdr-scripts/cierre_cdr_dia_history2.php` (5:00 AM)
- **Copia TACS**: `/usr/local/DATA/cdr-scripts/TACSsync.sh` (5:00 AM)
- **Validación IMEI**: `/usr/local/DATA/cdr-scripts/valida_imei_impi.php-bitacora` (c/2min)
- **Validación Consumo**: `/usr/local/DATA/cdr-scripts/valida_cdr_datos.php` (c/2min)

### 4.4. Integración con Sistemas Externos
- **HSS - vivo**: Para validación de usuarios
- **SIG - Proceso**: Para control de consumo y límites
- **Bitacora**: Para registro de eventos

## 5. Arquitectura de la Solución

### 5.1. Componentes Involucrados
- **CDR Process**: Proceso principal que recibe CDRs de PGWs
- **Trigger (insert)**: Activador que actualiza las tablas de análisis
- **Tablas de Análisis**: cdr_imsi_real_time, consumo_dia, etc.
- **Procesos de Validación**: Validación de IMEI, consumo, etc.
- **APIs**: Servicios de consulta

### 5.2. Flujo de Datos
1. Los CDRs llegan de los PGWs al CDR Process
2. El trigger actualiza las tablas cdr_imsi_real_time y consumo_dia
3. Los procesos de resumen y paginación generan las tablas adicionales
4. Las APIs consultan estas tablas para proporcionar datos
5. Los sistemas externos (HSS, SIG) se integran para validación y control

### 5.3. Estructura de CDR PGW
El sistema procesará registros CDR con campos como:
- idcdrpgw
- serverimsi
- gwaddress_ipbinaryaddress_ipbinv4address
- chargingid
- accesspointnameni
- recordopeningtime
- duration
- servedmsisdn
- datavolumefbcuplink
- datavolumedowlink
- timeofreport
- sourcefile
- hash_id

## 6. Consideraciones de Implementación

### 6.1. Manejo de Datos
- Implementar triggers para actualización en tiempo real
- Garantizar limpieza de datos temporales a las 5AM
- Optimizar consultas para rendimiento adecuado

### 6.2. Control de Límites
- Implementar sistema de notificación para límites de consumo
- Integrar con SIG para planes y políticas

### 6.3. Ejemplo de Consumo
```
IMSI1
PGW1
APN1
PLMN1
4G
IDCONSUMO1
FechaInicioCOnsumo1
9
5000000 bits (UP)
6000000 bits (DOWN)
5 Mbits
6 Mbits
270 segundos (120+120+30)
```

## 7. Entregables

### 7.1. Componentes de Software
- Triggers y procedimientos almacenados
- APIs de consulta implementadas
- Procesos de limpieza y validación

### 7.2. Documentación
- Diccionario de datos
- Especificación de APIs
- Manual de mantenimiento

### 7.3. Pruebas
- Pruebas de rendimiento de consultas
- Validación de integridad de datos
- Verificación de procesos automáticos

## 8. Referencias

- Diagramas de procesos actuales
- Estructura de tablas existentes
- Ejemplo de CDR PGW