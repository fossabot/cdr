-- Crear esquema para Huawei LTE
CREATE SCHEMA IF NOT EXISTS huawei_lte;

-- Tabla de metadatos para archivos LTE (estructura común)
CREATE TABLE huawei_lte.lte_files_metadata (
                                               id serial4 NOT NULL,
                                               filename varchar(255) NOT NULL,
                                               file_date date NOT NULL,
                                               file_size int8 NOT NULL,
                                               processed_at timestamp DEFAULT CURRENT_TIMESTAMP NULL,
                                               status varchar(50) NOT NULL,
                                               records_total int4 DEFAULT 0 NULL,
                                               records_inserted int4 DEFAULT 0 NULL,
                                               records_error int4 DEFAULT 0 NULL,
                                               processing_time_seconds numeric(10, 2) DEFAULT 0 NULL,
                                               error_message text NULL,
                                               md5_hash varchar(32) NULL,
                                               CONSTRAINT lte_files_metadata_filename_key UNIQUE (filename),
                                               CONSTRAINT lte_files_metadata_pkey PRIMARY KEY (id)
);

-- Tabla para datos de Throughput (Chinalco_Throughput.csv)
CREATE TABLE huawei_lte.throughput_data (
                                            id serial4 NOT NULL,
                                            start_time timestamptz NOT NULL,
                                            period_minutes int2 NOT NULL,
                                            ne_name text NOT NULL,
                                            cell_id text NOT NULL,
                                            throughput_dl_bits bigint DEFAULT 0,
                                            throughput_ul_bits bigint DEFAULT 0,
                                            throughput_dl_qci_1_bits bigint DEFAULT 0,
                                            throughput_dl_qci_2_bits bigint DEFAULT 0,
                                            throughput_dl_qci_3_bits bigint DEFAULT 0,
                                            throughput_dl_qci_4_bits bigint DEFAULT 0,
                                            throughput_dl_qci_5_bits bigint DEFAULT 0,
                                            throughput_dl_qci_6_bits bigint DEFAULT 0,
                                            throughput_dl_qci_65_bits bigint DEFAULT 0,
                                            throughput_dl_qci_66_bits bigint DEFAULT 0,
                                            throughput_dl_qci_7_bits bigint DEFAULT 0,
                                            throughput_dl_qci_8_bits bigint DEFAULT 0,
                                            throughput_dl_qci_9_bits bigint DEFAULT 0,
                                            throughput_ul_qci_5_bits bigint DEFAULT 0,
                                            file_id int4 NULL,
                                            CONSTRAINT throughput_data_pkey PRIMARY KEY (id, start_time),
                                            CONSTRAINT throughput_data_unique_key UNIQUE (start_time, ne_name, cell_id),
                                            CONSTRAINT throughput_data_file_id_fkey FOREIGN KEY (file_id) REFERENCES huawei_lte.lte_files_metadata(id)
) PARTITION BY RANGE (start_time);

-- Tabla para datos de PRB Usage (Chinalco_PrbUsed.csv)
CREATE TABLE huawei_lte.prb_usage_data (
                                           id serial4 NOT NULL,
                                           start_time timestamptz NOT NULL,
                                           period_minutes int2 NOT NULL,
                                           ne_name text NOT NULL,
                                           cell_id text NOT NULL,
                                           prb_dl_used_avg float DEFAULT 0,
                                           prb_dl_used_avg_qci2 float DEFAULT 0,
                                           prb_dl_used_avg_qci5 float DEFAULT 0,
                                           prb_dl_used_avg_qci6 float DEFAULT 0,
                                           prb_dl_used_avg_qci65 float DEFAULT 0,
                                           prb_dl_used_avg_qci66 float DEFAULT 0,
                                           prb_dl_used_avg_qci7 float DEFAULT 0,
                                           prb_dl_used_avg_qci8 float DEFAULT 0,
                                           prb_dl_used_avg_qci9 float DEFAULT 0,
                                           prb_ul_used_avg float DEFAULT 0,
                                           file_id int4 NULL,
                                           CONSTRAINT prb_usage_data_pkey PRIMARY KEY (id, start_time),
                                           CONSTRAINT prb_usage_data_unique_key UNIQUE (start_time, ne_name, cell_id),
                                           CONSTRAINT prb_usage_data_file_id_fkey FOREIGN KEY (file_id) REFERENCES huawei_lte.lte_files_metadata(id)
) PARTITION BY RANGE (start_time);

-- Tabla para datos de APN QoS (Chinalco_ApnQoS.csv)
CREATE TABLE huawei_lte.apn_traffic_data (
                                             id serial4 NOT NULL,
                                             start_time timestamptz NOT NULL,
                                             period_minutes int2 NOT NULL,
                                             ne_name text NOT NULL,
                                             apn_name text NOT NULL,
                                             downlink_traffic_kb bigint DEFAULT 0,
                                             uplink_traffic_kb bigint DEFAULT 0,
                                             file_id int4 NULL,
                                             CONSTRAINT apn_traffic_data_pkey PRIMARY KEY (id, start_time),
                                             CONSTRAINT apn_traffic_data_unique_key UNIQUE (start_time, ne_name, apn_name),
                                             CONSTRAINT apn_traffic_data_file_id_fkey FOREIGN KEY (file_id) REFERENCES huawei_lte.lte_files_metadata(id)
) PARTITION BY RANGE (start_time);


-- Crear índices para mejorar rendimiento de consultas
-- Índices para throughput_data
CREATE INDEX idx_throughput_data_start_time ON huawei_lte.throughput_data (start_time);
CREATE INDEX idx_throughput_data_cell_id ON huawei_lte.throughput_data (cell_id);
CREATE INDEX idx_throughput_data_ne_name ON huawei_lte.throughput_data (ne_name);
CREATE INDEX idx_throughput_data_file_id ON huawei_lte.throughput_data (file_id);

-- Índices para prb_usage_data
CREATE INDEX idx_prb_usage_data_start_time ON huawei_lte.prb_usage_data (start_time);
CREATE INDEX idx_prb_usage_data_cell_id ON huawei_lte.prb_usage_data (cell_id);
CREATE INDEX idx_prb_usage_data_ne_name ON huawei_lte.prb_usage_data (ne_name);
CREATE INDEX idx_prb_usage_data_file_id ON huawei_lte.prb_usage_data (file_id);

-- Índices para apn_traffic_data
CREATE INDEX idx_apn_traffic_data_start_time ON huawei_lte.apn_traffic_data (start_time);
CREATE INDEX idx_apn_traffic_data_apn_name ON huawei_lte.apn_traffic_data (apn_name);
CREATE INDEX idx_apn_traffic_data_ne_name ON huawei_lte.apn_traffic_data (ne_name);
CREATE INDEX idx_apn_traffic_data_file_id ON huawei_lte.apn_traffic_data (file_id);

-- Función para crear particiones automáticamente
CREATE OR REPLACE FUNCTION huawei_lte.create_month_partition_if_not_exists(
    p_schema TEXT,
    p_parent_table TEXT,
    p_year INT,
    p_month INT
) RETURNS VOID AS
$$
DECLARE
partition_name TEXT;
    start_date DATE;
    end_date DATE;
    partition_exists BOOLEAN;
BEGIN
    -- Formatear el nombre de la partición
    partition_name := p_parent_table || '_y' || p_year || 'm' || LPAD(p_month::TEXT, 2, '0');

    -- Determinar el rango de fechas
    start_date := MAKE_DATE(p_year, p_month, 1);

    -- Si es diciembre, el mes siguiente es enero del próximo año
    IF p_month = 12 THEN
        end_date := MAKE_DATE(p_year + 1, 1, 1);
ELSE
        end_date := MAKE_DATE(p_year, p_month + 1, 1);
END IF;

    -- Verificar si la partición ya existe
SELECT EXISTS (
    SELECT 1
    FROM pg_class c
             JOIN pg_namespace n ON n.oid = c.relnamespace
    WHERE n.nspname = p_schema
      AND c.relname = partition_name
) INTO partition_exists;

-- Si la partición no existe, crearla
IF NOT partition_exists THEN
        EXECUTE FORMAT('
            CREATE TABLE %I.%I PARTITION OF %I.%I
            FOR VALUES FROM (%L) TO (%L)
        ', p_schema, partition_name, p_schema, p_parent_table, start_date, end_date);

        RAISE NOTICE 'Created partition %', partition_name;
ELSE
        RAISE NOTICE 'Partition % already exists', partition_name;
END IF;
END;
$$ LANGUAGE plpgsql;

-- Comentarios de tablas para documentación
COMMENT ON TABLE huawei_lte.lte_files_metadata IS 'Metadatos de archivos LTE procesados';
COMMENT ON TABLE huawei_lte.throughput_data IS 'Datos de throughput extraídos de Chinalco_Throughput.csv';
COMMENT ON TABLE huawei_lte.prb_usage_data IS 'Datos de uso de PRB extraídos de Chinalco_PrbUsed.csv';
COMMENT ON TABLE huawei_lte.apn_traffic_data IS 'Datos de tráfico por APN extraídos de Chinalco_ApnQoS.csv';
COMMENT ON FUNCTION huawei_lte.create_month_partition_if_not_exists IS 'Función para crear automáticamente particiones mensuales';