<?php
// app config helpers
// Provides a portable base_url() helper to avoid hardcoded paths.
if (!defined('BASE_URL')) {
    // Attempt to derive base URL from script name; fallback to empty string.
    // Many scripts live in subfolders (auth/, resume/, dashboard/) so derive
    // the project root by stripping common subfolders when present.
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $baseDir = rtrim(dirname($scriptName), '/\\');

    if ($baseDir === '.' || $baseDir === '\\' || $baseDir === '/') {
        $baseDir = '';
    } else {
        // If the script is inside a known app subdirectory, step up until we reach the project root
        $commonSubdirs = ['auth', 'resume', 'dashboard', 'portfolio', 'api', 'assets', 'config', 'uploads', 'resume_templates', 'generated_resumes', 'builder'];
        // Normalize path segments
        $segments = array_values(array_filter(explode('/', $baseDir), fn($s) => $s !== '' && $s !== '.'));
        // Walk segments from right to left while the last segment looks like a known subdir
        while (!empty($segments) && in_array(end($segments), $commonSubdirs, true)) {
            array_pop($segments);
        }
        $baseDir = '/' . implode('/', $segments);
        if ($baseDir === '/') $baseDir = '';
    }

    define('BASE_URL', $baseDir);
}

function base_url(string $path = ''): string
{
    $base = BASE_URL;
    if ($path === '') {
        return $base === '' ? '/' : $base;
    }
    // Ensure leading slash
    $path = '/' . ltrim($path, '/');
    if ($base === '' || $base === '/') {
        return $path;
    }
    return rtrim($base, '/') . $path;
}

/**
 * site_url builds an absolute URL including scheme, host and port when necessary.
 * Example: site_url('uploads/file.html') -> "http://localhost:8080/resume_builder/uploads/file.html"
 */
function site_url(string $path = ''): string
{
    // Determine scheme
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && ($_SERVER['SERVER_PORT'] == '443'));
    $scheme = $https ? 'https' : 'http';

    // Host (may include port in HTTP_HOST)
    $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');

    // Allow explicit overrides via environment variables for tricky dev setups
    $overrideHost = getenv('SITE_HOST') ?: null;
    $overridePort = getenv('SITE_PORT') ?: null;

    if ($overrideHost) {
        // if overrideHost includes port, honor it
        $host = $overrideHost;
    }

    // Normalize host: if host contains no port and an overridePort is provided (or SERVER_PORT is nonstandard), append it
    $hasPortInHost = (strpos($host, ':') !== false);
    $detectedPort = $_SERVER['SERVER_PORT'] ?? null;
    if ($overridePort) {
        // replace or append override port
        $host = preg_replace('/:\d+$/', '', $host) . ':' . $overridePort;
    } elseif (!$hasPortInHost && $detectedPort && !in_array((int)$detectedPort, [80, 443], true)) {
        $host = $host . ':' . $detectedPort;
    }

    // Build path relative to base_url
    $pathPart = base_url($path);
    // Ensure it starts with a slash for concatenation
    if (strpos($pathPart, '/') !== 0) $pathPart = '/' . $pathPart;

    return $scheme . '://' . $host . rtrim($pathPart, '/');
}
