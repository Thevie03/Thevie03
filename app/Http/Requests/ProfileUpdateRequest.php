<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules(): array
    {
        $emailRules = ['email', 'max:255', Rule::unique(User::class)->ignore($this->user()->id)];

        // SÉCURITÉ : le statut de super admin dépend de l'email.
        // - le super admin ne peut pas changer son email (il perdrait son statut et l'email deviendrait libre) ;
        // - personne d'autre ne peut prendre l'email du super admin (élévation de privilèges).
        if ($this->user()->isSuperAdmin()) {
            $emailRules[] = Rule::in([$this->user()->email]);
        } else {
            $emailRules[] = function ($attribute, $value, $fail) {
                if (strcasecmp(trim((string) $value), User::SUPER_ADMIN_EMAIL) === 0) {
                    $fail('Cette adresse email n\'est pas disponible.');
                }
            };
        }

        return [
            'name' => ['string', 'max:255'],
            'email' => $emailRules,
        ];
    }
}
