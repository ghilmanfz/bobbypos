<?php

if (!function_exists('storage_url')) {
    /**
     * Generate URL for storage files with fallback for Windows
     */
    function storage_url($path)
    {
        if (!$path) {
            return null;
        }
        
        // Check if file exists in public/storage first
        $publicPath = public_path('storage/' . $path);
        if (file_exists($publicPath)) {
            return asset('storage/' . $path);
        }
        
        // If not, try to copy from storage/app/public
        $storagePath = storage_path('app/public/' . $path);
        if (file_exists($storagePath)) {
            // Ensure directory exists
            $publicDir = dirname($publicPath);
            if (!is_dir($publicDir)) {
                mkdir($publicDir, 0755, true);
            }
            
            // Copy file
            copy($storagePath, $publicPath);
            
            return asset('storage/' . $path);
        }
        
        // Fallback to asset URL
        return asset('storage/' . $path);
    }
}

if (!function_exists('sync_storage_file')) {
    /**
     * Manually sync a file from storage to public
     */
    function sync_storage_file($path)
    {
        $storagePath = storage_path('app/public/' . $path);
        $publicPath = public_path('storage/' . $path);
        
        if (file_exists($storagePath)) {
            $publicDir = dirname($publicPath);
            if (!is_dir($publicDir)) {
                mkdir($publicDir, 0755, true);
            }
            
            copy($storagePath, $publicPath);
            return true;
        }
        
        return false;
    }
}