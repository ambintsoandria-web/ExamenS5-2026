<?php
declare(strict_types=1);
namespace Bungalows;

class Validation
{
    public static function validerDate($arrivee, $depart, $jour): array
    {
        $erreurs = [];
        if (!Dates::lire($arrivee)) {
            $erreurs[] = "La date d'arrivée n'est pas valide.";
            return $erreurs;
        }
        if (!Dates::lire($depart)) {
            $erreurs[] = "La date de départ n'est pas valide.";
            return $erreurs;
        }
        if (Dates::lire($arrivee) && Dates::lire($depart) && Dates::ecartJours($arrivee, $depart) <= 0) {
            $erreurs[] = "La date d'arrivée ne peut pas être après la date de départ.";
            return $erreurs;
        }
        if (Dates::lire($arrivee) && Dates::lire($jour) && Dates::ecartJours($jour, $arrivee) > 0) {
            $erreurs[] = "La date d'arrivée ne peut pas être avant la date du jour.";
            return $erreurs;
        }
        return $erreurs;
    }
}
?>