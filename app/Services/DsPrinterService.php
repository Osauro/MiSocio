<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\Inventario;
use App\Models\Prestamo;
use App\Models\TenantConfig;
use App\Models\Venta;
use Illuminate\Support\Facades\Log;

/**
 * DsPrinterService (MiSocio Multi-Tenant)
 *
 * Servicio de impresión térmica ESC/POS para DS Printer bajo el estándar UniversalJob v3,
 * idéntico al protocolo implementado en FADI.
 *
 * Transporte:
 *   print://job?data=BASE64URL(gzip9(UTF8_JSON))
 *
 * Estructura UniversalJob v3 (orden estricto):
 * {
 *   "version": 3,
 *   "printer": "NombrePerfilDSPrinter",
 *   "format": "escpos-gzip-base64url",
 *   "paper": "80mm",
 *   "logo": true,
 *   "qr": true,
 *   "footer_enabled": true,
 *   "auto_print": true,
 *   "header": "GZIP9_BASE64URL",
 *   "body": "GZIP9_BASE64URL",
 *   "totals": "GZIP9_BASE64URL",
 *   "qr_content": "https://...",
 *   "footer": "GZIP9_BASE64URL"
 * }
 */
class DsPrinterService
{
    // ─── Comandos ESC/POS ───────────────────────────────────────────────────────
    public const ESC_INIT    = "\x1B\x40";       // Inicializar impresora
    public const ALIGN_LEFT  = "\x1B\x61\x00";   // Alinear izquierda
    public const ALIGN_CTR   = "\x1B\x61\x01";   // Alinear centro
    public const ALIGN_RIGHT = "\x1B\x61\x02";   // Alinear derecha
    public const SIZE_NORMAL = "\x1D\x21\x00";   // Tamaño normal
    public const SIZE_DOUBLE = "\x1D\x21\x11";   // Doble alto + ancho
    public const SIZE_TALL   = "\x1D\x21\x01";   // Solo doble alto
    public const BOLD_ON     = "\x1B\x45\x01";   // Negrita activada
    public const BOLD_OFF    = "\x1B\x45\x00";   // Negrita desactivada
    public const LF          = "\x0A";           // Nueva línea

    public const MAX_URI_LENGTH = 24000;

    // ═══════════════════════════════════════════════════════════════════════════
    // COMPRESIÓN, SERIALIZACIÓN Y TRANSPORTE UNIVERSALJOB V3
    // ═══════════════════════════════════════════════════════════════════════════

    /**
     * Comprime bytes ESC/POS con gzip (nivel 9) y los codifica en Base64URL sin padding.
     */
    public static function encodeSection(string $plainBytes): string
    {
        if ($plainBytes === '') {
            return '';
        }

        $compressed = gzencode($plainBytes, 9, FORCE_GZIP);
        if ($compressed === false) {
            throw new \RuntimeException('Error al comprimir sección ESC/POS con gzip.');
        }

        return rtrim(strtr(base64_encode($compressed), '+/', '-_'), '=');
    }

    /**
     * Decodifica una sección Base64URL y la descomprime con gzip.
     */
    public static function decodeSection(string $b64url): string
    {
        if ($b64url === '') {
            return '';
        }

        $remainder = strlen($b64url) % 4;
        if ($remainder) {
            $b64url .= str_repeat('=', 4 - $remainder);
        }

        $raw = base64_decode(strtr($b64url, '-_', '+/'));
        if ($raw === false) {
            throw new \RuntimeException('Error al decodificar sección Base64URL.');
        }

        $decompressed = gzdecode($raw);
        if ($decompressed === false) {
            throw new \RuntimeException('Error al descomprimir sección gzip.');
        }

        return $decompressed;
    }

    /**
     * Serializa un UniversalJob v3 a JSON UTF-8, lo comprime con gzip nivel 9
     * y genera la URI del protocolo: print://job?data=BASE64URL
     */
    public static function buildJobUri(array $job): string
    {
        $json = json_encode($job, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new \RuntimeException('Error al serializar UniversalJob v3 a JSON.');
        }

        $compressed = gzencode($json, 9, FORCE_GZIP);
        if ($compressed === false) {
            throw new \RuntimeException('Error al comprimir UniversalJob v3 con gzip.');
        }

        $payload = rtrim(strtr(base64_encode($compressed), '+/', '-_'), '=');
        $uri = 'print://job?data=' . $payload;

        if (strlen($uri) > self::MAX_URI_LENGTH) {
            Log::warning(sprintf(
                'DS Printer: URI de impresión supera los %d caracteres recomendados (%d chars).',
                self::MAX_URI_LENGTH,
                strlen($uri)
            ));
        }

        return $uri;
    }

    /**
     * Decodifica y descomprime una URI print://job?data=... de regreso a su array UniversalJob v3.
     */
    public static function decodeJobUri(string $uri): array
    {
        if (!str_starts_with($uri, 'print://job?data=')) {
            throw new \InvalidArgumentException('La URI no corresponde al protocolo print://job?data= de DS Printer.');
        }

        $data = substr($uri, strlen('print://job?data='));
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $raw = base64_decode(strtr($data, '-_', '+/'));
        if ($raw === false) {
            throw new \RuntimeException('Error al decodificar Base64URL del paquete de transporte.');
        }

        $json = gzdecode($raw);
        if ($json === false) {
            throw new \RuntimeException('Error al descomprimir payload con gzip.');
        }

        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('El payload JSON de UniversalJob no es válido.');
        }

        return $decoded;
    }

    /**
     * Limpia comandos ESC/POS que deben ser gestionados exclusivamente por DS Printer
     * (corte de papel, cajón de dinero y secuencias de QR nativo).
     */
    public static function cleanEscposSection(string $bytes): string
    {
        if ($bytes === '') {
            return '';
        }

        // 1. Corte de papel (GS V ... / ESC i / ESC m)
        $bytes = preg_replace('/\x1D\x56([\x00\x01\x30\x31]|[\x41\x42][\x00-\xFF])|\x1D\x56/s', '', $bytes);
        $bytes = preg_replace('/\x1B[\x69\x6D]/s', '', $bytes);

        // 2. Apertura de cajón (ESC p m t1 t2)
        $bytes = preg_replace('/\x1B\x70[\x00-\xFF]{3}/s', '', $bytes);

        // 3. Secuencias QR nativas ESC/POS (GS ( k pL pH ...)
        while (($pos = strpos($bytes, "\x1D\x28\x6B")) !== false) {
            if (strlen($bytes) >= $pos + 5) {
                $pL = ord($bytes[$pos + 3]);
                $pH = ord($bytes[$pos + 4]);
                $len = $pL + ($pH * 256);
                $totalCmdLen = 5 + $len;
                $bytes = substr_replace($bytes, '', $pos, min($totalCmdLen, strlen($bytes) - $pos));
            } else {
                $bytes = substr_replace($bytes, '', $pos, strlen($bytes) - $pos);
            }
        }

        return $bytes;
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // CONFIGURACIÓN MULTI-TENANT POR MÓDULO
    // ═══════════════════════════════════════════════════════════════════════════

    /**
     * Normaliza el nombre del módulo ('ventas', 'compras', 'prestamos', 'inventarios').
     */
    private function normalizeModulo(string $modulo): string
    {
        $m = strtolower(trim($modulo));
        return match ($m) {
            'venta', 'ventas'               => 'ventas',
            'compra', 'compras'             => 'compras',
            'prestamo', 'prestamos'         => 'prestamos',
            'inventario', 'inventarios'     => 'inventarios',
            default                         => 'ventas',
        };
    }

    /**
     * Mapeo de columnas de TenantConfig por módulo.
     */
    private function resolveTenantConfig(?TenantConfig $config = null, ?int $tenantId = null): ?TenantConfig
    {
        if ($config) {
            return $config;
        }

        $tid = $tenantId ?: (function_exists('currentTenantId') ? currentTenantId() : null);
        if ($tid) {
            return TenantConfig::getOrCreateForTenant((int) $tid);
        }

        return null;
    }

    /**
     * Obtiene la configuración efectiva de un módulo para un tenant.
     *
     * @param string $modulo  'ventas', 'compras', 'prestamos', 'inventarios'
     * @param string $key     'printer', 'paper', 'logo', 'qr', 'qr_url', 'footer_enabled', 'auto_print'
     */
    public function moduloConfig(string $modulo, string $key, mixed $default = null, ?TenantConfig $config = null): mixed
    {
        $mod = $this->normalizeModulo($modulo);
        $cfg = $this->resolveTenantConfig($config);

        $colMap = [
            'ventas' => [
                'printer'        => 'impresora_ventas',
                'paper'          => 'papel_tamano_ventas',
                'logo'           => 'logo_ventas',
                'qr'             => 'qr_ventas',
                'qr_url'         => 'qr_url_ventas',
                'footer_enabled' => 'footer_ventas',
                'auto_print'     => 'impresion_auto_venta',
            ],
            'compras' => [
                'printer'        => 'impresora_compras',
                'paper'          => 'papel_tamano_compras',
                'logo'           => 'logo_compras',
                'qr'             => 'qr_compras',
                'qr_url'         => 'qr_url_compras',
                'footer_enabled' => 'footer_compras',
                'auto_print'     => 'impresion_auto_compra',
            ],
            'prestamos' => [
                'printer'        => 'impresora_prestamos',
                'paper'          => 'papel_tamano_prestamos',
                'logo'           => 'logo_prestamos',
                'qr'             => 'qr_prestamos',
                'qr_url'         => 'qr_url_prestamos',
                'footer_enabled' => 'footer_prestamos',
                'auto_print'     => 'impresion_auto_prestamo',
            ],
            'inventarios' => [
                'printer'        => 'impresora_inventario',
                'paper'          => 'papel_tamano_inventario',
                'logo'           => 'logo_inventario',
                'qr'             => 'qr_inventario',
                'qr_url'         => 'qr_url_inventario',
                'footer_enabled' => 'footer_inventario',
                'auto_print'     => 'impresion_auto_inventario',
            ],
        ];

        $col = $colMap[$mod][$key] ?? null;

        if ($cfg && $col) {
            $val = $cfg->{$col};

            if ($key === 'printer') {
                $valStr = trim((string) ($val ?? ''));
                if ($valStr !== '') {
                    return $valStr;
                }
                $globalPrinter = trim((string) ($cfg->impresora_nombre ?? ''));
                if ($globalPrinter !== '') {
                    return $globalPrinter;
                }
            } elseif ($key === 'paper') {
                if (!empty($val)) {
                    return $this->normalizePaper($val);
                }
                if (!empty($cfg->papel_tamano)) {
                    return $this->normalizePaper($cfg->papel_tamano);
                }
            } elseif (in_array($key, ['logo', 'qr', 'footer_enabled', 'auto_print'], true)) {
                if ($val !== null) {
                    return (bool) $val;
                }
                if ($key === 'logo' && $cfg->mostrar_logo !== null) {
                    return (bool) $cfg->mostrar_logo;
                }
            } elseif ($key === 'qr_url') {
                $url = trim((string) ($val ?? ''));
                if ($url !== '') {
                    return $url;
                }
            }
        }

        $cfgVal = config("print_agent.modules.{$mod}.{$key}");
        if ($cfgVal !== null && $cfgVal !== '') {
            return $this->castVal($key, $cfgVal);
        }

        return match ($key) {
            'printer'        => (string) config('print_agent.printer_default', 'MiSocio'),
            'paper'          => $this->normalizePaper(config('print_agent.paper_default', '80mm')),
            'logo'           => $mod !== 'inventarios',
            'qr'             => $mod === 'ventas',
            'qr_url'         => '',
            'footer_enabled' => true,
            'auto_print'     => false,
            default          => $default,
        };
    }

    public function resolvePaper(string $modulo, ?TenantConfig $config = null): string
    {
        return $this->normalizePaper($this->moduloConfig($modulo, 'paper', '80mm', $config));
    }

    public function resolveCols(string $modulo, ?TenantConfig $config = null): int
    {
        return $this->resolvePaper($modulo, $config) === '58mm' ? 32 : 48;
    }

    private function normalizePaper(mixed $val): string
    {
        if ($val === 32 || $val === '32' || $val === '58mm' || $val === '58') {
            return '58mm';
        }
        return '80mm';
    }

    private function castVal(string $key, mixed $val): mixed
    {
        if (in_array($key, ['logo', 'qr', 'footer_enabled', 'auto_print'], true)) {
            return filter_var($val, FILTER_VALIDATE_BOOLEAN);
        }
        if ($key === 'paper') {
            return $this->normalizePaper($val);
        }
        return trim((string) $val);
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // ENSAMBLADO UNIVERSALJOB V3
    // ═══════════════════════════════════════════════════════════════════════════

    /**
     * Ensambla el array UniversalJob v3 con el orden estricto de especificación:
     *   version, printer, format, paper, logo, qr, footer_enabled, auto_print,
     *   header, body, totals, qr_content, footer.
     */
    public function assembleJob(
        string        $modulo,
        string        $headerBytes,
        string        $bodyBytes,
        string        $totalsBytes,
        string        $footerBytes,
        string        $qrContent = '',
        array         $overrides = [],
        ?TenantConfig $config = null
    ): array {
        $mod = $this->normalizeModulo($modulo);

        $printer       = trim((string) ($overrides['printer'] ?? $this->moduloConfig($mod, 'printer', 'MiSocio', $config)));
        if ($printer === '') {
            $printer = (string) config('print_agent.printer_default', 'MiSocio');
        }
        $paper         = $this->normalizePaper($overrides['paper'] ?? $this->resolvePaper($mod, $config));
        $logo          = array_key_exists('logo', $overrides) ? (bool) $overrides['logo'] : (bool) $this->moduloConfig($mod, 'logo', true, $config);
        $qr            = array_key_exists('qr', $overrides) ? (bool) $overrides['qr'] : (bool) $this->moduloConfig($mod, 'qr', false, $config);
        $footerEnabled = array_key_exists('footer_enabled', $overrides) ? (bool) $overrides['footer_enabled'] : (bool) $this->moduloConfig($mod, 'footer_enabled', true, $config);
        $autoPrint     = array_key_exists('auto_print', $overrides) ? (bool) $overrides['auto_print'] : (bool) $this->moduloConfig($mod, 'auto_print', false, $config);

        // Invariante UniversalJob v3: qr=true SOLO cuando qr_content tiene contenido real
        $finalQrContent = ($qr && trim($qrContent) !== '') ? trim($qrContent) : '';
        $finalQr        = $qr && ($finalQrContent !== '');

        $cleanHeader = self::cleanEscposSection($headerBytes);
        $cleanBody   = self::cleanEscposSection($bodyBytes);
        $cleanTotals = self::cleanEscposSection($totalsBytes);
        $cleanFooter = self::cleanEscposSection($footerBytes);

        return [
            'version'        => 3,
            'printer'        => $printer,
            'format'         => 'escpos-gzip-base64url',
            'paper'          => $paper,
            'logo'           => $logo,
            'qr'             => $finalQr,
            'footer_enabled' => $footerEnabled,
            'auto_print'     => $autoPrint,
            'header'         => self::encodeSection($cleanHeader),
            'body'           => self::encodeSection($cleanBody),
            'totals'         => self::encodeSection($cleanTotals),
            'qr_content'     => $finalQrContent,
            'footer'         => $footerEnabled ? self::encodeSection($cleanFooter) : '',
        ];
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // BUILDERS ESC/POS PUROS (SIN CORTE, SIN CAJÓN, SIN QR NATIVO)
    // ═══════════════════════════════════════════════════════════════════════════

    public function buildEscHeader(array $data, int $cols = 48): string
    {
        $store       = $this->sanitize((string) ($data['store']       ?? ''));
        $direccion   = $this->sanitize((string) ($data['direccion']   ?? ''));
        $telefono    = $this->sanitize((string) ($data['telefono']    ?? ''));
        $nit         = $this->sanitize((string) ($data['nit']         ?? ''));
        $title       = $this->sanitize((string) ($data['title']       ?? ''));
        $date        = (string) ($data['date']        ?? '');
        $user        = $this->sanitize((string) ($data['user']        ?? ''));
        $userLabel   = $this->sanitize((string) ($data['user_label']  ?? 'Cajero'));
        $client      = $this->sanitize((string) ($data['client']      ?? ''));
        $clientLabel = $this->sanitize((string) ($data['client_label'] ?? 'Cliente'));
        $extraLines  = $data['extra'] ?? [];

        $esc  = self::ESC_INIT;
        $esc .= self::ALIGN_CTR;

        if ($store !== '') {
            $esc .= self::BOLD_ON . strtoupper($store) . self::LF . self::BOLD_OFF;
        }
        if ($direccion !== '') {
            $esc .= $direccion . self::LF;
        }
        $metaLine = array_filter([
            $nit !== '' ? 'NIT: ' . $nit : null,
            $telefono !== '' ? 'Tel: ' . $telefono : null,
        ]);
        if (!empty($metaLine)) {
            $esc .= implode(' | ', $metaLine) . self::LF;
        }

        if ($title !== '') {
            $esc .= self::SIZE_DOUBLE . self::BOLD_ON;
            $esc .= $title . self::LF;
            $esc .= self::BOLD_OFF . self::SIZE_NORMAL;
        }

        $esc .= self::LF;
        $esc .= self::ALIGN_LEFT;

        if ($date !== '') {
            $esc .= 'Fecha:   ' . $date . self::LF;
        }
        if ($user !== '') {
            $esc .= str_pad($userLabel . ':', 9, ' ') . $user . self::LF;
        }
        if ($client !== '') {
            $esc .= str_pad($clientLabel . ':', 9, ' ') . $client . self::LF;
        }
        foreach ($extraLines as $lbl => $val) {
            $v = $this->sanitize((string) $val);
            if ($v !== '') {
                $esc .= str_pad($this->sanitize((string) $lbl) . ':', 9, ' ') . $v . self::LF;
            }
        }

        $esc .= str_repeat('-', $cols) . self::LF;

        return $esc;
    }

    public function buildEscBody(array $items, int $cols = 48): string
    {
        $esc  = self::ALIGN_CTR . self::BOLD_ON;
        $esc .= 'D E T A L L E' . self::LF;
        $esc .= self::BOLD_OFF . self::LF;
        $esc .= self::ALIGN_LEFT;

        foreach ($items as $item) {
            $nombre   = $this->sanitize((string) ($item['nombre']   ?? ''));
            $cant     = (string) ($item['cant']     ?? '');
            $precio   = (string) ($item['precio']   ?? '');
            $subtotal = (string) ($item['subtotal'] ?? '');

            $esc .= $this->productoRow($nombre, $cant, $precio, $subtotal, $cols) . self::LF;
        }

        return $esc;
    }

    public function buildEscTotals(array $totals, int $cols = 48): string
    {
        $esc = str_repeat('-', $cols) . self::LF;

        foreach ($totals as $label => $valor) {
            $esTotal = (strtoupper((string) $label) === 'TOTAL');

            if ($esTotal) {
                $esc .= self::BOLD_ON . self::SIZE_TALL;
            }

            $v      = 'Bs. ' . number_format((float) $valor, 2);
            $lbl    = $this->sanitize((string) $label);
            $spaces = $cols - strlen($lbl) - strlen($v);
            $esc   .= $lbl . str_repeat(' ', max(1, $spaces)) . $v . self::LF;

            if ($esTotal) {
                $esc .= self::SIZE_NORMAL . self::BOLD_OFF;
            }
        }

        return $esc;
    }

    /**
     * Centra texto con espacios (evita comandos ESC a 1 tras el QR).
     */
    public function centerText(string $text, int $cols = 48): string
    {
        $text = trim($text);
        $len  = mb_strlen($text);
        if ($len === 0 || $len >= $cols) {
            return $text;
        }
        $pad = max(0, (int) floor(($cols - $len) / 2));
        return str_repeat(' ', $pad) . $text;
    }

    /**
     * Genera los bytes ESC/POS del pie de ticket centrado mediante espacios.
     * Sin corte de papel, sin cajón y sin QR nativo (gestionados por DS Printer).
     */
    public function buildEscFooter(string $message, int $cols = 48, ?TenantConfig $config = null): string
    {
        $cfg = $this->resolveTenantConfig($config);

        $customMsg = trim((string) ($cfg?->ticket_footer_texto ?? ''));
        $finalMsg  = $customMsg !== '' ? $customMsg : trim($message);

        $nombreProp = trim((string) ($cfg?->propietario_nombre ?? ''));
        $celProp    = trim((string) ($cfg?->propietario_celular ?? ''));

        $esc = self::LF;

        // 1. Mensaje de despedida
        if ($finalMsg !== '') {
            $msgSan = $this->sanitize($finalMsg);
            $lineas = explode("\n", wordwrap($msgSan, $cols, "\n", true));
            $esc .= self::BOLD_ON;
            foreach ($lineas as $linea) {
                $t = trim($linea);
                if ($t !== '') {
                    $esc .= $this->centerText($t, $cols) . self::LF;
                }
            }
            $esc .= self::BOLD_OFF;
        }

        // 2. Propietario / Encargado
        if ($nombreProp !== '' || $celProp !== '') {
            $esc .= self::LF;
            $esc .= self::BOLD_ON . $this->centerText('GERENTE PROPIETARIO', $cols) . self::LF . self::BOLD_OFF;

            if ($nombreProp !== '') {
                $nomSan = $this->sanitize($nombreProp);
                foreach (explode("\n", wordwrap($nomSan, $cols, "\n", true)) as $l) {
                    $t = trim($l);
                    if ($t !== '') {
                        $esc .= $this->centerText($t, $cols) . self::LF;
                    }
                }
            }

            if ($celProp !== '') {
                $celTexto = preg_match('/^(cel|tel|whatsapp)/i', $celProp) ? $celProp : ('Tel: ' . $celProp);
                $celSan   = $this->sanitize($celTexto);
                $esc .= self::BOLD_ON;
                foreach (explode("\n", wordwrap($celSan, $cols, "\n", true)) as $l) {
                    $t = trim($l);
                    if ($t !== '') {
                        $esc .= $this->centerText($t, $cols) . self::LF;
                    }
                }
                $esc .= self::BOLD_OFF;
            }
        }

        // 3. Pie institucional
        $esc .= self::LF;
        if ($cols < 33) {
            $esc .= $this->centerText('Sistema MiSocio', $cols) . self::LF;
        } else {
            $esc .= $this->centerText('Impulsado por MiSocio', $cols) . self::LF;
        }

        return $esc;
    }

    /**
     * Resuelve el contenido del código QR por módulo.
     * Soporta variables: {id}, {folio}, {total}, {ticket_url}.
     */
    public function resolverUrlQr(string $modulo, mixed $model = null, array $overrides = [], ?TenantConfig $config = null): string
    {
        if (!empty($overrides['qr_content'])) {
            return trim((string) $overrides['qr_content']);
        }

        $mod      = $this->normalizeModulo($modulo);
        $cfg      = $this->resolveTenantConfig($config);
        $template = trim((string) $this->moduloConfig($mod, 'qr_url', '', $cfg));

        if ($template === '') {
            if ($mod === 'ventas' && $model instanceof Venta) {
                return url("/ticket/venta/{$model->id}");
            }
            if ($mod === 'prestamos') {
                $lat = trim((string) ($cfg?->latitud ?? ''));
                $lng = trim((string) ($cfg?->longitud ?? ''));
                if ($lat !== '' && $lng !== '') {
                    return "https://www.google.com/maps?q={$lat},{$lng}";
                }
                if ($model instanceof Prestamo) {
                    return url("/ticket/prestamo/{$model->id}");
                }
            }
            return '';
        }

        if ($model) {
            $id    = (string) ($model->id ?? '');
            $folio = (string) ($model->numero_folio ?? $id);
            $total = '';
            if ($model instanceof Venta) {
                $total = number_format((float) $model->efectivo + (float) $model->online + (float) $model->credito, 2, '.', '');
            } elseif ($model instanceof Compra) {
                $total = number_format((float) $model->efectivo + (float) $model->credito, 2, '.', '');
            } elseif (isset($model->total)) {
                $total = number_format((float) $model->total, 2, '.', '');
            }
            $ticketUrl = match ($mod) {
                'ventas'    => url("/ticket/venta/{$id}"),
                'prestamos' => url("/ticket/prestamo/{$id}"),
                default     => url("/"),
            };

            return str_replace(
                ['{id}', '{folio}', '{total}', '{ticket_url}'],
                [$id, $folio, $total, $ticketUrl],
                $template
            );
        }

        return $template;
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // BUILDERS DE ALTO NIVEL — VENTA / COMPRA / PRÉSTAMO / INVENTARIO / PRUEBA
    // ═══════════════════════════════════════════════════════════════════════════

    public function buildJobVenta(Venta|int|string $ventaOrId, ?TenantConfig $config = null, array $overrides = []): array
    {
        try {
            $venta = $ventaOrId instanceof Venta
                ? $ventaOrId->loadMissing(['cliente', 'user', 'ventaItems.producto' => fn($q) => $q->withTrashed()])
                : Venta::with(['cliente', 'user', 'ventaItems.producto' => fn($q) => $q->withTrashed()])->find($ventaOrId);

            if (!$venta) {
                return ['ok' => false, 'error' => "Venta #{$ventaOrId} no encontrada"];
            }

            $cfg  = $this->resolveTenantConfig($config, $venta->tenant_id);
            $cols = $this->resolveCols('ventas', $cfg);

            $qrEnabled = array_key_exists('qr', $overrides)
                ? (bool) $overrides['qr']
                : (bool) $this->moduloConfig('ventas', 'qr', true, $cfg);

            $fecha = $venta->created_at
                ? $venta->created_at->format('d/m/Y H:i')
                : now()->format('d/m/Y H:i');

            $items = [];
            foreach ($venta->ventaItems as $item) {
                $partes  = $this->formatearCantidadPartes($item);
                $items[] = [
                    'nombre'   => $item->producto?->nombre ?? 'Producto',
                    'cant'     => $partes['cant'],
                    'precio'   => $partes['precio'],
                    'subtotal' => number_format((float) $item->subtotal, 2),
                ];
            }

            $total = (float) $venta->efectivo + (float) $venta->online + (float) $venta->credito;
            if ($total <= 0) {
                $total = (float) $venta->ventaItems->sum('subtotal');
            }

            $totals = ['TOTAL' => $total];
            if (($venta->efectivo ?? 0) > 0 && abs((float) $venta->efectivo - $total) > 0.005) {
                $totals['Efectivo'] = (float) $venta->efectivo;
            }
            if (($venta->cambio  ?? 0) > 0) $totals['Cambio']  = (float) $venta->cambio;
            if (($venta->online  ?? 0) > 0) $totals['Online']  = (float) $venta->online;
            if (($venta->credito ?? 0) > 0) $totals['Credito'] = (float) $venta->credito;

            $headerBytes = $this->buildEscHeader([
                'store'     => $cfg?->nombre_tienda ?: (currentTenant()?->name ?? 'MiSocio'),
                'direccion' => $cfg?->direccion ?? '',
                'telefono'  => $cfg?->telefono ?? '',
                'nit'       => $cfg?->nit ?? '',
                'title'     => 'VENTA #' . ($venta->numero_folio ?? $venta->id),
                'date'      => $fecha,
                'user'      => $venta->user?->name ?? '',
                'client'    => $venta->cliente?->nombre ?? 'S/N',
            ], $cols);

            $bodyBytes   = $this->buildEscBody($items, $cols);
            $totalsBytes = $this->buildEscTotals($totals, $cols);
            $footerBytes = $this->buildEscFooter('!Gracias por su compra!', $cols, $cfg);
            $qrContent   = $qrEnabled ? $this->resolverUrlQr('ventas', $venta, $overrides, $cfg) : '';

            $job = $this->assembleJob(
                'ventas',
                $headerBytes,
                $bodyBytes,
                $totalsBytes,
                $footerBytes,
                $qrContent,
                $overrides,
                $cfg
            );

            $uri = self::buildJobUri($job);

            return [
                'ok'         => true,
                'uri'        => $uri,
                'printer'    => $job['printer'],
                'paper'      => $job['paper'],
                'job'        => $job,
                'uri_length' => strlen($uri),
            ];
        } catch (\Throwable $e) {
            Log::error("DsPrinterService::buildJobVenta: " . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function buildJobCompra(Compra|int|string $compraOrId, ?TenantConfig $config = null, array $overrides = []): array
    {
        try {
            $compra = $compraOrId instanceof Compra
                ? $compraOrId->loadMissing(['proveedor', 'user', 'compraItems.producto' => fn($q) => $q->withTrashed()])
                : Compra::with(['proveedor', 'user', 'compraItems.producto' => fn($q) => $q->withTrashed()])->find($compraOrId);

            if (!$compra) {
                return ['ok' => false, 'error' => "Compra #{$compraOrId} no encontrada"];
            }

            $cfg  = $this->resolveTenantConfig($config, $compra->tenant_id);
            $cols = $this->resolveCols('compras', $cfg);

            $qrEnabled = array_key_exists('qr', $overrides)
                ? (bool) $overrides['qr']
                : (bool) $this->moduloConfig('compras', 'qr', false, $cfg);

            $fecha = $compra->created_at
                ? $compra->created_at->format('d/m/Y H:i')
                : now()->format('d/m/Y H:i');

            $items = [];
            foreach ($compra->compraItems as $item) {
                $partes  = $this->formatearCantidadPartes($item);
                $items[] = [
                    'nombre'   => $item->producto?->nombre ?? 'Producto',
                    'cant'     => $partes['cant'],
                    'precio'   => $partes['precio'],
                    'subtotal' => number_format((float) $item->subtotal, 2),
                ];
            }

            $total = (float) $compra->efectivo + (float) $compra->credito;
            if ($total <= 0) {
                $total = (float) $compra->compraItems->sum('subtotal');
            }

            $totals = ['TOTAL' => $total];
            if (($compra->efectivo ?? 0) > 0 && abs((float) $compra->efectivo - $total) > 0.005) {
                $totals['Efectivo'] = (float) $compra->efectivo;
            }
            if (($compra->credito ?? 0) > 0) $totals['Credito'] = (float) $compra->credito;

            $headerBytes = $this->buildEscHeader([
                'store'        => $cfg?->nombre_tienda ?: (currentTenant()?->name ?? 'MiSocio'),
                'direccion'    => $cfg?->direccion ?? '',
                'telefono'     => $cfg?->telefono ?? '',
                'nit'          => $cfg?->nit ?? '',
                'title'        => 'COMPRA #' . ($compra->numero_folio ?? $compra->id),
                'date'         => $fecha,
                'user'         => $compra->user?->name ?? '',
                'user_label'   => 'Usuario',
                'client'       => $compra->proveedor?->nombre ?? 'PROVEEDOR',
                'client_label' => 'Provee.',
            ], $cols);

            $bodyBytes   = $this->buildEscBody($items, $cols);
            $totalsBytes = $this->buildEscTotals($totals, $cols);
            $footerBytes = $this->buildEscFooter('Comprobante de Compra', $cols, $cfg);
            $qrContent   = $qrEnabled ? $this->resolverUrlQr('compras', $compra, $overrides, $cfg) : '';

            $job = $this->assembleJob(
                'compras',
                $headerBytes,
                $bodyBytes,
                $totalsBytes,
                $footerBytes,
                $qrContent,
                $overrides,
                $cfg
            );

            $uri = self::buildJobUri($job);

            return [
                'ok'         => true,
                'uri'        => $uri,
                'printer'    => $job['printer'],
                'paper'      => $job['paper'],
                'job'        => $job,
                'uri_length' => strlen($uri),
            ];
        } catch (\Throwable $e) {
            Log::error("DsPrinterService::buildJobCompra: " . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function buildJobPrestamo(Prestamo|int|string $prestamoOrId, ?TenantConfig $config = null, array $overrides = []): array
    {
        try {
            $prestamo = $prestamoOrId instanceof Prestamo
                ? $prestamoOrId->loadMissing(['cliente', 'user', 'prestamoItems.producto' => fn($q) => $q->withTrashed()])
                : Prestamo::with(['cliente', 'user', 'prestamoItems.producto' => fn($q) => $q->withTrashed()])->find($prestamoOrId);

            if (!$prestamo) {
                return ['ok' => false, 'error' => "Préstamo #{$prestamoOrId} no encontrado"];
            }

            $cfg  = $this->resolveTenantConfig($config, $prestamo->tenant_id);
            $cols = $this->resolveCols('prestamos', $cfg);

            $fecha = $prestamo->created_at
                ? $prestamo->created_at->format('d/m/Y H:i')
                : now()->format('d/m/Y H:i');

            $items = [];
            foreach ($prestamo->prestamoItems as $item) {
                $partes  = $this->formatearCantidadPartes($item);
                $items[] = [
                    'nombre'   => $item->producto?->nombre ?? 'Producto',
                    'cant'     => $partes['cant'],
                    'precio'   => $partes['precio'],
                    'subtotal' => number_format((float) $item->subtotal, 2),
                ];
            }

            $total = (float) ($prestamo->total ?: $prestamo->prestamoItems->sum('subtotal'));
            $extra = [];
            if ($prestamo->expired_at) {
                $extra['Vence'] = $prestamo->expired_at->format('d/m/Y');
            }
            if ($prestamo->estado) {
                $extra['Estado'] = $prestamo->estado;
            }

            $headerBytes = $this->buildEscHeader([
                'store'     => $cfg?->nombre_tienda ?: (currentTenant()?->name ?? 'MiSocio'),
                'direccion' => $cfg?->direccion ?? '',
                'telefono'  => $cfg?->telefono ?? '',
                'nit'       => $cfg?->nit ?? '',
                'title'     => 'PRESTAMO #' . ($prestamo->numero_folio ?? $prestamo->id),
                'date'      => $fecha,
                'user'      => $prestamo->user?->name ?? '',
                'client'    => $prestamo->cliente?->nombre ?? 'S/N',
                'extra'     => $extra,
            ], $cols);

            $bodyBytes   = $this->buildEscBody($items, $cols);
            $totalsBytes = $this->buildEscTotals(['TOTAL' => $total], $cols);

            $qrEnabled = array_key_exists('qr', $overrides)
                ? (bool) $overrides['qr']
                : (bool) $this->moduloConfig('prestamos', 'qr', false, $cfg);
            $qrContent = $qrEnabled ? $this->resolverUrlQr('prestamos', $prestamo, $overrides, $cfg) : '';

            if ($qrEnabled && $qrContent !== '') {
                $isMaps  = str_contains($qrContent, 'maps') || str_contains($qrContent, 'goo.gl') || str_contains($qrContent, 'google.com/maps');
                $labelQr = $isMaps ? 'UBICACION EN GOOGLE MAPS' : 'CODIGO QR';
                $subQr   = $isMaps ? 'Escanea para ver como llegar' : 'Escanea el codigo QR';

                $totalsBytes .= self::LF;
                $totalsBytes .= self::BOLD_ON . $this->centerText($labelQr, $cols) . self::LF . self::BOLD_OFF;
                $totalsBytes .= $this->centerText($subQr, $cols) . self::LF;
            }

            $footerBytes = $this->buildEscFooter('!Gracias por su confianza!', $cols, $cfg);

            $job = $this->assembleJob(
                'prestamos',
                $headerBytes,
                $bodyBytes,
                $totalsBytes,
                $footerBytes,
                $qrContent,
                $overrides,
                $cfg
            );

            $uri = self::buildJobUri($job);

            return [
                'ok'         => true,
                'uri'        => $uri,
                'printer'    => $job['printer'],
                'paper'      => $job['paper'],
                'job'        => $job,
                'uri_length' => strlen($uri),
            ];
        } catch (\Throwable $e) {
            Log::error("DsPrinterService::buildJobPrestamo: " . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function buildJobInventario(Inventario|int|string $inventarioOrId, ?TenantConfig $config = null, array $overrides = []): array
    {
        try {
            $inventario = $inventarioOrId instanceof Inventario
                ? $inventarioOrId->loadMissing(['user', 'items.producto'])
                : Inventario::with(['user', 'items.producto'])->find($inventarioOrId);

            if (!$inventario) {
                return ['ok' => false, 'error' => "Inventario #{$inventarioOrId} no encontrado"];
            }

            $cfg       = $this->resolveTenantConfig($config, $inventario->tenant_id);
            $cols      = $this->resolveCols('inventarios', $cfg);
            $fecha     = $inventario->created_at
                ? $inventario->created_at->format('d/m/Y H:i')
                : now()->format('d/m/Y H:i');
            $encargado = $this->sanitize($inventario->user?->name ?? '');
            $sep       = str_repeat('-', $cols);

            $headerBytes = $this->buildEscHeader([
                'store'      => $cfg?->nombre_tienda ?: (currentTenant()?->name ?? 'MiSocio'),
                'title'      => 'INVENTARIO #' . ($inventario->numero_folio ?? $inventario->id),
                'date'       => $fecha,
                'user'       => $encargado,
                'user_label' => 'Encarg.',
            ], $cols);

            $bodyBytes  = self::ALIGN_CTR . self::BOLD_ON . 'P R O D U C T O S' . self::LF . self::BOLD_OFF . self::LF;
            $bodyBytes .= self::ALIGN_LEFT;

            $totalItems = 0;
            $esCompleto = ($inventario->estado === 'Completo');

            foreach ($inventario->items as $item) {
                if (!$item->producto) continue;
                $totalItems++;
                $nombreRaw = $this->sanitize($item->producto->nombre);

                if ($esCompleto) {
                    $dif    = (int) ($item->diferencia ?? 0);
                    $difStr = $dif > 0 ? ('+' . $dif) : (string) $dif;
                    $right  = ' ' . $item->stock_sistema . '/' . $item->stock_contado . ' (' . $difStr . ')';
                    $avail  = max(6, $cols - strlen($right));
                    $nombre = $this->truncarEnCentro($nombreRaw, $avail - 1);
                    $dots   = str_repeat('.', max(1, $avail - mb_strlen($nombre)));
                    $bodyBytes .= $nombre . $dots . $right . self::LF;
                } else {
                    $maxNombre = ($cols >= 40) ? 38 : 24;
                    $nombre    = $this->truncarEnCentro($nombreRaw, $maxNombre);
                    $avail     = $cols - mb_strlen($nombre);
                    $bodyBytes .= $nombre . str_repeat('_', max(1, $avail)) . self::LF;
                }
            }

            $totalsBytes = $sep . self::LF . self::ALIGN_RIGHT . "Total: {$totalItems} prods" . self::LF;
            $footerBytes = $this->buildEscFooter('Control de Inventario', $cols, $cfg);

            $qrEnabled = array_key_exists('qr', $overrides)
                ? (bool) $overrides['qr']
                : (bool) $this->moduloConfig('inventarios', 'qr', false, $cfg);
            $qrContent = $qrEnabled ? $this->resolverUrlQr('inventarios', $inventario, $overrides, $cfg) : '';

            $job = $this->assembleJob(
                'inventarios',
                $headerBytes,
                $bodyBytes,
                $totalsBytes,
                $footerBytes,
                $qrContent,
                $overrides,
                $cfg
            );

            $uri = self::buildJobUri($job);

            return [
                'ok'         => true,
                'uri'        => $uri,
                'printer'    => $job['printer'],
                'paper'      => $job['paper'],
                'job'        => $job,
                'uri_length' => strlen($uri),
            ];
        } catch (\Throwable $e) {
            Log::error("DsPrinterService::buildJobInventario: " . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Genera un ticket de prueba UniversalJob v3 para verificar la conexión directa con DS Printer.
     */
    public function buildJobPrueba(?TenantConfig $config = null, string $modulo = 'ventas', array $overrides = []): array
    {
        try {
            $mod  = $this->normalizeModulo($modulo);
            $cfg  = $this->resolveTenantConfig($config);
            $cols = $this->resolveCols($mod, $cfg);
            $paper = $this->resolvePaper($mod, $cfg);
            $printer = $overrides['printer'] ?? $this->moduloConfig($mod, 'printer', 'MiSocio', $cfg);

            $headerBytes = $this->buildEscHeader([
                'store'     => $cfg?->nombre_tienda ?: (currentTenant()?->name ?? 'MiSocio'),
                'direccion' => $cfg?->direccion ?? '',
                'telefono'  => $cfg?->telefono ?? '',
                'nit'       => $cfg?->nit ?? '',
                'title'     => 'PRUEBA DS PRINTER',
                'date'      => now()->format('d/m/Y H:i:s'),
                'user'      => auth()->user()?->name ?? 'Sistema',
                'user_label'=> 'Usuario',
            ], $cols);

            $bodyBytes  = self::ALIGN_CTR;
            $bodyBytes .= 'Protocolo: UniversalJob v3' . self::LF;
            $bodyBytes .= 'Modulo: ' . strtoupper($mod) . self::LF;
            $bodyBytes .= 'Perfil: ' . $this->sanitize((string) $printer) . self::LF;
            $bodyBytes .= "Papel: {$paper} ({$cols} col)" . self::LF;
            $bodyBytes .= str_repeat('-', $cols) . self::LF;
            $bodyBytes .= 'Impresion directa via print://' . self::LF;

            $totalsBytes = $this->buildEscTotals(['TOTAL' => 0.00], $cols);
            $footerBytes = $this->buildEscFooter('Prueba exitosa de DS Printer', $cols, $cfg);

            $qrEnabled = array_key_exists('qr', $overrides)
                ? (bool) $overrides['qr']
                : (bool) $this->moduloConfig($mod, 'qr', false, $cfg);
            $qrContent = $qrEnabled ? ($this->resolverUrlQr($mod, null, $overrides, $cfg) ?: url('/')) : '';

            $job = $this->assembleJob(
                $mod,
                $headerBytes,
                $bodyBytes,
                $totalsBytes,
                $footerBytes,
                $qrContent,
                $overrides,
                $cfg
            );

            $uri = self::buildJobUri($job);

            return [
                'ok'         => true,
                'uri'        => $uri,
                'printer'    => $job['printer'],
                'paper'      => $job['paper'],
                'job'        => $job,
                'uri_length' => strlen($uri),
            ];
        } catch (\Throwable $e) {
            Log::error("DsPrinterService::buildJobPrueba: " . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // HELPERS — SANITIZACIÓN Y FORMATEO ESC/POS
    // ═══════════════════════════════════════════════════════════════════════════

    public function sanitize(string $text): string
    {
        $clean = strtr($text, [
            'ñ' => 'n', 'Ñ' => 'N',
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
            'ü' => 'u', 'Ü' => 'U',
            '¡' => '!', '¿' => '?',
            'N°' => 'No.', 'n°' => 'no.', 'Nº' => 'No.', 'nº' => 'no.',
            '°' => 'o', 'º' => 'o', 'ª' => 'a',
            '–' => '-', '—' => '-', '·' => '.',
            '´' => "'", '‘' => "'", '’' => "'", '“' => '"', '”' => '"',
        ]);

        // Evitar bytes UTF-8 multibyte (ej. Â°) en impresoras térmicas ESC/POS
        return preg_replace('/[^\x0A\x20-\x7E]/', '', $clean) ?? $clean;
    }

    private function productoRow(
        string $nombre,
        string $cant,
        string $precio,
        string $subtotal,
        int    $cols = 48
    ): string {
        if ($cols >= 40) {
            $colCant     = 6;
            $colPrecio   = 8;
            $colSubtotal = 9;
        } else {
            $colCant     = 5;
            $colPrecio   = 7;
            $colSubtotal = 8;
        }

        $cantPart     = str_pad($cant,     $colCant,     ' ', STR_PAD_LEFT);
        $precioPart   = str_pad($precio,   $colPrecio,   ' ', STR_PAD_LEFT);
        $subtotalPart = str_pad($subtotal, $colSubtotal, ' ', STR_PAD_LEFT);

        $rightPart = $cantPart . $precioPart . $subtotalPart;

        $availNombre = $cols - strlen($rightPart);
        $nombreT     = $this->truncarEnCentro($nombre, max(4, $availNombre - 1));
        $puntos      = str_repeat('.', max(1, $availNombre - mb_strlen($nombreT)));

        return $nombreT . $puntos . $cantPart . $precioPart
             . self::BOLD_ON . $subtotalPart . self::BOLD_OFF;
    }

    private function truncarEnCentro(string $texto, int $maxLength): string
    {
        if (mb_strlen($texto) <= $maxLength) {
            return $texto;
        }

        $ellipsisLen  = 3;
        $availableLen = $maxLength - $ellipsisLen;

        if ($availableLen <= 0) {
            return mb_substr($texto, 0, $maxLength);
        }

        $leftLen  = (int) ceil($availableLen * 0.6);
        $rightLen = $availableLen - $leftLen;

        return trim(mb_substr($texto, 0, $leftLen)) . '...' . trim(mb_substr($texto, -$rightLen));
    }

    /**
     * Formatea cantidad y precio para los modelos de ítems de MiSocio
     * (que almacenan `cantidad` en unidades totales + `producto->cantidad` unidades por medida).
     */
    private function formatearCantidadPartes($item): array
    {
        $cantidadTotal = (int) ($item->cantidad ?? 0);
        $precioPaquete = (float) ($item->precio ?? 0);
        $cantPorMedida = max(1, (int) ($item->producto?->cantidad ?? 1));
        $medida        = (string) ($item->producto?->medida ?? 'u');
        $letraMedida   = $medida !== '' ? mb_strtolower(mb_substr($medida, 0, 1)) : 'u';

        if ($cantidadTotal <= 0) {
            return ['cant' => '0', 'precio' => 'x0'];
        }

        if ($cantPorMedida > 1) {
            $enteros  = intdiv($cantidadTotal, $cantPorMedida);
            $unidades = $cantidadTotal % $cantPorMedida;

            $partes = [];
            if ($enteros > 0)  $partes[] = $enteros . $letraMedida;
            if ($unidades > 0) $partes[] = $unidades . 'u';

            $precioMostrar = $enteros > 0
                ? $precioPaquete
                : ($precioPaquete / $cantPorMedida);

            return [
                'cant'   => implode(' ', $partes),
                'precio' => 'x' . number_format($precioMostrar, 2),
            ];
        }

        return [
            'cant'   => $cantidadTotal . $letraMedida,
            'precio' => 'x' . number_format($precioPaquete, 2),
        ];
    }
}
