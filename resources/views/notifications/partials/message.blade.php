{{-- Message d'une notification. Pour le module stock, 'sortie' / 'entree' sont mis en couleur.
     SÉCURITÉ : le message (noms de produits, motifs saisis) est échappé AVANT d'y ajouter le HTML de coloration. --}}
@if ($notification->module === 'stock')
    @php
        $messageHtml = e($notification->message);
        $messageHtml = str_replace('&#039;sortie&#039;', '<span class="font-semibold text-red-600">&#039;sortie&#039;</span>', $messageHtml);
        $messageHtml = str_replace('&#039;entree&#039;', '<span class="font-semibold text-emerald-700">&#039;entree&#039;</span>', $messageHtml);
    @endphp
    {!! $messageHtml !!}
@else
    {{ $notification->message }}
@endif
