<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use ZipArchive;

final class LynceusGatePackage
{
    public const MAX_KILOBYTES = 8192;

    public static function deploy(string $slug, UploadedFile $archive): void
    {
        if (! LynceusGate::isSafeSlug($slug)) {
            throw ValidationException::withMessages([
                'gate_zip' => 'Article slug is not safe for a gate folder.',
            ]);
        }

        if (! class_exists(ZipArchive::class)) {
            throw ValidationException::withMessages([
                'gate_zip' => 'PHP zip extension is required to unpack the campaign archive.',
            ]);
        }

        $zip_path = $archive->getRealPath();
        if (! is_string($zip_path) || $zip_path === '') {
            throw ValidationException::withMessages([
                'gate_zip' => 'Could not read the uploaded archive.',
            ]);
        }

        $zip = new ZipArchive();
        if ($zip->open($zip_path) !== true) {
            throw ValidationException::withMessages([
                'gate_zip' => 'The uploaded file is not a readable zip archive.',
            ]);
        }

        $zip_open = true;
        $temp_root = rtrim(sys_get_temp_dir(), '/').'/lynceus-unpack-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($temp_root);

        try {
            self::extractSafe($zip, $temp_root);
            $zip->close();
            $zip_open = false;

            $source = self::packageRoot($temp_root);
            if (! is_file($source.'/index.php')) {
                throw ValidationException::withMessages([
                    'gate_zip' => 'The zip must contain the campaign index.php.',
                ]);
            }

            self::replaceCampaign($slug, $source);
            self::publishAssets($slug);
        } finally {
            if ($zip_open) {
                $zip->close();
            }
            File::deleteDirectory($temp_root);
        }
    }

    public static function isDeployed(string $slug): bool
    {
        return LynceusGate::isSafeSlug($slug) && LynceusGate::isDeployed($slug);
    }

    private static function extractSafe(ZipArchive $zip, string $temp_root): void
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (! is_string($name) || $name === '') {
                throw ValidationException::withMessages([
                    'gate_zip' => 'The zip contains an invalid entry.',
                ]);
            }

            if (self::isSymlink($zip, $i)) {
                throw ValidationException::withMessages([
                    'gate_zip' => 'The zip must not contain symlinks.',
                ]);
            }

            $relative = self::safeRelativePath($name);
            if ($relative === null) {
                throw ValidationException::withMessages([
                    'gate_zip' => 'The zip contains an unsafe path.',
                ]);
            }

            $target = $temp_root.'/'.$relative;
            if (str_ends_with($name, '/')) {
                File::ensureDirectoryExists($target);
                continue;
            }

            File::ensureDirectoryExists(dirname($target));
            $stream = $zip->getStream($name);
            if ($stream === false) {
                throw ValidationException::withMessages([
                    'gate_zip' => 'Could not extract a file from the zip.',
                ]);
            }

            $out = fopen($target, 'wb');
            if ($out === false) {
                fclose($stream);
                throw ValidationException::withMessages([
                    'gate_zip' => 'Could not write an extracted file.',
                ]);
            }

            stream_copy_to_stream($stream, $out);
            fclose($stream);
            fclose($out);
        }
    }

    private static function safeRelativePath(string $name): ?string
    {
        $normalized = str_replace('\\', '/', $name);
        $normalized = ltrim($normalized, '/');
        if ($normalized === '' || str_contains($normalized, "\0")) {
            return null;
        }

        $parts = [];
        foreach (explode('/', $normalized) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                return null;
            }
            $parts[] = $part;
        }

        return $parts === [] ? null : implode('/', $parts);
    }

    private static function isSymlink(ZipArchive $zip, int $index): bool
    {
        $opsys = 0;
        $attr = 0;
        if (! $zip->getExternalAttributesIndex($index, $opsys, $attr)) {
            return false;
        }

        return (($attr >> 16) & 0xF000) === 0xA000;
    }

    private static function packageRoot(string $temp_root): string
    {
        if (is_file($temp_root.'/index.php')) {
            return $temp_root;
        }

        $entries = array_values(array_filter(
            scandir($temp_root) ?: [],
            fn (string $entry) => $entry !== '.' && $entry !== '..',
        ));

        if (count($entries) === 1) {
            $nested = $temp_root.'/'.$entries[0];
            if (is_dir($nested) && is_file($nested.'/index.php')) {
                return $nested;
            }
        }

        return $temp_root;
    }

    private static function replaceCampaign(string $slug, string $source): void
    {
        File::ensureDirectoryExists(LynceusGate::rootPath());

        $target = LynceusGate::campaignPath($slug);
        $verdicts = $target.'/storage/verdicts';
        $verdicts_backup = null;

        if (is_dir($verdicts)) {
            $verdicts_backup = rtrim(sys_get_temp_dir(), '/').'/lynceus-verdicts-'.bin2hex(random_bytes(8));
            File::copyDirectory($verdicts, $verdicts_backup);
        }

        if (is_dir($target)) {
            File::deleteDirectory($target);
        }

        File::copyDirectory($source, $target);

        if (is_string($verdicts_backup) && is_dir($verdicts_backup)) {
            File::ensureDirectoryExists($target.'/storage/verdicts');
            File::copyDirectory($verdicts_backup, $target.'/storage/verdicts');
            File::deleteDirectory($verdicts_backup);
        }
    }

    private static function publishAssets(string $slug): void
    {
        $source = LynceusGate::campaignPath($slug).'/assets/js';
        if (! is_dir($source)) {
            return;
        }

        $target = public_path('assets/js');
        File::ensureDirectoryExists($target);
        File::copyDirectory($source, $target);
    }
}
