{{-- Badges priorité + statut d'un ticket --}}
@php
    $tonPriorite = ['faible' => 'neutral', 'normale' => 'info', 'elevee' => 'warning', 'urgente' => 'danger'][$ticket->priorite] ?? 'neutral';
    $tonStatut = ['ouvert' => 'warning', 'en_cours' => 'info', 'resolu' => 'success'][$ticket->statut] ?? 'neutral';
@endphp
@if ($avecPriorite ?? true)
    <x-ui.badge :tone="$tonPriorite">{{ $ticket->priorite_label }}</x-ui.badge>
@endif
@if ($avecStatut ?? true)
    <x-ui.badge :tone="$tonStatut" dot>{{ $ticket->statut_label }}</x-ui.badge>
@endif
