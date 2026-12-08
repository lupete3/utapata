<?php

/**
 * Fabrique l'archive à envoyer sur l'hébergement (public_html de utapata.com).
 *
 * Utilisation (depuis le dossier utapata/) :
 *     php deploy/build-release.php
 *
 * Étapes :
 *  1. compile le CSS et le JS (npm run build) ;
 *  2. exporte les fichiers COMMITÉS (git archive) : jamais de .env, de CSV brut ni de fichier local ;
 *  3. ajoute les fichiers générés non versionnés (public/build, ressources Filament) ;
 *  4. installe les dépendances PHP sans les outils de développement ;
 *  5. retire ce qui ne sert pas en production (tests, consignes IA…) ;
 *  6. place deploy/root.htaccess à la racine et crée l'archive dans ../releases/.
 */
$appDir = dirname(__DIR__);
$repoDir = dirname($appDir);
$releasesDir = $repoDir.DIRECTORY_SEPARATOR.'releases';
$stamp = date('Ymd-His');
$archivePath = $releasesDir.DIRECTORY_SEPARATOR.'utapata-'.$stamp.'.zip';

/**
 * Avec --dir=CHEMIN, la version de production est laissée dans ce dossier (vide ou inexistant)
 * au lieu d'être zippée : c'est ce qu'utilise GitHub Actions pour remplir la branche « deploy ».
 */
$outputDir = null;

foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--dir=')) {
        $outputDir = substr($argument, strlen('--dir='));
    }
}

if ($outputDir !== null && is_dir($outputDir) && count(scandir($outputDir)) > 2) {
    fwrite(STDERR, "Le dossier {$outputDir} doit être vide.\n");
    exit(1);
}

$stagingDir = $outputDir ?? sys_get_temp_dir().DIRECTORY_SEPARATOR.'utapata-release-'.$stamp;

/** Fichiers générés, absents de Git, mais nécessaires en production. */
$generatedPaths = ['public/build', 'public/js/filament', 'public/css/filament', 'public/fonts/filament'];

/** Fichiers et dossiers inutiles (ou à ne pas exposer) en production. */
$removedPaths = [
    'tests', 'phpunit.xml', 'deploy', '.claude', '.ai', '.mcp.json', 'AGENTS.md', 'CLAUDE.md', 'boost.json',
    'node_modules', 'package.json', 'package-lock.json', 'vite.config.js', '.npmrc', '.editorconfig',
    '.env.example', '.gitattributes', '.gitignore', 'resources/css', 'resources/js',
];

/**
 * Lance une commande et arrête le script si elle échoue.
 */
function run(string $command, string $workingDir): void
{
    echo "→ {$command}\n";
    $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $workingDir);

    if (! is_resource($process) || proc_close($process) !== 0) {
        fwrite(STDERR, "Échec de la commande : {$command}\n");
        exit(1);
    }
}

/**
 * Copie un dossier récursivement.
 */
function copyDirectory(string $source, string $destination): void
{
    if (! is_dir($destination)) {
        mkdir($destination, 0775, true);
    }

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST,
    );

    foreach ($items as $item) {
        $target = $destination.DIRECTORY_SEPARATOR.$items->getSubPathname();

        if ($item->isDir()) {
            is_dir($target) || mkdir($target, 0775, true);
        } else {
            copy($item->getPathname(), $target);
        }
    }
}

/**
 * Supprime un fichier ou un dossier récursivement.
 */
function removePath(string $path): void
{
    if (is_file($path) || is_link($path)) {
        unlink($path);

        return;
    }

    if (! is_dir($path)) {
        return;
    }

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );

    foreach ($items as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }

    rmdir($path);
}

$uncommitted = trim((string) shell_exec('git -C '.escapeshellarg($repoDir).' status --porcelain -- utapata'));

if ($uncommitted !== '') {
    echo "Attention : des modifications ne sont pas commitées, elles ne seront PAS dans l'archive.\n";
}

run('npm run build', $appDir);

echo "→ export des fichiers commités\n";
is_dir($stagingDir) || mkdir($stagingDir, 0775, true);
$exportZip = $stagingDir.'.export.zip';
run('git archive --format=zip -o '.escapeshellarg($exportZip).' HEAD:utapata', $repoDir);

$export = new ZipArchive;
$export->open($exportZip);
$export->extractTo($stagingDir);
$export->close();
unlink($exportZip);

foreach ($generatedPaths as $path) {
    $source = $appDir.DIRECTORY_SEPARATOR.$path;

    if (! is_dir($source)) {
        fwrite(STDERR, "Dossier manquant : {$path}\n");
        exit(1);
    }

    copyDirectory($source, $stagingDir.DIRECTORY_SEPARATOR.$path);
}

run('composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --no-progress', $stagingDir);

foreach ($removedPaths as $path) {
    removePath($stagingDir.DIRECTORY_SEPARATOR.$path);
}

copy(__DIR__.DIRECTORY_SEPARATOR.'root.htaccess', $stagingDir.DIRECTORY_SEPARATOR.'.htaccess');

if ($outputDir !== null) {
    echo "Version de production prête dans : {$outputDir}\n";
    exit(0);
}

echo "→ création de l'archive\n";
is_dir($releasesDir) || mkdir($releasesDir, 0775, true);

$archive = new ZipArchive;
$archive->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($stagingDir, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST,
);

foreach ($files as $file) {
    $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $files->getSubPathname());
    $file->isDir() ? $archive->addEmptyDir($relativePath) : $archive->addFile($file->getPathname(), $relativePath);
}

$archive->close();
removePath($stagingDir);

printf("Archive prête : %s (%.1f Mo)\n", $archivePath, filesize($archivePath) / 1048576);
