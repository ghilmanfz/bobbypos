<?php

namespace App\Listeners;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class SyncStorageFiles
{
    /**
     * Handle the event.
     */
    public function handle($event): void
    {
        $this->syncStorageToPublic();
    }
    
    private function syncStorageToPublic()
    {
        $storagePublicPath = storage_path('app/public');
        $publicStoragePath = public_path('storage');
        
        if (!File::exists($publicStoragePath)) {
            File::makeDirectory($publicStoragePath, 0755, true);
        }
        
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
