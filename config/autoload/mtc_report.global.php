<?php
/**
 * Configuración global para el servicio de reportes MTC
 * Ubicar este archivo en config/autoload/
 */

return [
    'mtc_report' => [
        // Directorio donde se guardarán los reportes generados
        'report_directory' => 'data/reports/mtc',

        // Configuración de correo
        'report_recipients' => [
            'pedro.vidaurre@gmail.com',
            'noc@dolphin.pe',
            'javier.sanchez@dolphin.pe'
        ],
        'send_email' => true, // Enviar correo automáticamente al generar reporte

        // Configuración del reporte
        'report_settings' => [
            'company_name' => 'Nombre de la Empresa',
            'company_logo' => 'public/img/logo.png',
            'report_title' => 'Reporte de Tráfico Máximo para MTC',
        ],

        // Verificación de integridad
        'integrity_check' => [
            'min_coverage_percentage' => 90, // Porcentaje mínimo de cobertura
            'send_warning_email' => true, // Enviar correo de advertencia si no se cumple la cobertura mínima
        ],

        // Programación del reporte
        'schedule' => [
            'day_of_month' => 5, // Día del mes para generar el reporte (automáticamente)
        ],
    ]


];