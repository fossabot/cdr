# Proyecto 1: Integración de Softswitch 2 (SIP)

## 1. Introducción

Este proyecto tiene como objetivo integrar un segundo Softswitch (Softswitch 2) al sistema actual de recopilación y procesamiento de CDR (Call Detail Records). El Softswitch 2 operará en configuración 1+1 con el Softswitch 1 existente, actuando como respaldo y permitiendo alta disponibilidad del servicio.

## 2. Antecedentes

Actualmente, el sistema procesa CDRs de llamadas SIP provenientes de un único Softswitch. Se ha implementado un segundo Softswitch que necesita ser integrado al sistema de procesamiento existente para asegurar redundancia y alta disponibilidad.

## 3. Alcance

El proyecto abarca la integración del Softswitch 2 al sistema de procesamiento de CDRs, incluyendo:
- Acceso y recopilación de archivos CDR del nuevo servidor
- Procesamiento de estos archivos siguiendo el flujo actual
- Almacenamiento en la tabla cdr_calls existente
- Implementación de un mecanismo para diferenciar el origen de los registros

## 4. Requerimientos Técnicos

### 4.1. Información de Acceso
- **IP/Puerto**: 172.30.1.132:11690
- **Usuario/Contraseña**: root/$d0lph1n$t3tr4$

### 4.2. Localización de Datos
- **Repositorio**: /usr/local/DATA/CDR/
- **Archivo de CDR**: Master.YYYYMMDD
- **Generación**: Diaria (a medianoche)

### 4.3. Requerimientos Específicos
- Agregar CDR del Softswitch 2 en la base de datos cdr_calls (misma tabla que Softswitch 1)
- Implementar un campo o tag para diferenciar el origen de los registros (Softswitch 1 vs Softswitch 2)
- Reutilizar el proceso actual implementado para Softswitch 1
- Mantener compatibilidad con los reportes y procesos existentes

### 4.4. Especificaciones de Datos
El formato de los archivos CDR del Softswitch 2 es idéntico al formato actual del Softswitch 1:

**Ejemplo de registros CDR**:
```
51926360551,"984006623","51920933094","inbound-26-roaming-22","""984006623"" <984006623>","PJSIP/provider-bitel-0000000f","PJSIP/omv-movistar-lima-00000010","Dial","PJSIP/51920933094@omv-movistar-lima","2025-05-01 07:56:59",,"2025-05-01 07:57:00",1,0,"NO ANSWER",...
```

## 5. Arquitectura de la Solución

### 5.1. Componentes Involucrados
- **SIP Softswitch 1**: Servidor actual
- **SIP Softswitch 2**: Nuevo servidor (172.30.1.132:11690)
- **CSV Processor**: Componente que procesa los archivos Master.YYYYMMDD
- **PostgreSQL**: Bases de datos (203, 204, 209) donde se almacenan los registros procesados

### 5.2. Flujo de Datos
1. El Softswitch 2 genera archivos CSV diarios (Master.YYYYMMDD)
2. El CSV Processor accede al Softswitch 2 y recupera estos archivos
3. El procesador analiza y transforma los datos
4. Los registros se insertan en la tabla cdr_calls con un identificador de origen
5. Los datos quedan disponibles para consultas y reportes

## 6. Consideraciones de Implementación

### 6.1. Modificaciones a Realizar
- Actualizar el CSV Processor para conectarse al Softswitch 2
- Modificar la estructura de la tabla cdr_calls para incluir un campo de origen
- Adaptar los procesos de reporte para considerar el nuevo origen

### 6.2. Opciones Futuras (No incluidas en el alcance actual)
- Cambiar el proceso de recolección de diario a tiempo real

## 7. Entregables

- Scripts actualizados para conectarse al Softswitch 2
- Documentación de cambios en la base de datos
- Pruebas de integración
- Manual de operación actualizado

## 8. Referencias

- Documentación del sistema actual de procesamiento de CDR
- Especificaciones técnicas del Softswitch 2
- Formatos de archivo Master.YYYYMMDD