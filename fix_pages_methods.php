<?php

/**
 * Script untuk fix method visibility di Pages
 * Run: php fix_pages_methods.php
 */

$pagesDir = __DIR__ . '/app/Filament/Resources';
$files = glob($pagesDir . '/*/Pages/*.php');

foreach ($files as $file) {
    $content = file_get_contents($file);
    
    // Change protected to public for getTitle, getHeading
    $content = preg_replace(
        '/protected function getTitle\(\)/',
        'public function getHeading()',
        $content
    );
    
    $content = preg_replace(
        '/protected function getHeading\(\)/',
        'public function getHeading()',
        $content
    );
    
    // Fix getActions to getHeaderActions
    $content = preg_replace(
        '/protected function getActions\(\)/',
        'protected function getHeaderActions()',
        $content
    );
    
    file_put_contents($file, $content);
}

echo "✅ Fixed all page methods!\n";
