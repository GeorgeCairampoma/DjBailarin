<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Servicio seguro para carga, validación MIME real, almacenamiento privado y descarga de contratos PDF.
 */
final class ArchivoContratoServicio
{
    private const DIR_CONTRATOS = ROOT_PATH . '/storage/contratos';

    /**
     * Valida y guarda un PDF subido desde $_FILES.
     *
     * @param array<string, mixed> $archivo
     * @return array{ok:bool, nombre_original?:string, ruta_interna?:string, error?:string}
     */
    public static function guardarPdf(array $archivo, string $codigoContrato): array
    {
        if (!isset($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'No se seleccionó archivo.'];
        }

        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Error al subir el archivo PDF (código ' . (int) $archivo['error'] . ').'];
        }

        $config = require ROOT_PATH . '/config/app.php';
        $maxBytes = (int) ($config['max_pdf_bytes'] ?? 8388608);

        if ((int) $archivo['size'] <= 0 || (int) $archivo['size'] > $maxBytes) {
            return ['ok' => false, 'error' => 'El archivo PDF debe pesar menos de ' . round($maxBytes / 1048576, 1) . ' MB.'];
        }

        $tmpPath = (string) $archivo['tmp_name'];
        if (!is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Carga de archivo inválida.'];
        }

        // Validación real por cabecera MIME (finfo) + firma mágica %PDF-
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $cabecera = @file_get_contents($tmpPath, false, null, 0, 5);

        if ($mime !== 'application/pdf' || $cabecera !== '%PDF-') {
            return ['ok' => false, 'error' => 'Solo se permiten archivos PDF válidos.'];
        }

        if (!is_dir(self::DIR_CONTRATOS)) {
            mkdir(self::DIR_CONTRATOS, 0755, true);
        }

        $nombreOriginal = preg_replace('/[^a-zA-Z0-9._\-\s]/u', '', basename((string) $archivo['name'])) ?: 'contrato.pdf';
        $codigoLimpio = preg_replace('/[^A-Z0-9\-]/', '', strtoupper($codigoContrato)) ?: 'CONTRATO';
        $rutaInterna = $codigoLimpio . '_' . bin2hex(random_bytes(8)) . '.pdf';
        $destino = self::DIR_CONTRATOS . '/' . $rutaInterna;

        if (!move_uploaded_file($tmpPath, $destino)) {
            return ['ok' => false, 'error' => 'No se pudo almacenar el PDF en el servidor.'];
        }

        return [
            'ok'              => true,
            'nombre_original' => mb_substr($nombreOriginal, 0, 200),
            'ruta_interna'    => $rutaInterna,
        ];
    }

    public static function eliminar(?string $rutaInterna): void
    {
        if (!$rutaInterna) {
            return;
        }
        $seguro = basename($rutaInterna);
        $archivo = self::DIR_CONTRATOS . '/' . $seguro;
        if (is_file($archivo)) {
            @unlink($archivo);
        }
    }

    public static function servirDescarga(string $rutaInterna, string $nombreOriginal, bool $inline = true): void
    {
        $seguro = basename($rutaInterna);
        $archivo = self::DIR_CONTRATOS . '/' . $seguro;
        if (!is_file($archivo) || !is_readable($archivo)) {
            http_response_code(404);
            exit('Archivo de contrato no encontrado.');
        }

        $nombreDescarga = preg_replace('/[^a-zA-Z0-9._\-]/', '_', $nombreOriginal) ?: 'contrato.pdf';
        $disposicion = $inline ? 'inline' : 'attachment';

        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposicion . '; filename="' . $nombreDescarga . '"');
        header('Content-Length: ' . filesize($archivo));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=0, must-revalidate');

        readfile($archivo);
        exit;
    }
}
