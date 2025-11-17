<?php

/**
 * Script untuk convert Filament v2 Resources ke v3
 * Run: php update_resources_to_v3.php
 */

$resourcesDir = __DIR__ . '/app/Filament/Resources';
$files = glob($resourcesDir . '/*Resource.php');

foreach ($files as $file) {
    echo "Processing: " . basename($file) . "\n";
    
    $content = file_get_contents($file);
    
    // Replace imports
    $content = str_replace(
        "use Filament\Resources\Form;",
        "use Filament\Forms\Form;",
        $content
    );
    
    $content = str_replace(
        "use Filament\Resources\Table;",
        "use Filament\Tables\Table;",
        $content
    );
    
    // Replace icon names (Heroicons v1 to v2)
    $iconReplacements = [
        'heroicon-o-collection' => 'heroicon-o-rectangle-stack',
        'heroicon-o-users' => 'heroicon-o-users',
        'heroicon-o-cube' => 'heroicon-o-cube',
        'heroicon-o-currency-dollar' => 'heroicon-o-currency-dollar',
        'heroicon-o-user-group' => 'heroicon-o-user-group',
        'heroicon-o-home' => 'heroicon-o-home',
        'heroicon-o-arrow-right' => 'heroicon-o-arrow-right',
        'heroicon-o-shield-check' => 'heroicon-o-shield-check',
    ];
    
    foreach ($iconReplacements as $old => $new) {
        $content = str_replace($old, $new, $content);
    }
    
    // Replace BooleanColumn with IconColumn
    $content = str_replace(
        'Tables\Columns\BooleanColumn::make',
        'Tables\Columns\IconColumn::make',
        $content
    );
    
    // Add boolean() method after IconColumn declarations
    $content = preg_replace(
        '/(Tables\\\\Columns\\\\IconColumn::make\([\'"]is_active[\'"]\))/',
        '$1->boolean()',
        $content
    );
    
    // Replace BadgeColumn with TextColumn for status badges
    $content = str_replace(
        'Tables\Columns\BadgeColumn::make',
        'Tables\Columns\TextColumn::make',
        $content
    );
    
    // Add badge() method after status columns
    $content = preg_replace(
        '/(Tables\\\\Columns\\\\TextColumn::make\([\'"]status[\'"]\))/',
        '$1->badge()',
        $content
    );
    
    // Wrap bulk actions in BulkActionGroup
    $content = preg_replace(
        '/->bulkActions\(\[\s*Tables\\\\Actions\\\\DeleteBulkAction::make\(\),?\s*\]\)/s',
        "->bulkActions([\n                Tables\\Actions\\BulkActionGroup::make([\n                    Tables\\Actions\\DeleteBulkAction::make(),\n                ]),\n            ])",
        $content
    );
    
    // Add columnSpanFull to Textarea components
    $content = preg_replace(
        '/(Forms\\\\Components\\\\Textarea::make\([^\)]+\))/',
        '$1->columnSpanFull()',
        $content
    );
    
    // Add toggleable(isToggledHiddenByDefault: true) to created_at columns
    $content = preg_replace(
        '/(Tables\\\\Columns\\\\TextColumn::make\([\'"]created_at[\'"]\).*?->sortable\(\))/',
        '$1->toggleable(isToggledHiddenByDefault: true)',
        $content
    );
    
    file_put_contents($file, $content);
    echo "✓ Updated: " . basename($file) . "\n";
}

echo "\n✅ All resources updated successfully!\n";
