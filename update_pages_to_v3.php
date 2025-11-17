<?php

/**
 * Script untuk convert Filament v2 Resource Pages ke v3
 * Run: php update_pages_to_v3.php
 */

$pagesDir = __DIR__ . '/app/Filament/Resources';
$files = glob($pagesDir . '/*/Pages/*.php');

foreach ($files as $file) {
    echo "Processing: " . basename(dirname($file)) . '/' . basename($file) . "\n";
    
    $content = file_get_contents($file);
    
    // Replace imports for List pages
    $content = str_replace(
        "use Filament\Pages\Actions;",
        "use Filament\Actions;",
        $content
    );
    
    // Replace imports for Edit/Create/View pages  
    $content = str_replace(
        "use Filament\Resources\Pages\ListRecords;",
        "use Filament\Resources\Pages\ListRecords;",
        $content
    );
    
    // Update method names for actions
    $content = str_replace(
        "protected function getActions(): array",
        "protected function getHeaderActions(): array",
        $content
    );
    
    // Update Actions namespace in action calls
    $content = preg_replace(
        '/Actions\\\\([A-Z][a-zA-Z]+)Action::make/',
        'Actions\$1Action::make',
        $content
    );
    
    file_put_contents($file, $content);
    echo "✓ Updated: " . basename(dirname($file)) . '/' . basename($file) . "\n";
}

echo "\n✅ All pages updated successfully!\n";
