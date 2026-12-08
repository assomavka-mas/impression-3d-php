<?php
// Contrôleur frontal : toutes les adresses passent par ce fichier (voir .htaccess).
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Serveur de développement PHP (php -S) : servir directement les fichiers statiques.
if (PHP_SAPI === 'cli-server' && $path !== '/' && !str_ends_with($path, '.php') && is_file(__DIR__ . $path)) {
    return false;
}

require __DIR__ . '/../src/bootstrap.php';

dispatch($path);
