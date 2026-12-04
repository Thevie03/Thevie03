<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Caisse extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected bool $autoAssignBoutique = true;

    protected $fillable = [
        'boutique_id',
        'solde_ouverture',
        'solde_fermeture',
        'date',
        'user_id',
        'statut',
        'notes',
    ];

    protected $casts = [
        'solde_ouverture' => 'decimal:2',
        'solde_fermeture' => 'decimal:2',
        'date' => 'date',
    ];

    /**
     * Relations
     */
    public function boutique()
    {
        return $this->belongsTo(Boutique::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Vérifier si la caisse est ouverte
     */
    public function isOuverte()
    {
        return $this->statut === 'ouverte' && is_null($this->solde_fermeture);
    }

    /**
     * Vérifier si la caisse est fermée
     */
    public function isFermee()
    {
        return $this->statut === 'fermee' && !is_null($this->solde_fermeture);
    }

    /**
     * Vérifier si la caisse peut être rouverte
     */
    public function canBeReopened()
    {
        return $this->isFermee() && $this->date == date('Y-m-d');
    }
}
