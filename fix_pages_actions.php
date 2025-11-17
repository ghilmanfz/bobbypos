<?php

/**
 * Script untuk fix Pages actions yang salah
 * Run: php fix_pages_actions.php
 */

$pagesDir = __DIR__ . '/app/Filament/Resources';
$files = glob($pagesDir . '/*/Pages/*.php');

foreach ($files as $file) {
    $content = file_get_contents($file);
    
    // Fix wrong regex result
    $content = preg_replace(
        '/Actions\$1Action::make\(\)/',
        'Actions\DeleteAction::make()',
        $content
    );
    
    $content = preg_replace(
        '/Actions\$2Action::make\(\)/',
        'Actions\CreateAction::make()',
        $content
    );
    
    file_put_contents($file, $content);
}

echo "✅ Fixed all page actions!\n";
