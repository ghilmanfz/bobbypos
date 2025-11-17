<?php

/**
 * Script untuk convert Filament v2 Widgets ke v3
 * Run: php update_widgets_to_v3.php
 */

$widgetsDir = __DIR__ . '/app/Filament/Widgets';
$files = glob($widgetsDir . '/*.php');

foreach ($files as $file) {
    echo "Processing: " . basename($file) . "\n";
    
    $content = file_get_contents($file);
    
    // Replace extends class for StatsOverviewWidget
    $content = str_replace(
        "extends BaseWidget",
        "extends Widget",
        $content
    );
    
    // Update card() method to stats()
    $content = preg_replace(
        '/protected function getCards\(\): array/',
        'protected function getStats(): array',
        $content
    );
    
    // Replace Stat::make with proper v3 syntax
    $content = preg_replace(
        '/Card::make\(/',
        'Stat::make(',
        $content
    );
    
    file_put_contents($file, $content);
    echo "✓ Updated: " . basename($file) . "\n";
}

echo "\n✅ All widgets updated successfully!\n";
