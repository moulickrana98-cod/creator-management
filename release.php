<?php

// Builds release/content-timeline.zip for upload. See DEPLOY.md.
// Only the paths listed here are copied, so secrets and personal data stay out.

$paths = [
    'app', 'bootstrap/app.php', 'bootstrap/providers.php', 'bootstrap/cache/.gitignore', 'config',
    'database/factories', 'database/migrations', 'database/seeders', 'database/.gitignore',
    'public', 'resources', 'routes', 'artisan', 'composer.json', 'composer.lock',
    '.env.production.example', 'DEPLOY.md', 'README.md',
];
$folders = [
    'storage/app/private', 'storage/app/public', 'storage/logs',
    'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views',
];

$stage = sys_get_temp_dir().DIRECTORY_SEPARATOR.'content-release-'.bin2hex(random_bytes(4));
$files = fn (string $dir) => new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST,
);
$copy = function (string $from, string $to) {
    is_dir(dirname($to)) || mkdir(dirname($to), 0755, true);
    copy($from, $to) || exit("Could not copy {$from}\n");
};

mkdir($stage);
register_shutdown_function(function () use ($stage, $files) {
    foreach ($files($stage) as $file) {
        $file->isDir() ? rmdir($file) : unlink($file);
    }
    rmdir($stage);
});

foreach ($paths as $path) {
    $source = __DIR__.'/'.$path;
    if (is_file($source)) {
        $copy($source, "{$stage}/{$path}");

        continue;
    }
    foreach ($files($source) as $file) {
        $file->isFile() && $copy($file, "{$stage}/{$path}/".substr($file, strlen($source) + 1));
    }
}
foreach ($folders as $folder) {
    mkdir("{$stage}/{$folder}", 0755, true);
    // Zip tools often skip empty folders.
    file_put_contents("{$stage}/{$folder}/.gitignore", "*\n!.gitignore\n");
}

passthru('composer install --no-dev --optimize-autoloader --no-interaction --quiet --working-dir='.escapeshellarg($stage), $code);
$code === 0 || exit("Composer failed.\n");
// Rebuilt on the server.
array_map(unlink(...), glob("{$stage}/bootstrap/cache/*.php"));

is_dir(__DIR__.'/release') || mkdir(__DIR__.'/release');
$target = __DIR__.'/release/content-timeline.zip';
$zip = new ZipArchive;
$zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true || exit("Could not create {$target}\n");
foreach ($files($stage) as $file) {
    $file->isFile() && $zip->addFile($file, str_replace('\\', '/', substr($file, strlen($stage) + 1)));
}
$count = $zip->numFiles;
$zip->close() || exit("Could not write {$target}\n");
printf("Built release/content-timeline.zip: %d files, %.1f MB\n", $count, filesize($target) / 1e6);
