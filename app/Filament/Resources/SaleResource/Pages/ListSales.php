<?php

namespace App\Filament\Resources\SaleResource\Pages;

use App\Filament\Resources\SaleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Forms;
use App\Exports\SalesExport;

class ListSales extends ListRecords
{
    protected static string $resource = SaleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            
            Actions\Action::make('export_excel')
                ->label('📊 Export Excel (30 Hari Terakhir)')
                ->color('success')
                ->url(fn (): string => route('sales.export.filtered', ['format' => 'xlsx']))
                ->openUrlInNewTab(),
                
            Actions\Action::make('export_csv')
                ->label('📄 Export CSV (30 Hari Terakhir)')
                ->color('info')
                ->url(fn (): string => route('sales.export.filtered', ['format' => 'csv']))
                ->openUrlInNewTab(),
                
            Actions\Action::make('export_with_filter')
                ->label('🎯 Export Dengan Filter Custom')
                ->color('warning')
                ->form([
                    Forms\Components\Select::make('outlet_id')
                        ->label('Outlet')
                        ->placeholder('Semua Outlet')
                        ->options(fn (): array => \App\Models\Outlet::all()->pluck('name', 'id')->toArray()),
                    Forms\Components\Select::make('user_id')
                        ->label('Kasir')
                        ->placeholder('Semua Kasir')
                        ->options(fn (): array => \App\Models\User::whereHas('roles', function($q) {
                            $q->whereIn('name', ['kasir', 'admin']);
                        })->pluck('name', 'id')->toArray()),
                    Forms\Components\Select::make('settlement_status')
                        ->label('Status Settlement')
                        ->placeholder('Semua Status')
                        ->options([
                            'settled' => 'Settled',
                            'pending' => 'Pending',
                            'unsettled' => 'Unsettled',
                        ]),
                    Forms\Components\DatePicker::make('start_date')
                        ->label('Tanggal Mulai')
                        ->default(now()->subDays(30)),
                    Forms\Components\DatePicker::make('end_date')
                        ->label('Tanggal Akhir')
                        ->default(now()),
                    Forms\Components\Select::make('format')
                        ->label('Format File')
                        ->options([
                            'csv' => 'CSV (.csv)',
                            'xlsx' => 'Excel (.xlsx)',
                        ])
                        ->default('xlsx')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $params = array_filter($data); // Remove empty values
                    $url = route('sales.export.filtered', $params);
                    
                    // Redirect to download
                    redirect($url);
                }),
        ];
    }
}
