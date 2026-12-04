<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Afficher les notifications
     * Pour les boutiques/clients : uniquement leurs notifications personnelles
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        // Pour les boutiques/clients, afficher UNIQUEMENT leurs notifications personnelles
        // (pas les notifications globales du Super Admin)
        $query = Notification::where('user_id', $user->id);

        // Filtres
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }

        if ($request->filled('lue')) {
            $query->where('lue', $request->lue === 'true');
        }

        $notifications = $query->orderBy('priorite', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        // Statistiques
        $baseQuery = Notification::where('user_id', $user->id);
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'non_lues' => (clone $baseQuery)->where('lue', false)->count(),
            'par_type' => (clone $baseQuery)->selectRaw('type, COUNT(*) as count')
                ->groupBy('type')
                ->pluck('count', 'type')
                ->toArray(),
        ];

        return view('notifications.index', compact('notifications', 'stats'));
    }

    /**
     * Afficher une notification spécifique
     */
    public function show(Notification $notification)
    {
        // SÉCURITÉ : une notification n'est visible que par son destinataire
        // (les notifications globales user_id = null sont réservées au super admin)
        $this->autoriserNotification($notification);

        // Marquer comme lue si ce n'est pas déjà fait
        if (!$notification->lue) {
            $notification->marquerCommeLue();
        }

        // Si c'est une notification de support, rediriger directement vers le ticket
        if ($notification->module === 'support' && isset($notification->data['ticket_id'])) {
            $user = auth()->user();
            if ($user->isOwner()) {
                return redirect()->route('tickets.show', $notification->data['ticket_id']);
            }
        }

        return view('notifications.show', compact('notification'));
    }

    /**
     * Marquer une notification comme lue
     */
    public function marquerLue(Request $request, Notification $notification)
    {
        // Autoriser seulement le destinataire (notifications globales : super admin uniquement)
        $user = $request->user();
        $this->autoriserNotification($notification);

        $notification->marquerCommeLue();

        // Invalider le cache des notifications
        NotificationService::clearCache($user->id);

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Notification marquée comme lue.');
    }

    /**
     * Compter les notifications non lues (API)
     */
    public function count()
    {
        $user = auth()->user();
        $count = NotificationService::compterNonLues($user->id);

        return response()->json(['count' => $count]);
    }

    /**
     * Marquer toutes les notifications comme lues
     */
    public function marquerToutesLues()
    {
        $user = auth()->user();
        NotificationService::marquerToutesCommeLues($user->id);

        return back()->with('success', 'Toutes les notifications ont été marquées comme lues.');
    }

    /**
     * Supprimer une notification
     */
    public function destroy(Notification $notification)
    {
        return back()->with('warning', 'La suppression des notifications est désactivée.');
    }

    /**
     * API pour obtenir les notifications (AJAX)
     */
    public function api(Request $request)
    {
        $user = auth()->user();
        // Limiter la taille demandée (1 à 20, cohérent avec l'invalidation du cache)
        $limite = max(1, min(20, (int) $request->get('limite', 10)));

        $notifications = NotificationService::getNotifications($user->id, $limite);
        $nonLues = NotificationService::compterNonLues($user->id);

        return response()->json([
            'notifications' => $notifications,
            'non_lues' => $nonLues
        ]);
    }

    /**
     * Vérifier les alertes de stock
     */
    public function verifierStock()
    {
        NotificationService::verifierAlertesStock();

        return back()->with('success', 'Vérification des alertes de stock effectuée.');
    }

    /**
     * Vérifier que l'utilisateur connecté est le destinataire de la notification
     */
    protected function autoriserNotification(Notification $notification): void
    {
        $user = auth()->user();

        if (is_null($notification->user_id)) {
            // Notification globale de la plateforme : réservée au super admin
            if (!$user->isSuperAdmin()) {
                abort(403, 'Accès non autorisé à cette notification.');
            }
            return;
        }

        if ((int) $notification->user_id !== (int) $user->id) {
            abort(403, 'Accès non autorisé à cette notification.');
        }
    }
}
