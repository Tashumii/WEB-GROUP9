<?php
// Router for PHP built-in server in production (php -S ignores .htaccess).
// Usage: php -S 127.0.0.1:8080 -t . backend/production-router.php
// Denies sensitive files that Apache blocks via .htaccess.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = urldecode((string)$path);

// Deny any dotfile/dot-directory (except ACME challenges), database dumps,
// markdown notes, logs, and internal docs.
if (preg_match('#(^|/)\.(?!well-known/)[^/]+(/|$)#', $path)
    || preg_match('#\.(sql|env|sqlite|log|md|ini|bak|old|orig|sh|yml|yaml)$#i', $path)
    || preg_match('#^/docs(/|$)#i', $path)) {
    http_response_code(404);
    return true;
}

return false;
