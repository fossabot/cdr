<?php

namespace Athonet\CDR\Service;

use DateMalformedStringException;
use DateTime;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

class CsvDatabaseProcessor
{
    private const int BATCH_SIZE = 100;

    private CdrHeaderMapper $headerMapper;

    public function __construct(
        private readonly Connection      $connection,
        private readonly LoggerInterface $logger
    )
    {
        $this->headerMapper = new CdrHeaderMapper();
        try {
            $this->fixStatus();
        } catch (Exception $e) {
            $this->logger->error($e->getMessage());
        }

    }

    /**
     * @throws Exception
     */
    public function fixStatus(): void
    {
        $sql = 'update cdr_procesado set estado = 3 where estado =4 and registros = total_filas_insertadas;';
        $this->connection->executeQuery($sql);
        $sql = 'update cdr_procesado set estado = 1 where estado =3 and registros > 0 and total_filas_insertadas is null;';
        $this->connection->executeQuery($sql);
    }

    public function processCsvFile(string $csvPath, array $metadata): array
    {
        $stats = [
            'total_rows' => 0,
            'processed_rows' => 0,
            'duplicate_rows' => 0,
            'errors' => 0
        ];

        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            throw new RuntimeException("Could not open CSV file: $csvPath");
        }

        try {
            // Conjunto para almacenar los hashes y detectar duplicados
            $uniqueHashes = [];

            // Saltamos la línea de cabeceras
            fgetcsv($handle);

            $rows = [];
            while (($row = fgetcsv($handle)) !== false) {
                $stats['total_rows']++;
                // Transformamos la fila
                $transformedRow = $this->transformRow($row, $metadata);
                // Generamos el hash de la fila completa
                $rowHash = hash('sha256', implode('|', $transformedRow));

                // Si el hash ya existe, es una fila duplicada
                if (isset($uniqueHashes[$rowHash])) {
                    $stats['duplicate_rows']++;
                    continue;
                }

                // Registramos el hash como visto
                $uniqueHashes[$rowHash] = true;
                $transformedRow['hash_id'] = $rowHash;

                $this->fillNonNullFields($transformedRow);
                //   if(!empty($transformedRow['DatavolumeFBCUplink']) && !empty($transformedRow['DatavolumeDowlink'])) {
                $rows[] = $transformedRow;
                //  }
            }
            // Procesamos los registros en bloques usando array_chunk
            foreach (array_chunk($rows, self::BATCH_SIZE) as $batch) {
                $result = $this->insertBatch($batch, $metadata['type']);
                $stats['processed_rows'] += $result['inserted'];
                $stats['duplicate_rows'] += $result['ignored'];
            }
            return $stats;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @throws DateMalformedStringException
     */
    private function transformRow(array $csvRow, array $metadata): array
    {
        $transformedRow = [];

        foreach ($this->headerMapper->getDatabaseFields() as $index => $fieldName) {
            $value = $csvRow[$index];

            // Aplicamos transformaciones específicas
            $value = match ($fieldName) {
                'servedMSISDN', 'ServingNodePLMNIdentifier' =>
                $this->invertirPares($value),
                'GWAddress', 'ServingNodeAddress', 'AccessPointNameNI', 'ServedPDPPDNAdress' =>
                str_replace('"', '', $value),
                'RecordOpeningTime', 'TimeOfReport' =>
                $this->convertirFecha($value),
                'DatavolumeFBCUplink', 'DatavolumeDowlink' =>
                $this->transformVolume($value),
                default => $value
            };

            $transformedRow[$fieldName] = $value;
        }

        $transformedRow['sourcefile'] = $metadata['original_file'];

        return $transformedRow;
    }

    private function invertirPares(string $cadena): string
    {
        $nueva = "";
        for ($i = 0; $i < strlen($cadena); $i = $i + 2) {
            if ($i < strlen($cadena) - 1) {
                $parte = substr($cadena, $i, 2);
                $letra1 = $parte[0];
                $letra2 = $parte[1];
                if ($letra1 === "f") {
                    $letra1 = "";
                }
                $parte = $letra2 . $letra1;
                $nueva .= $parte;
            } else {
                $parte = $cadena[$i];
                if ($parte === "f") {
                    $parte = "";
                }
                $nueva .= $parte;
            }
        }
        return $nueva;
    }

    /**
     * @throws DateMalformedStringException
     */
    private function convertirFecha(string $cadena): string
    {

        // Extraemos los primeros 12 caracteres que contienen la fecha completa (YYMMDDHHMMSS)
        $fechaStr = substr($cadena, 0, 12);

        // Dividimos en pares
        $partes = [];
        for ($i = 0; $i < strlen($fechaStr); $i += 2) {
            $partes[] = substr($fechaStr, $i, 2);
        }
        $fecha = '20' . $partes[0] . '-' .
            $partes[1] . '-' .
            $partes[2] . ' ' .
            $partes[3] . ':' .
            $partes[4] . ':' .
            $partes[5];
        $date = new DateTime($fecha, new DateTimeZone('UTC'));
        $date->setTimezone(new DateTimeZone('GMT-5'));

        return $date->format('Y-m-d H:i:s');
    }

    private function transformVolume($value): int
    {
        // Si es null o vacío, retornamos 0
        if ($value === null || $value === '') {
            return 0;
        }

        // Intentamos convertir a entero
        $intValue = filter_var($value, FILTER_VALIDATE_INT);

        // Si la conversión falla, retornamos 0
        if ($intValue === false) {
            return 0;
        }

        return $intValue;
    }

    private function fillNonNullFields(array &$row): void
    {
        // Definir campos y sus valores predeterminados
        $nonNullFieldDefaults = [
            'servedMSISDN' => '0',
            'RecordOpeningTime' => '1900-01-01 00:00:00', // Fecha por defecto
            'GWAddress' => '',
            'ServingNodeAddress' => '',
            'DatavolumeFBCUplink' => 0,
            'DatavolumeDowlink' => 0,
            'TimeOfReport' => '1900-01-01 00:00:00', // Fecha por defecto
            'ServingNodePLMNIdentifier' => '0'
        ];

        // Rellenar campos nulos con valores predeterminados
        foreach ($nonNullFieldDefaults as $field => $defaultValue) {
            // Si el campo no existe o es nulo, asignar valor predeterminado
            if (empty($row[$field])) {
                $row[$field] = $defaultValue;
            }
        }

    }

    /**
     */
    private function insertBatch(array $batch, string $type): array
    {
        if (empty($batch)) {
            return ['inserted' => 0, 'ignored' => 0];
        }

        $columns = array_keys($batch[0]);
        $placeholder = '(' . implode(',', array_fill(0, count($columns), '?')) . ')';
        $placeholders = implode(',', array_fill(0, count($batch), $placeholder));

        // En PostgreSQL podemos usar xmax para detectar conflictos
        $sql = sprintf(
            'WITH inserted AS (
    INSERT INTO CDR_PGW (%s) 
    VALUES %s 
    ON CONFLICT ON CONSTRAINT cdr_pgw_pkey DO NOTHING 
    RETURNING 1 as inserted_flag
) 
SELECT 
    COUNT(*) as inserted,
    %d - COUNT(*) as ignored 
FROM inserted',
            implode(',', $columns),
            $placeholders,
            count($batch)
        );

        $values = [];
        foreach ($batch as $row) {
            foreach ($row as $value) {
                $values[] = $value;
            }
        }

        try {
            $result = $this->connection->executeQuery($sql, $values)->fetchAssociative();

            return [
                'inserted' => (int)($result['inserted'] ?? 0),
                'ignored' => (int)($result['ignored'] ?? 0)
            ];
        } catch (Throwable $e) {
            $this->logger->error('Error inserting batch', [
                'error' => $e->getMessage(),
                'batch_size' => count($batch)
            ]);
            throw new RuntimeException(
                sprintf('Error inserting batch into CDR_PGW: %s', $e->getMessage()),
                0,
                $e
            );
        }
    }
}