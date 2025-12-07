<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

class EnsureStorageLink
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Ensure storage link exists for uploaded files
        $this->ensureStorageLink();
        
        return $next($request);
    }
    
    private function ensureStorageLink()
    {
        $storagePublicPath = storage_path('app/public');
        $publicStoragePath = public_path('storage');
        
        // Create public/storage directory if it doesn't exist
        if (!File::exists($publicStoragePath)) {
            File::makeDirectory($publicStoragePath, 0755, true);
        }
        
        // Copy files from storage/app/public to public/storage
        if (File::exists($storagePublicPath)) {
            $this->copyDirectory($storagePublicPath, $publicStoragePath);
        }
    }
    
    private function copyDirectory($source, $destination)
    {
        if (!File::exists($destination)) {
            File::makeDirectory($destination, 0755, true);
        }
        
        $files = File::allFiles($source);
        
        foreach ($files as $file) {
            $relativePath = $file->getRelativePathname();
            $targetPath = $destination . DIRECTORY_SEPARATOR . $relativePath;
            $targetDir = dirname($targetPath);
            
            if (!File::exists($targetDir)) {
                File::makeDirectory($targetDir, 0755, true);
            }
            
            if (!File::exists($targetPath) || $file->getMTime() > filemtime($targetPath)) {
                File::copy($file->getPathname(), $targetPath);
            }
        }
    }
}
