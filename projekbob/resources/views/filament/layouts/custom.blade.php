@extends('filament::layouts.app')

@section('content')
    <div class="filament-main-content">
        @livewire('filament.core.global-search')
        
        <div class="space-y-6">
            <div class="px-4 sm:px-6 lg:px-8">
                {{ $slot }}
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    /* Hide Filament branding */
    .filament-main-brand {
        display: none !important;
    }
    
    .filament-sidebar-header {
        display: none !important;
    }
    
    /* Hide any banner or promotional content */
    .filament-banner,
    .filament-promotion,
    .filament-documentation-link {
        display: none !important;
    }
    
    /* Adjust layout spacing */
    .filament-main-content {
        padding-top: 0 !important;
    }
</style>
@endpush