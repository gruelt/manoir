<?php

namespace App\Game;

/**
 * Effets d'objets reconnus par le moteur (colonne cards.effect_code, decks search/discover).
 * Passifs : utiles tant qu'on les porte. Actifs : utilisés via survivor.use_item ou en défense.
 */
final class ItemEffect
{
    // Passifs
    public const LIGHT = 'light';                 // passages secrets
    public const TOOLKIT = 'toolkit';             // réparation +1
    public const SECRET_MAP = 'secret_map';       // fuite par la sortie cachée (va dans la réserve commune)
    public const KEY = 'key';                     // clé (va au porte-clés, hors inventaire)

    // Actifs (action « objet »)
    public const BANDAGE = 'bandage';             // soigne 1 PV d'un Survivant du lieu
    public const TRAP = 'trap';                   // piège dans le lieu : +bonus en défense, à usage unique
    public const FIRECRACKER = 'firecracker';     // bruit dans un lieu (0 ou 1 pas) ; couvre tout si c'est le lieu du Tueur
    public const CALM = 'calm';                   // retire toute la peur d'un Survivant du lieu

    // Défense (utilisé au lancer de dés)
    public const DEFENSE = 'defense';             // params.bonus ajouté au total

    public const ACTIVE = [self::BANDAGE, self::TRAP, self::FIRECRACKER, self::CALM];
}
