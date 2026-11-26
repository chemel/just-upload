<?php
session_start();

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$flash = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);

$files = [];
foreach (scandir($uploadDir) as $name) {
    $path = $uploadDir . '/' . $name;
    if ($name[0] === '.' || !is_file($path)) {
        continue;
    }
    $files[] = [
        'name'  => $name,
        'size'  => filesize($path),
        'mtime' => filemtime($path),
    ];
}
usort($files, fn($a, $b) => $b['mtime'] <=> $a['mtime']);

function formatSize(int $bytes): string
{
    $units = ['o', 'Ko', 'Mo', 'Go', 'To'];
    $i = 0;
    $size = $bytes;
    while ($size >= 1024 && $i < count($units) - 1) {
        $size /= 1024;
        $i++;
    }
    return round($size, $i ? 1 : 0) . ' ' . $units[$i];
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$maxUpload = ini_get('upload_max_filesize');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Just Upload</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen text-slate-800">
<div class="max-w-3xl mx-auto px-4 py-10">
    <h1 class="text-3xl font-bold mb-8">📁 Just Upload</h1>

    <?php foreach ($flash as $msg): ?>
        <div class="mb-4 rounded-lg px-4 py-3 text-sm <?= $msg['type'] === 'success'
            ? 'bg-green-100 text-green-800 border border-green-200'
            : 'bg-red-100 text-red-800 border border-red-200' ?>">
            <?= e($msg['text']) ?>
        </div>
    <?php endforeach; ?>

    <!-- Formulaire d'envoi -->
    <form action="upload.php" method="post" enctype="multipart/form-data"
          class="bg-white rounded-xl shadow p-6 mb-8">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <h2 class="text-lg font-semibold mb-4">Envoyer des fichiers</h2>

        <label id="dropzone" for="files"
               class="flex flex-col items-center justify-center w-full h-40 border-2 border-dashed border-slate-300 rounded-lg cursor-pointer hover:border-blue-400 hover:bg-blue-50 transition">
            <span class="text-slate-500">Glissez vos fichiers ici ou <span class="text-blue-600 underline">parcourez</span></span>
            <span class="text-xs text-slate-400 mt-1">Taille max par fichier : <?= e($maxUpload) ?></span>
            <span id="file-list" class="text-sm text-slate-700 mt-3 text-center px-4"></span>
            <input id="files" type="file" name="files[]" multiple class="hidden" required>
        </label>

        <button type="submit"
                class="mt-4 w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2.5 rounded-lg transition">
            Envoyer
        </button>
    </form>

    <!-- Liste des fichiers -->
    <form action="delete.php" method="post" class="bg-white rounded-xl shadow p-6"
          onsubmit="return confirm('Supprimer les fichiers sélectionnés ?');">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold">Fichiers envoyés (<?= count($files) ?>)</h2>
            <?php if ($files): ?>
                <button type="submit" id="delete-btn" disabled
                        class="bg-red-600 hover:bg-red-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                    Supprimer la sélection
                </button>
            <?php endif; ?>
        </div>

        <?php if (!$files): ?>
            <p class="text-slate-500 text-sm">Aucun fichier pour le moment.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                    <tr class="text-left text-slate-500 border-b">
                        <th class="py-2 pr-2 w-8"><input type="checkbox" id="select-all" class="h-4 w-4"></th>
                        <th class="py-2 pr-2">Nom</th>
                        <th class="py-2 pr-2 text-right">Taille</th>
                        <th class="py-2 text-right">Date</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($files as $f): ?>
                        <tr class="border-b last:border-0 hover:bg-slate-50">
                            <td class="py-2 pr-2">
                                <input type="checkbox" name="files[]" value="<?= e($f['name']) ?>" class="file-cb h-4 w-4">
                            </td>
                            <td class="py-2 pr-2 break-all">
                                <a href="uploads/<?= e(rawurlencode($f['name'])) ?>" target="_blank"
                                   class="text-blue-600 hover:underline"><?= e($f['name']) ?></a>
                            </td>
                            <td class="py-2 pr-2 text-right whitespace-nowrap"><?= formatSize($f['size']) ?></td>
                            <td class="py-2 text-right whitespace-nowrap text-slate-500"><?= date('d/m/Y H:i', $f['mtime']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </form>
</div>

<script>
    const input = document.getElementById('files');
    const dropzone = document.getElementById('dropzone');
    const list = document.getElementById('file-list');

    const showFiles = () => {
        list.textContent = [...input.files].map(f => f.name).join(', ');
    };
    input.addEventListener('change', showFiles);

    ['dragover', 'dragenter'].forEach(ev => dropzone.addEventListener(ev, e => {
        e.preventDefault();
        dropzone.classList.add('border-blue-400', 'bg-blue-50');
    }));
    ['dragleave', 'drop'].forEach(ev => dropzone.addEventListener(ev, e => {
        e.preventDefault();
        dropzone.classList.remove('border-blue-400', 'bg-blue-50');
    }));
    dropzone.addEventListener('drop', e => {
        input.files = e.dataTransfer.files;
        showFiles();
    });

    const selectAll = document.getElementById('select-all');
    const boxes = document.querySelectorAll('.file-cb');
    const deleteBtn = document.getElementById('delete-btn');
    const refresh = () => {
        const n = [...boxes].filter(b => b.checked).length;
        if (deleteBtn) deleteBtn.disabled = n === 0;
        if (selectAll) selectAll.checked = n > 0 && n === boxes.length;
    };
    selectAll?.addEventListener('change', () => {
        boxes.forEach(b => b.checked = selectAll.checked);
        refresh();
    });
    boxes.forEach(b => b.addEventListener('change', refresh));
</script>
</body>
</html>
