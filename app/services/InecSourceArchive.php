<?php

declare(strict_types=1);

namespace Vts\Services;

/**
 * Immutable archive for original INEC source files.
 *
 * Files are stored under storage/inec-archive (outside the public document
 * root) and named by their SHA-256 checksum. An existing file is never
 * overwritten: a repeated upload is verified against the stored checksum.
 * A sidecar JSON keeps the first-seen provenance for each checksum.
 */
final class InecSourceArchive
{
    public static function root(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'inec-archive';
    }

    /**
     * @return array{sha256:string,original_filename:string,stored_path:string,size:int,archived_at:string,new_file:bool}
     */
    public static function store(string $content, string $originalName, array $metadata = []): array
    {
        if ($content === '') {
            throw new \RuntimeException('Cannot archive an empty INEC source file.');
        }
        $hash = hash('sha256', $content);
        $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
        $extension = (string) preg_replace('/[^a-z0-9]/', '', $extension);
        $dir = self::root();
        if (!is_dir($dir) && !mkdir($dir, 0770, true) && !is_dir($dir)) {
            throw new \RuntimeException('Could not create the INEC source archive directory.');
        }

        $path = $dir . DIRECTORY_SEPARATOR . $hash . ($extension !== '' ? '.' . $extension : '');
        $created = false;
        if (!is_file($path)) {
            $tmp = $path . '.tmp-' . bin2hex(random_bytes(4));
            if (file_put_contents($tmp, $content, LOCK_EX) === false) {
                @unlink($tmp);
                throw new \RuntimeException('Could not write the INEC source archive file.');
            }
            if (!rename($tmp, $path)) {
                @unlink($tmp);
                throw new \RuntimeException('Could not finalize the INEC source archive file.');
            }
            $created = true;
        } elseif (hash_file('sha256', $path) !== $hash) {
            throw new \RuntimeException('Archived INEC file checksum mismatch; refusing to overwrite it.');
        }

        $record = array_merge($metadata, [
            'sha256' => $hash,
            'original_filename' => $originalName,
            'stored_path' => $path,
            'size' => strlen($content),
            'archived_at' => date('c'),
            'new_file' => $created,
        ]);

        // The sidecar records first-seen provenance and is never rewritten.
        $sidecar = $dir . DIRECTORY_SEPARATOR . $hash . '.meta.json';
        if (!is_file($sidecar)) {
            file_put_contents(
                $sidecar,
                json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL,
                LOCK_EX
            );
        }
        $record['sidecar_path'] = $sidecar;
        return $record;
    }

    public static function find(string $sha256): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $sha256)) {
            return null;
        }
        $sidecar = self::root() . DIRECTORY_SEPARATOR . $sha256 . '.meta.json';
        if (!is_file($sidecar)) {
            return null;
        }
        $decoded = json_decode((string) file_get_contents($sidecar), true);
        return is_array($decoded) ? $decoded : null;
    }
}
