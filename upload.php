<?php
session_start();

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Extensions interdites (exécutables côté serveur)
$forbidden = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'phps',
              'cgi', 'pl', 'py', 'sh', 'asp', 'aspx', 'jsp', 'htaccess', 'htpasswd'];

$messages = [];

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

if (empty($_FILES['files']) || !is_array($_FILES['files']['name'])) {
    // Cas typique : la requête dépasse post_max_size
    redirect([['type' => 'error', 'text' => 'Aucun fichier reçu (taille totale peut-être trop grande).']]);
}

$errors = [
    UPLOAD_ERR_INI_SIZE   => 'dépasse la taille maximale autorisée',
    UPLOAD_ERR_FORM_SIZE  => 'dépasse la taille maximale autorisée',
    UPLOAD_ERR_PARTIAL    => 'n\'a été que partiellement envoyé',
    UPLOAD_ERR_NO_FILE    => 'aucun fichier envoyé',
    UPLOAD_ERR_NO_TMP_DIR => 'dossier temporaire manquant',
    UPLOAD_ERR_CANT_WRITE => 'échec d\'écriture sur le disque',
    UPLOAD_ERR_EXTENSION  => 'bloqué par une extension PHP',
];

foreach ($_FILES['files']['name'] as $i => $originalName) {
    $error = $_FILES['files']['error'][$i];
    $tmp   = $_FILES['files']['tmp_name'][$i];

    if ($error === UPLOAD_ERR_NO_FILE) {
        continue;
    }
    if ($error !== UPLOAD_ERR_OK) {
        $messages[] = ['type' => 'error', 'text' => "« $originalName » : " . ($errors[$error] ?? 'erreur inconnue') . '.'];
        continue;
    }

    // Nettoyage du nom : pas de chemin, pas de caractères dangereux
    $name = basename($originalName);
    $name = preg_replace('/[^\p{L}\p{N}._ -]/u', '_', $name);
    $name = ltrim($name, '.');
    if ($name === '') {
        $name = 'fichier';
    }

    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (in_array($ext, $forbidden, true) || preg_match('/\.(php\d?|phtml|phar)\./i', $name)) {
        $messages[] = ['type' => 'error', 'text' => "« $originalName » : type de fichier interdit."];
        continue;
    }

    // Évite d'écraser un fichier existant
    $base = pathinfo($name, PATHINFO_FILENAME);
    $dest = $uploadDir . '/' . $name;
    $n = 1;
    while (file_exists($dest)) {
        $name = $base . " ($n)" . ($ext !== '' ? ".$ext" : '');
        $dest = $uploadDir . '/' . $name;
        $n++;
    }

    if (move_uploaded_file($tmp, $dest)) {
        $messages[] = ['type' => 'success', 'text' => "« $name » envoyé avec succès."];
    } else {
        $messages[] = ['type' => 'error', 'text' => "« $originalName » : impossible d'enregistrer le fichier."];
    }
}

redirect($messages);
