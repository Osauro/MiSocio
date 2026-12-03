<?php

date_default_timezone_set('America/La_Paz');
header('Content-Type: text/plain; charset=utf-8');
@set_time_limit(0);
if (function_exists('ob_implicit_flush')) {
    @ob_implicit_flush(true);
}

// ── 1. DETECCIÓN DE PHP CLI, DIRECTORIOS Y ENTORNO ───────────────────────────
function detectPhpBinary(): string
{
    if (DIRECTORY_SEPARATOR !== '\\') {
        $candidates = [
            '/usr/local/bin/php',
            '/opt/cpanel/ea-php83/root/usr/bin/php',
            '/opt/cpanel/ea-php82/root/usr/bin/php',
            '/usr/bin/php',
        ];
        foreach ($candidates as $bin) {
            if (is_file($bin) && is_executable($bin)) {
                return $bin;
            }
        }
        if (defined('PHP_BINARY') && PHP_BINARY && !preg_match('/(fpm|cgi|lsphp)/i', PHP_BINARY)) {
            return PHP_BINARY;
        }
        return 'php';
    }

    if (defined('PHP_BINARY') && PHP_BINARY && preg_match('/php\.exe$/i', PHP_BINARY)) {
        return PHP_BINARY;
    }

    return 'php';
}

function detectComposerCommand(string $phpBin, string $projectRoot): string
{
    if (DIRECTORY_SEPARATOR !== '\\') {
        $candidates = [
            '/opt/cpanel/composer/bin/composer',
            '/usr/local/bin/composer',
            '/usr/bin/composer',
        ];
        foreach ($candidates as $bin) {
            if (is_file($bin) && is_executable($bin)) {
                $head = (string) @file_get_contents($bin, false, null, 0, 64);
                if (str_contains($head, 'sh') && !str_contains($head, 'php')) {
                    return "\"{$bin}\"";
                }
                return "\"{$phpBin}\" -d memory_limit=-1 \"{$bin}\"";
            }
        }
        if (is_file("{$projectRoot}/composer.phar")) {
            return "\"{$phpBin}\" -d memory_limit=-1 \"{$projectRoot}/composer.phar\"";
        }
        $which = trim((string) shell_exec('which composer 2>/dev/null'));
        if ($which !== '' && is_file($which)) {
            $head = (string) @file_get_contents($which, false, null, 0, 64);
            if (str_contains($head, 'sh') && !str_contains($head, 'php')) {
                return "\"{$which}\"";
            }
            return "\"{$phpBin}\" -d memory_limit=-1 \"{$which}\"";
        }
        return 'composer';
    }

    if (is_file("{$projectRoot}/composer.phar")) {
        return "\"{$phpBin}\" -d memory_limit=-1 \"{$projectRoot}/composer.phar\"";
    }

    return 'composer';
}

$phpBin = detectPhpBinary();

// Detectar la raíz del proyecto Laravel y la carpeta public_html
$currentDir = str_replace('\\', '/', __DIR__);

if (basename($currentDir) === 'public_html') {
    // Si deploy.php se ejecuta desde public_html, buscar el proyecto en ../MiSocio, ../misocio o ../app
    $parentDir   = dirname($currentDir);
    $projectRoot = $parentDir;
    foreach (['MiSocio', 'misocio', 'app'] as $candidate) {
        if (is_dir("{$parentDir}/{$candidate}") && file_exists("{$parentDir}/{$candidate}/artisan")) {
            $projectRoot = "{$parentDir}/{$candidate}";
            break;
        }
    }
    if ($projectRoot === $parentDir && is_dir("{$parentDir}/MiSocio")) {
        $projectRoot = "{$parentDir}/MiSocio";
    }
    $publicHtml = $currentDir;
} elseif (basename($currentDir) === 'public') {
    $projectRoot = dirname($currentDir);
    $parentDir   = dirname($projectRoot);
    $publicHtml  = is_dir("{$parentDir}/public_html") ? "{$parentDir}/public_html" : $currentDir;
} else {
    $projectRoot = $currentDir;
    $parentDir   = dirname($projectRoot);
    $publicHtml  = is_dir("{$parentDir}/public_html") ? "{$parentDir}/public_html" : "{$projectRoot}/public";
}

// Detección de misocio.bo / Producción / Subdominios (ej: demo.misocio.bo)
$httpHost  = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
$hostClean = strtolower(trim(explode(':', $httpHost)[0]));
$cliArgs   = $argv ?? [];

// Un subdominio es cualquier *.misocio.bo excepto www.misocio.bo y misocio.bo
$isSubdominio = false;
if (str_ends_with($hostClean, '.misocio.bo') && $hostClean !== 'www.misocio.bo' && $hostClean !== 'misocio.bo') {
    $isSubdominio = true;
} elseif (preg_match('/([a-z0-9_-]+)\.misocio\.bo/i', $currentDir . ' ' . $projectRoot, $mPath)) {
    if (strtolower($mPath[1]) !== 'www') {
        $isSubdominio = true;
        if ($hostClean === '') {
            $hostClean = strtolower($mPath[0]);
        }
    }
} elseif (
    in_array('--subdomain', $cliArgs, true) ||
    in_array('--no-public-html', $cliArgs, true) ||
    isset($_GET['subdomain']) ||
    isset($_GET['no-public-html'])
) {
    $isSubdominio = true;
}

// Entorno de producción principal (misocio.bo / www.misocio.bo / /home/misocio405/MiSocio)
$isMiSocio = (!$isSubdominio) && (
    $hostClean === 'misocio.bo'
    || $hostClean === 'www.misocio.bo'
    || in_array('--production', $cliArgs, true)
    || in_array('--misocio', $cliArgs, true)
    || isset($_GET['production'])
    || isset($_GET['misocio'])
    || (DIRECTORY_SEPARATOR !== '\\' && (
        (str_contains($projectRoot, 'misocio405') || str_contains(strtolower($projectRoot), 'misocio') || str_contains(strtolower(php_uname('n')), 'misocio')) &&
        is_dir($publicHtml) &&
        realpath($publicHtml) !== realpath("{$projectRoot}/public")
    ))
);

$syncPublicHtml = $isMiSocio
    && is_dir($publicHtml)
    && realpath($publicHtml) !== realpath("{$projectRoot}/public");

$skipGit = in_array('--skip-git', $cliArgs, true) || isset($_GET['skip-git']);

function run(string $cmd): int
{
    echo "$ {$cmd}\n";
    $output = [];
    $code   = 0;
    exec($cmd . ' 2>&1', $output, $code);
    echo (implode("\n", $output) ?: '(sin salida)') . "\n";
    if ($code !== 0) {
        echo "[ERROR] Código de salida: {$code}\n";
    }
    echo "\n";
    return $code;
}

function setEnvValue(string &$content, string $key, string $value): void
{
    $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $content));
    $found = false;
    foreach ($lines as $i => $line) {
        $trimmed = trim($line);
        if (str_starts_with($trimmed, "{$key}=")) {
            $lines[$i] = "{$key}={$value}";
            $found = true;
            break;
        }
    }
    if (!$found) {
        $lines[] = "{$key}={$value}";
    }
    $content = implode("\n", $lines);
}

function setEnvIfEmpty(string &$content, string $key, string $value): void
{
    $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $content));
    foreach ($lines as $i => $line) {
        $trimmed = trim($line);
        if (str_starts_with($trimmed, "{$key}=")) {
            $current = trim(substr($trimmed, strlen($key) + 1), " \t\"'");
            if ($current === '') {
                $lines[$i] = "{$key}={$value}";
                $content = implode("\n", $lines);
            }
            return;
        }
    }
    $lines[] = "{$key}={$value}";
    $content = implode("\n", $lines);
}

function removeEnvKey(string &$content, string $key): void
{
    $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $content));
    $filtered = array_filter($lines, fn (string $line) => !str_starts_with(trim($line), "{$key}="));
    $content = implode("\n", $filtered);
}

/**
 * Copia recursiva de un directorio a otro excluyendo nombres indicados (ej: 'storage').
 */
function copyDirectory(string $src, string $dst, array $exclude = []): void
{
    $src = rtrim($src, '/\\');
    $dst = rtrim($dst, '/\\');

    if (!is_dir($dst)) {
        mkdir($dst, 0755, true);
    }

    // Preferir rsync en sistemas Unix/Linux (preserva dotfiles y soporta exclusiones limpiamente)
    if (DIRECTORY_SEPARATOR !== '\\') {
        $rsyncBin = trim((string) shell_exec('which rsync 2>/dev/null'));
        if ($rsyncBin !== '') {
            $excludeArgs = '';
            foreach ($exclude as $ex) {
                $excludeArgs .= ' --exclude=' . escapeshellarg('/' . ltrim($ex, '/'));
            }
            $out  = [];
            $code = 0;
            exec("\"{$rsyncBin}\" -a{$excludeArgs} \"{$src}/\" \"{$dst}/\" 2>&1", $out, $code);
            if ($code === 0) {
                return;
            }
        }
    }

    // Fallback: copia recursiva en PHP puro
    $dir = opendir($src);
    if (!$dir) {
        return;
    }

    while (($file = readdir($dir)) !== false) {
        if ($file === '.' || $file === '..' || in_array($file, $exclude, true)) {
            continue;
        }
        $srcPath = "{$src}/{$file}";
        $dstPath = "{$dst}/{$file}";

        if (is_link($srcPath)) {
            continue;
        }

        if (is_dir($srcPath)) {
            copyDirectory($srcPath, $dstPath);
        } else {
            copy($srcPath, $dstPath);
        }
    }
    closedir($dir);
}

echo "=== Despliegue MiSocio: " . date('Y-m-d H:i:s') . " ===\n";
if ($isSubdominio) {
    echo "Entorno detectado: SUBDOMINIO (" . ($hostClean ?: 'subdominio.misocio.bo') . ")\n";
    echo "Modo public_html:  OMITIDO (el subdominio sirve directamente desde su carpeta raíz/public)\n";
} elseif ($isMiSocio) {
    echo "Entorno detectado: PRODUCCIÓN PRINCIPAL (misocio.bo)\n";
    echo "Modo public_html:  " . ($syncPublicHtml ? "HABILITADO (sincronizando public -> public_html)\n" : "MISMO DIRECTORIO\n");
} else {
    echo "Entorno detectado: LOCAL / DESARROLLO\n";
}
echo "PHP CLI:      {$phpBin}\n";
echo "Project Root: {$projectRoot}\n";
echo "Public HTML:  {$publicHtml}\n\n";

// ── 2. ACTUALIZACIÓN DE CÓDIGO (GIT) ─────────────────────────────────────────
if (!$skipGit) {
    run("git -C \"{$projectRoot}\" fetch origin");
    run("git -C \"{$projectRoot}\" reset --hard origin/master");

    // Ejecutar despliegue cPanel solo si existe .cpanel.yml y uapi en el servidor
    if (DIRECTORY_SEPARATOR !== '\\' && is_file("{$projectRoot}/.cpanel.yml") && is_executable('/usr/bin/uapi')) {
        run("/usr/bin/uapi VersionControlDeployment create repository_root='{$projectRoot}'");
    }
} else {
    echo "ℹ Actualización Git omitida (--skip-git).\n\n";
}

// ── 3. COMPOSER DEPENDENCIAS ─────────────────────────────────────────────────
$composerCmd   = detectComposerCommand($phpBin, $projectRoot);
$composerFlags = '--no-interaction --prefer-dist --optimize-autoloader --ignore-platform-reqs';
if ($isMiSocio || $isSubdominio) {
    $composerFlags .= ' --no-dev';
}

// Detectar si composer.lock está desactualizado respecto a composer.json (o no existe)
$composerAction = 'install';
$lockFile       = "{$projectRoot}/composer.lock";
$jsonFile       = "{$projectRoot}/composer.json";
if (!is_file($lockFile)) {
    $composerAction = 'update';
} elseif (is_file($jsonFile)) {
    $lockData = json_decode((string) @file_get_contents($lockFile), true);
    $jsonData = json_decode((string) @file_get_contents($jsonFile), true);
    $reqPkgs  = array_keys($jsonData['require'] ?? []);
    $lockPkgs = array_column($lockData['packages'] ?? [], 'name');
    foreach ($reqPkgs as $pkg) {
        if (str_contains($pkg, '/') && !in_array($pkg, $lockPkgs, true)) {
            echo "ℹ Paquete '{$pkg}' presente en composer.json pero ausente en composer.lock → ejecutando composer update.\n";
            $composerAction = 'update';
            break;
        }
    }
}

$composerEnvPrefix = DIRECTORY_SEPARATOR !== '\\' ? 'COMPOSER_HOME=/tmp HOME=/tmp COMPOSER_MEMORY_LIMIT=-1 ' : '';
$composerCode = run("{$composerEnvPrefix}{$composerCmd} {$composerAction} --working-dir=\"{$projectRoot}\" {$composerFlags}");
if ($composerCode !== 0 && $composerAction === 'install') {
    echo "ℹ composer install falló (código {$composerCode}), reintentando con composer update...\n";
    run("{$composerEnvPrefix}{$composerCmd} update --working-dir=\"{$projectRoot}\" {$composerFlags}");
}

// ── 4. DIRECTORIOS Y PERMISOS ────────────────────────────────────────────────
$dirs = [
    "{$projectRoot}/bootstrap/cache",
    "{$projectRoot}/storage/framework/cache",
    "{$projectRoot}/storage/framework/cache/data",
    "{$projectRoot}/storage/framework/sessions",
    "{$projectRoot}/storage/framework/views",
    "{$projectRoot}/storage/logs",
    "{$projectRoot}/storage/app/public",
    "{$projectRoot}/storage/app/private",
];
foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
        echo "Creado: {$dir}\n";
    }
}
if (DIRECTORY_SEPARATOR !== '\\') {
    // Permitir que Apache (nobody) atraviese projectRoot hacia el enlace simbólico storage/app/public sin listar el directorio raíz
    run("chmod 711 \"{$projectRoot}\"");
    run("chmod -R 775 \"{$projectRoot}/bootstrap/cache\"");
    run("chmod -R 775 \"{$projectRoot}/storage\"");
    run("chmod -R a+rX \"{$projectRoot}/storage/app/public\"");
}

// ── 5. CONFIGURACIÓN DEL ARCHIVO .ENV ────────────────────────────────────────
$envFile = "{$projectRoot}/.env";
if (!file_exists($envFile)) {
    if (copy("{$projectRoot}/.env.example", $envFile)) {
        echo "Creado .env desde .env.example\n";
    } else {
        echo "[ERROR] No se pudo copiar .env.example a .env\n";
    }
}

$envContent = file_exists($envFile) ? (string) file_get_contents($envFile) : '';

if ($isMiSocio) {
    echo "Aplicando configuración de producción para misocio.bo...\n";
    $prodKeys = [
        // Base de datos de producción principal
        'DB_CONNECTION' => 'mysql',
        'DB_HOST'       => '127.0.0.1',
        'DB_PORT'       => '3306',
        'DB_DATABASE'   => 'misocio405_db',
        'DB_USERNAME'   => 'misocio405_admin',
        'DB_PASSWORD'   => 'Nagato5421',

        // Aplicación y entorno
        'APP_NAME'            => 'MiSocio',
        'APP_ENV'             => 'production',
        'APP_DEBUG'           => 'false',
        'APP_URL'             => 'https://misocio.bo',
        'APP_LOCALE'          => 'es',
        'APP_FALLBACK_LOCALE' => 'es',
        'APP_FAKER_LOCALE'    => 'es_ES',
        'APP_TIMEZONE'        => 'America/La_Paz',
        'DB_TIMEZONE'         => '-04:00',

        // Drivers óptimos para cPanel / hosting compartido
        'FILESYSTEM_DISK'      => 'local',
        'SESSION_DRIVER'       => 'file',
        'SESSION_LIFETIME'     => '480',
        'CACHE_STORE'          => 'file',
        'QUEUE_CONNECTION'     => 'sync',
        'BROADCAST_CONNECTION' => 'log',

        // Green API (WhatsApp notificaciones Landlord / Tenant)
        'GREENAPI_INSTANCE_ID'    => '7105294457',
        'GREENAPI_API_TOKEN'      => '1d9e8f6aeba546be88e19267d6a0ff6fdf5c10c12ba04a6d80',
        'GREENAPI_LANDLORD_PHONE' => '59173010688',

        // WebPush VAPID (notificaciones en segundo plano Android/Windows)
        'VAPID_SUBJECT'     => 'mailto:admin@misocio.bo',
        'VAPID_PUBLIC_KEY'  => 'BMbZkyIRqx9E6HUIaIE4wpzI0At2a0n8Y6zdm5v0GxkNB1f7DB8ELkZZrRW7LJIFlgWva31PRZvMRdNEp2XPiNU',
        'VAPID_PRIVATE_KEY' => 'Ox1prTG-jJ5zxupDJi2yT5v2k-bE9yKk1eEuRW_d1zk',

        // Vite
        'VITE_APP_NAME' => '"${APP_NAME}"',
    ];

    foreach ($prodKeys as $key => $val) {
        setEnvValue($envContent, $key, $val);
    }

    // Usar storage/app/public por defecto (servido vía enlace simbólico public_html/storage)
    removeEnvKey($envContent, 'FILESYSTEM_PUBLIC_ROOT');

    // Defaults de DS Printer sin sobrescribir personalizaciones del servidor
    setEnvIfEmpty($envContent, 'DS_PRINTER_DEFAULT', 'MiSocio');
    setEnvIfEmpty($envContent, 'DS_PRINTER_PAPER', '80mm');
} elseif ($isSubdominio) {
    // En subdominio preservar su base de datos propia (no sobrescribir con misocio405_db)
    $subdomainHost = $hostClean ?: 'subdominio.misocio.bo';
    echo "Configurando entorno de producción para subdominio ({$subdomainHost})...\n";
    echo "✔ Se preserva la base de datos configurada para esta instancia.\n";

    $subdomainKeys = [
        'APP_NAME'            => 'MiSocio',
        'APP_ENV'             => 'production',
        'APP_DEBUG'           => 'false',
        'APP_URL'             => "https://{$subdomainHost}",
        'APP_LOCALE'          => 'es',
        'APP_FALLBACK_LOCALE' => 'es',
        'APP_FAKER_LOCALE'    => 'es_ES',
        'APP_TIMEZONE'        => 'America/La_Paz',
        'DB_TIMEZONE'         => '-04:00',

        'SESSION_DRIVER'       => 'file',
        'SESSION_LIFETIME'     => '480',
        'CACHE_STORE'          => 'file',
        'QUEUE_CONNECTION'     => 'sync',
        'BROADCAST_CONNECTION' => 'log',

        // WebPush VAPID
        'VAPID_SUBJECT'     => "mailto:admin@{$subdomainHost}",
        'VAPID_PUBLIC_KEY'  => 'BMbZkyIRqx9E6HUIaIE4wpzI0At2a0n8Y6zdm5v0GxkNB1f7DB8ELkZZrRW7LJIFlgWva31PRZvMRdNEp2XPiNU',
        'VAPID_PRIVATE_KEY' => 'Ox1prTG-jJ5zxupDJi2yT5v2k-bE9yKk1eEuRW_d1zk',

        'VITE_APP_NAME' => '"${APP_NAME}"',
    ];

    foreach ($subdomainKeys as $key => $val) {
        setEnvValue($envContent, $key, $val);
    }

    setEnvIfEmpty($envContent, 'GREENAPI_INSTANCE_ID', '7105294457');
    setEnvIfEmpty($envContent, 'GREENAPI_API_TOKEN', '1d9e8f6aeba546be88e19267d6a0ff6fdf5c10c12ba04a6d80');
    setEnvIfEmpty($envContent, 'GREENAPI_LANDLORD_PHONE', '59173010688');
    setEnvIfEmpty($envContent, 'DS_PRINTER_DEFAULT', 'MiSocio');
    setEnvIfEmpty($envContent, 'DS_PRINTER_PAPER', '80mm');
} else {
    // Entorno local: no sobrescribir DB ni APP_URL locales, solo completar claves faltantes
    setEnvIfEmpty($envContent, 'VAPID_SUBJECT', 'mailto:admin@misocio.bo');
    setEnvIfEmpty($envContent, 'VAPID_PUBLIC_KEY', 'BMbZkyIRqx9E6HUIaIE4wpzI0At2a0n8Y6zdm5v0GxkNB1f7DB8ELkZZrRW7LJIFlgWva31PRZvMRdNEp2XPiNU');
    setEnvIfEmpty($envContent, 'VAPID_PRIVATE_KEY', 'Ox1prTG-jJ5zxupDJi2yT5v2k-bE9yKk1eEuRW_d1zk');
    setEnvIfEmpty($envContent, 'DS_PRINTER_DEFAULT', 'MiSocio');
    setEnvIfEmpty($envContent, 'DS_PRINTER_PAPER', '80mm');
}

file_put_contents($envFile, trim($envContent) . "\n");
if (DIRECTORY_SEPARATOR !== '\\') {
    @chmod($envFile, 0600);
}
echo "✔ Archivo .env configurado correctamente.\n\n";

// Asegurar APP_KEY si aún no existe
if (!preg_match('/^APP_KEY=base64:/m', $envContent)) {
    run("\"{$phpBin}\" \"{$projectRoot}/artisan\" key:generate --force");
}

// Asegurar claves VAPID si quedaron vacías
if (!preg_match('/^VAPID_PUBLIC_KEY=\S+/m', $envContent) || !preg_match('/^VAPID_PRIVATE_KEY=\S+/m', $envContent)) {
    run("\"{$phpBin}\" \"{$projectRoot}/artisan\" webpush:vapid");
}

// ── 6. ARTISAN MIGRATE Y CACHÉS ──────────────────────────────────────────────
run("\"{$phpBin}\" \"{$projectRoot}/artisan\" migrate --force");
run("\"{$phpBin}\" \"{$projectRoot}/artisan\" optimize:clear"); // limpia config, route, view, event y cache
run("\"{$phpBin}\" \"{$projectRoot}/artisan\" config:cache");
run("\"{$phpBin}\" \"{$projectRoot}/artisan\" route:cache");
// Nota: view:cache se omite intencionalmente (Blade compila vistas bajo demanda tras optimize:clear).

// ── 7. VERIFICACIÓN DE ENCODING UTF-8 EN VISTAS ──────────────────────────────
echo "=== Verificación de encoding ===\n";
if (DIRECTORY_SEPARATOR !== '\\') {
    $check = shell_exec("grep -rl $'\\xc3\\x83\\|\\xc3\\x82' \"{$projectRoot}/resources/views/\" 2>/dev/null");
    echo $check ? "ARCHIVOS ROTOS:\n{$check}" : "Encoding OK en todas las vistas\n";
} else {
    $broken = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$projectRoot}/resources/views"));
    foreach ($it as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
            $raw = (string) file_get_contents($file->getPathname());
            if (str_contains($raw, "\xc3\x83") || str_contains($raw, "\xc3\x82")) {
                $broken[] = $file->getPathname();
            }
        }
    }
    echo $broken ? "ARCHIVOS ROTOS:\n" . implode("\n", $broken) . "\n" : "Encoding OK en todas las vistas\n";
}
echo "\n";

// ── 8. SINCRONIZACIÓN PUBLIC -> PUBLIC_HTML, INDEX.PHP Y STORAGE ─────────────
if ($syncPublicHtml) {
    echo "=== Sincronizando carpeta public -> public_html ===\n";
    $publicSource  = "{$projectRoot}/public";
    $projectFolder = basename($projectRoot);

    if (is_dir($publicSource)) {
        // Copiar todo public/ excepto 'storage' (storage se sirve mediante enlace simbólico) y 'manifest.json' (lo sirve Laravel dinámicamente con el color del tenant)
        copyDirectory($publicSource, $publicHtml, ['storage', 'manifest.json']);
        if (file_exists("{$publicHtml}/manifest.json")) {
            @unlink("{$publicHtml}/manifest.json");
            echo "✔ Eliminado manifest.json estático en {$publicHtml} para usar /manifest.json dinámico por tenant.\n";
        }
        echo "✔ Archivos públicos sincronizados (assets, css, js, sw.js, software, .htaccess, index.php, deploy.php) a {$publicHtml}\n";

        // Ajustar index.php en public_html para que apunte a /../{projectFolder}/ (ej: /../MiSocio/)
        $indexDest = "{$publicHtml}/index.php";
        if (file_exists($indexDest)) {
            $indexContent = (string) file_get_contents($indexDest);
            $quotedFolder = preg_quote($projectFolder, '#');

            // Reemplazar __DIR__.'/../ por __DIR__.'/../MiSocio/ evitando duplicación
            $indexContent = (string) preg_replace(
                "#(__DIR__\s*\.\s*['\"]/\.\./)(?!{$quotedFolder}/)#",
                '$1' . $projectFolder . '/',
                $indexContent
            );

            // Reemplazo explícito para rutas clave
            $indexContent = str_replace(
                ["'/../storage/", "'/../vendor/", "'/../bootstrap/"],
                ["'/../{$projectFolder}/storage/", "'/../{$projectFolder}/vendor/", "'/../{$projectFolder}/bootstrap/"],
                $indexContent
            );

            file_put_contents($indexDest, $indexContent);
            echo "✔ index.php en {$publicHtml} configurado para apuntar a /../{$projectFolder}/\n";
        }

        // En cPanel/Linux adaptar .htaccess (+FollowSymLinks -> +SymLinksIfOwnerMatch para evitar 500 en Apache)
        $htaccessDest = "{$publicHtml}/.htaccess";
        if (DIRECTORY_SEPARATOR !== '\\' && file_exists($htaccessDest)) {
            $ht = (string) file_get_contents($htaccessDest);
            if (str_contains($ht, '+FollowSymLinks')) {
                $ht = str_replace('+FollowSymLinks', '+SymLinksIfOwnerMatch', $ht);
                file_put_contents($htaccessDest, $ht);
                echo "✔ .htaccess en {$publicHtml} adaptado con +SymLinksIfOwnerMatch para cPanel.\n";
            }
        }

        // Crear/actualizar enlace simbólico public_html/storage -> {projectRoot}/storage/app/public (modelo FADI)
        if (DIRECTORY_SEPARATOR !== '\\') {
            $storageTarget = "{$projectRoot}/storage/app/public";
            $storageLink   = "{$publicHtml}/storage";

            // Si existía un directorio real antiguo en public_html/storage, resguardar sus archivos en storage/app/public antes de enlazar
            if (is_dir($storageLink) && !is_link($storageLink)) {
                echo "ℹ Resguardando archivos previos de {$storageLink} hacia {$storageTarget} antes de crear enlace simbólico...\n";
                run("rsync -a \"{$storageLink}/\" \"{$storageTarget}/\"");
                run("rm -rf \"{$storageLink}\"");
            } elseif (is_link($storageLink) || file_exists($storageLink)) {
                @unlink($storageLink);
            }

            run("ln -sfn \"{$storageTarget}\" \"{$storageLink}\"");
            echo "✔ Enlace simbólico de storage: {$storageLink} -> " . (is_link($storageLink) ? readlink($storageLink) : 'ERROR') . "\n";
        }
    } else {
        echo "[ERROR] No se encontró la carpeta {$publicSource}\n";
    }
    echo "\n";
} elseif ($isSubdominio) {
    $subdomainHost = $hostClean ?: 'subdominio.misocio.bo';
    echo "=== Omitiendo sincronización a public_html (Subdominio: {$subdomainHost}) ===\n";
    echo "✔ En subdominios los archivos se sirven directamente desde su propia carpeta public.\n";

    if (DIRECTORY_SEPARATOR !== '\\') {
        $storageTarget = "{$projectRoot}/storage/app/public";
        $storageLink   = "{$projectRoot}/public/storage";
        if (is_dir($storageLink) && !is_link($storageLink)) {
            run("rsync -a \"{$storageLink}/\" \"{$storageTarget}/\"");
            run("rm -rf \"{$storageLink}\"");
        } elseif (is_link($storageLink) || file_exists($storageLink)) {
            @unlink($storageLink);
        }
        run("ln -sfn \"{$storageTarget}\" \"{$storageLink}\"");
        echo "✔ Enlace simbólico public/storage verificado para {$subdomainHost}.\n";
    }
    echo "\n";
} else {
    // Entorno local: asegurar enlace simbólico public/storage -> storage/app/public
    $storageLink = "{$projectRoot}/public/storage";
    if (!is_link($storageLink) && !file_exists($storageLink)) {
        run("\"{$phpBin}\" \"{$projectRoot}/artisan\" storage:link");
    }
}

// ── 9. RESUMEN Y RECORDATORIO DE CRON ────────────────────────────────────────
echo "=== Resumen del Despliegue ===\n";
$lastCommit = trim((string) shell_exec("git -C \"{$projectRoot}\" log -1 --oneline 2>&1"));
echo "Commit activo: {$lastCommit}\n";
echo "PHP versión:   " . PHP_VERSION . "\n";
echo "Cron sugerido: * * * * * {$phpBin} {$projectRoot}/artisan schedule:run >> /dev/null 2>&1\n\n";
echo "=== Despliegue Finalizado: " . date('Y-m-d H:i:s') . " ===\n";
