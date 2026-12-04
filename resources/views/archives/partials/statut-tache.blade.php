{{-- Badge de statut d'une tâche d'archivage ($task) --}}
@php
    $statutsTache = [
        'pending' => ['tone' => 'neutral', 'label' => 'En attente'],
        'running' => ['tone' => 'warning', 'label' => 'En cours'],
        'completed' => ['tone' => 'success', 'label' => 'Terminé'],
        'failed' => ['tone' => 'danger', 'label' => 'Échec'],
    ];
    $statutTache = $statutsTache[$task->status] ?? ['tone' => 'neutral', 'label' => ucfirst((string) $task->status)];
@endphp
<x-ui.badge :tone="$statutTache['tone']" dot>{{ $statutTache['label'] }}</x-ui.badge>
