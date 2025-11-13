<?php

namespace Athonet\CDR\Hydrator;

use Laminas\Hydrator\ReflectionHydrator;

class CdrProcesadoHydrator extends ReflectionHydrator
{
    public function extract(object $object): array
    {
        return [
            'idcdr' => $object->getIdcdr(),
            'descripcioncdr' => $object->getDescripcioncdr(),
            'descripcionorigen' => $object->getDescripcionorigen(),
            'origenip' => $object->getOrigenip(),
            'estado' => $object->getEstado(),
            'fecha' => $object->getFecha(),
            'registros' => $object->getRegistros(),
            'fecha_creacion_cdr' => $object->getFechaCreacionCdr(),
            'fecha_conversion_csv' => $object->getFechaConversionCsv(),
            'fecha_inicio_proceso' => $object->getFechaInicioProceso(),
            'fecha_fin_proceso' => $object->getFechaFinProceso(),
            'total_filas_csv' => $object->getTotalFilasCsv(),
            'total_filas_insertadas' => $object->getTotalFilasInsertadas()
        ];
    }

    public function hydrate(array $data, object $object)
    {
        if (isset($data['idcdr'])) $object->setIdcdr($data['idcdr']);
        if (isset($data['descripcioncdr'])) $object->setDescripcioncdr($data['descripcioncdr']);
        if (isset($data['descripcionorigen'])) $object->setDescripcionorigen($data['descripcionorigen']);
        if (isset($data['origenip'])) $object->setOrigenip($data['origenip']);
        if (isset($data['estado'])) $object->setEstado($data['estado']);
        if (isset($data['fecha'])) $object->setFecha($data['fecha']);
        if (isset($data['registros'])) $object->setRegistros($data['registros']);
        if (isset($data['fecha_creacion_cdr'])) $object->setFechaCreacionCdr($data['fecha_creacion_cdr']);
        if (isset($data['fecha_conversion_csv'])) $object->setFechaConversionCsv($data['fecha_conversion_csv']);
        if (isset($data['fecha_inicio_proceso'])) $object->setFechaInicioProceso($data['fecha_inicio_proceso']);
        if (isset($data['fecha_fin_proceso'])) $object->setFechaFinProceso($data['fecha_fin_proceso']);
        if (isset($data['total_filas_csv'])) $object->setTotalFilasCsv($data['total_filas_csv']);
        if (isset($data['total_filas_insertadas'])) $object->setTotalFilasInsertadas($data['total_filas_insertadas']);

        return $object;
    }
}