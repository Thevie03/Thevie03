<?php

namespace App\Support;

class Contact
{
    /**
     * Lien WhatsApp vers le numéro commercial, avec un message prérempli facultatif.
     */
    public static function whatsappUrl(?string $message = null): string
    {
        $url = 'https://wa.me/' . config('thevie.contact.whatsapp');

        return $message ? $url . '?text=' . rawurlencode($message) : $url;
    }
}
