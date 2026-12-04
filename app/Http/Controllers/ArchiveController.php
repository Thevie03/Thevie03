<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArchiveExportRequest;
use App\Http\Requests\ArchiveImportRequest;
use App\Models\Archive;
use App\Models\ArchiveTask;
use App\Services\ArchiveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ArchiveController extends Controller
{
    public function __construct(
        protected ArchiveService $archiveService
    ) {
        $this->middleware(['auth', 'verified', 'theme']);
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Archive::class);

        $user = $request->user();

        // Filtrer les archives selon le rôle
        $archivesQuery = Archive::with('user');

        if (!$user->isSuperAdmin()) {
            // Propriétaires voient uniquement leurs propres archives
            $archivesQuery->where('user_id', $user->id);
        }
        // Les admins voient toutes les archives

        $archives = $archivesQuery->latest()->paginate(10);

        // Filtrer les tâches également
        $tasksQuery = ArchiveTask::with('user');
        if (!$user->isSuperAdmin()) {
            $tasksQuery->where('user_id', $user->id);
        }
        $tasks = $tasksQuery->latest()->limit(10)->get();

        // Pour le super admin, récupérer la liste des boutiques pour l'interface (avec cache)
        $boutiques = null;
        if ($user->isSuperAdmin()) {
            $boutiques = \Illuminate\Support\Facades\Cache::remember(
                'boutiques_actives_list',
                600, // 10 minutes
                function () {
                    return \App\Models\Boutique::select('id', 'nom')
                        ->where('actif', true)
                        ->orderBy('nom')
                        ->get();
                }
            );
        }

        return view('archives.index', compact('archives', 'tasks', 'boutiques'));
    }

    public function store(ArchiveExportRequest $request): RedirectResponse|JsonResponse|Response|BinaryFileResponse
    {
        $user = $request->user();

        // Déterminer le type d'archivage
        $boutiqueId = null;
        $archiveAllBoutiques = false;
        $archiveSystemData = false; // Archivage des données système uniquement

        if (!$user->isSuperAdmin()) {
            // Propriétaire de boutique : archiver uniquement sa boutique
            // SÉCURITÉ : isAdmin() est vrai pour les propriétaires, d'où le test isSuperAdmin() ;
            // sans boutique, l'export ne serait pas filtré (toutes les boutiques) : refuser.
            if (!$user->boutique_id) {
                abort(Response::HTTP_FORBIDDEN);
            }
            $boutiqueId = (int) $user->boutique_id;
            $archiveSystemData = false;
            $archiveAllBoutiques = false;
        } elseif ($user->isSuperAdmin()) {
            // Super Admin : deux types d'archivage distincts
            $archiveType = $request->input('archive_type');

            if ($archiveType === 'system_data') {
                // Archivage des données système uniquement (contrats, paiements, abonnements, boutiques, etc.)
                $archiveSystemData = true;
                $boutiqueId = null;
                $archiveAllBoutiques = false;
            } elseif ($archiveType === 'all_boutiques') {
                // Archivage de toutes les boutiques
                $archiveSystemData = false;
                $boutiqueId = null;
                $archiveAllBoutiques = true;
            } elseif ($archiveType === 'boutique_specific') {
                // Archivage d'une boutique spécifique
                $archiveSystemData = false;
                $boutiqueId = $request->filled('boutique_id') ? (int) $request->input('boutique_id') : null;
                $archiveAllBoutiques = false;
            } else {
                // Par défaut, archiver toutes les boutiques si aucun type n'est spécifié
                $archiveSystemData = false;
                $boutiqueId = null;
                $archiveAllBoutiques = true;
            }
        }

        // Créer une tâche pour suivre la progression
        $task = ArchiveTask::create([
            'type' => ArchiveTask::TYPE_EXPORT,
            'status' => ArchiveTask::STATUS_PENDING,
            'user_id' => $user->id,
            'context' => [
                'options' => [
                    'encrypt' => $request->encrypt(),
                    'boutique_id' => $boutiqueId,
                    'archive_all_boutiques' => $archiveAllBoutiques,
                    'archive_system_data' => $archiveSystemData, // Nouveau : type d'archivage système
                ],
            ],
        ]);

        try {
            // Effectuer l'export de manière synchrone pour télécharger immédiatement
            $archive = $this->archiveService->performExport($task);

            // Récupérer le chemin absolu du fichier
            $disk = $this->archiveService->disk();

            // Obtenir le chemin absolu selon le type de disque
            // Le disque "archives" a root = storage_path('app/archives')
            // Le disk_path stocké est juste le nom du fichier
            if (method_exists($disk, 'path')) {
                $absolutePath = $disk->path($archive->disk_path);
            } else {
                // Pour le disque local "archives", utiliser storage_path
                $absolutePath = storage_path('app/archives/' . $archive->disk_path);
            }

            // Vérifier que le fichier existe et est dans le répertoire autorisé (sécurité)
            $realPath = realpath($absolutePath);
            $allowedPath = realpath(storage_path('app/archives'));

            if (!$realPath || !$allowedPath || !str_starts_with($realPath, $allowedPath) || !file_exists($realPath)) {
                // Essayer aussi avec le chemin complet (avec validation)
                $alternativePath = storage_path('app/archives/' . basename($archive->disk_path));
                $realAlternativePath = realpath($alternativePath);

                if ($realAlternativePath && $allowedPath && str_starts_with($realAlternativePath, $allowedPath) && file_exists($realAlternativePath)) {
                    $absolutePath = $realAlternativePath;
                } else {
                    \Illuminate\Support\Facades\Log::error('Tentative d\'accès à un fichier non autorisé', [
                        'user_id' => $user->id,
                        'archive_id' => $archive->id,
                        'requested_path' => $absolutePath
                    ]);
                    throw new \Exception('Le fichier d\'archive n\'a pas pu être trouvé.');
                }
            } else {
                $absolutePath = $realPath;
            }

            // Retourner le fichier en téléchargement direct
            return response()->download($absolutePath, $archive->filename, [
                'Content-Type' => 'application/zip',
            ])->deleteFileAfterSend(false); // Ne pas supprimer le fichier après envoi pour permettre de le télécharger à nouveau

        } catch (\Throwable $exception) {
            // Le message de la tâche est affiché dans l'interface : pas de détail technique hors debug
            $task->markFailed(config('app.debug') ? $exception->getMessage() : 'Échec de l\'archivage.');

            // Log de l'erreur pour la sécurité
            \Illuminate\Support\Facades\Log::error('Erreur lors de l\'archivage', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString()
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => config('app.debug')
                        ? 'Une erreur est survenue pendant l\'archivage: ' . $exception->getMessage()
                        : 'Une erreur est survenue pendant l\'archivage. Veuillez réessayer.',
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            return Redirect::route('archives.index')
                ->with('error', config('app.debug')
                    ? 'Erreur lors de l\'archivage: ' . $exception->getMessage()
                    : 'Une erreur est survenue lors de l\'archivage. Veuillez réessayer.');
        }
    }

    public function download(Archive $archive)
    {
        $this->authorize('download', $archive);

        $disk = $this->archiveService->disk();

        if (! method_exists($disk, 'path') || ! $disk->exists($archive->disk_path)) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $absolutePath = $disk->path($archive->disk_path);

        return response()->download($absolutePath, $archive->filename);
    }

    public function downloadLegacy(string $filename)
    {
        $sanitized = basename($filename);

        if ($sanitized !== $filename) {
            abort(Response::HTTP_NOT_FOUND);
        }

        // SÉCURITÉ : hors super admin, ne chercher que parmi les archives de l'utilisateur
        // (évite qu'un homonyme d'une autre boutique soit sélectionné)
        $archive = Archive::where('filename', $sanitized)
            ->when(!auth()->user()->isSuperAdmin(), function ($query) {
                $query->where('user_id', auth()->id());
            })
            ->latest()
            ->first();

        if (! $archive) {
            abort(Response::HTTP_NOT_FOUND);
        }

        return $this->download($archive);
    }

    public function destroy(Archive $archive): RedirectResponse
    {
        $this->authorize('delete', $archive);

        $disk = $this->archiveService->disk();
        if ($disk->exists($archive->disk_path)) {
            $disk->delete($archive->disk_path);
        }

        $archive->delete();

        return Redirect::route('archives.index')->with('success', 'Archive supprimée.');
    }

    public function createImport(): View
    {
        $this->authorize('import', Archive::class);

        $tasks = ArchiveTask::with('user')
            ->where('type', ArchiveTask::TYPE_IMPORT)
            ->latest()
            ->limit(5)
            ->get();

        return view('archives.import', compact('tasks'));
    }

    public function storeImport(ArchiveImportRequest $request): RedirectResponse
    {
        $this->authorize('import', Archive::class);

        $filename = sprintf(
            'import_%s_%s.zip',
            now()->format('YmdHis'),
            Str::random(8)
        );

        $relativePath = $request->file('archive')->storeAs(
            'imports',
            $filename,
            $this->archiveService->diskName()
        );

        $this->archiveService->dispatchImport(
            $request->user(),
            $relativePath,
            [
                'password' => $request->input('password'),
            ]
        );

        return Redirect::route('archives.index')
            ->with('success', 'Import lancé. Veuillez patienter pendant la restauration.');
    }
}
