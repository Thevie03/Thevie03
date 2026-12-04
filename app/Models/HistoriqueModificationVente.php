<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoriqueModificationVente extends Model
{
    use HasFactory;

    protected $table = 'historique_modifications_ventes';

    protected $fillable = [
        'type_action',
        'vente_id',
        'numero_vente',
        'user_id',
        'boutique_id',
        'donnees_avant',
        'donnees_apres',
        'changements',
        'produits_modifies',
        'motif',
    ];

    protected $casts = [
        'donnees_avant' => 'array',
        'donnees_apres' => 'array',
        'produits_modifies' => 'array',
    ];

    /**
     * Relations
     */
    public function vente()
    {
        return $this->belongsTo(Vente::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function boutique()
    {
        return $this->belongsTo(Boutique::class);
    }

    /**
     * Scope pour filtrer par type d'action
     */
    public function scopeTypeAction($query, $type)
    {
        return $query->where('type_action', $type);
    }

    /**
     * Scope pour les modifications
     */
    public function scopeModifications($query)
    {
        return $query->where('type_action', 'modification');
    }

    /**
     * Scope pour les suppressions
     */
    public function scopeSuppressions($query)
    {
        return $query->where('type_action', 'suppression');
    }
}
