<?php

if (PHP_VERSION_ID >= 80300) {
    return PHP_BINARY;
}

$override = getenv('ESURAT_PHP_BINARY');
$candidates = glob((getenv('SystemDrive') ?: 'C:').'/laragon/bin/php/php-8.*/php.exe') ?: [];
usort($candidates, 'strnatcasecmp');
$candidates = $override ? [$override] : array_reverse($candidates);

foreach ($candidates as $candidate) {
    $binary = realpath($candidate);
    if (! $binary || ! is_file($binary) || strcasecmp(basename($binary), 'php.exe') !== 0) {
        continue;
    }
    $probe = proc_open([$binary, '-n', '-r', 'exit(PHP_VERSION_ID >= 80300 && PHP_VERSION_ID < 90000 ? 0 : 1);'], [], $pipes);
    if (is_resource($probe) && proc_close($probe) === 0) {
        return $binary;
    }
}

fwrite(STDERR, "E-Surat memerlukan PHP 8.3 atau lebih baru. Atur ESURAT_PHP_BINARY ke lokasi php.exe yang kompatibel.\n");
exit(1);
