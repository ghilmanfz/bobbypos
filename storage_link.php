<?php

/**
 * Manual Storage Link for Windows
 * Run this script to copy storage files to public folder
 */

function copyDirectory($source, $destination) {
    if (!is_dir($destination)) {
        mkdir($destination, 0755, true);
    }
    
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    
    foreach ($files as $file) {
        $relativePath = substr($file->getPathname(), strlen($source) + 1);
        $targetPath = $destination . DIRECTORY_SEPARATOR . $relativePath;
        
        if ($file->isDir()) {
            if (!is_dir($targetPath)) {
                mkdir($targetPath, 0755, true);
            }
        } else {
            copy($file->getPathname(), $targetPath);
        }
    }
}

$storagePublicPath = __DIR__ . '/storage/app/public';
$publicStoragePath = __DIR__ . '/public/storage';

if (is_dir($storagePublicPath)) {
    copyDirectory($storagePublicPath, $publicStoragePath);
    echo "Storage files copied successfully!\n";
} else {
    echo "Storage public directory not found.\n";
}

// Also create products directory if not exists
$productsDir = $publicStoragePath . '/products';
if (!is_dir($productsDir)) {
    mkdir($productsDir, 0755, true);
    echo "Products directory created.\n";
}

echo "Done!\n";