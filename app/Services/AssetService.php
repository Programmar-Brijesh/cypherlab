<?php

namespace App\Services;

class AssetService
{
    /**
     * Generate a versioned asset URL using the file's last-modified timestamp
     * for safe, deterministic cache busting across deployments.
     */
    public static function url(string $path): string
    {
        $normalized = ltrim($path, '/');
        $fullPath = public_path($normalized);
        $baseUrl = asset($normalized);

        if (is_file($fullPath)) {
            $mtime = filemtime($fullPath);
            if ($mtime !== false) {
                return $baseUrl . '?v=' . $mtime;
            }
        }

        return $baseUrl;
    }
}
