<?php
session_start();

$uploadDir = realpath(__DIR__ . '/uploads');

function redirect(array $messages): void
{
    $_SESSION['flash'] = $messages;
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect([]);
}

if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    redirect([['type' => 'error', 'text' => 'Jeton de sécurité invalide, veuillez réessayer.']]);
}

$selected = $_POST['files'] ?? [];
if (!is_array($selected) || !$selected || $uploadDir === false) {
    redirect([['type' => 'error', 'text' => 'Aucun fichier sélectionné.']]);
}

$deleted = 0;
$messages = [];

foreach ($selected as $name) {
    if (!is_string($name)) {
        continue;
    }
    $name = basename($name);
    if ($name === '' || $name[0] === '.') {
        continue; // protège .htaccess et fichiers cachés
    }

    $path = realpath($uploadDir . '/' . $name);
    // Vérifie que le fichier est bien dans le dossier uploads
    if ($path === false || dirname($path) !== $uploadDir || !is_file($path)) {
        $messages[] = ['type' => 'error', 'text' => "« $name » introuvable."];
        continue;
    }

    if (unlink($path)) {
        $deleted++;
    } else {
        $messages[] = ['type' => 'error', 'text' => "Impossible de supprimer « $name »."];
    }
}

if ($deleted > 0) {
    array_unshift($messages, [
        'type' => 'success',
        'text' => $deleted . ' fichier' . ($deleted > 1 ? 's supprimés' : ' supprimé') . '.',
    ]);
}

redirect($messages);
