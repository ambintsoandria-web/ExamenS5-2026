<?php
declare(strict_types=1);
namespace Bungalows;

class Validation
{
    public static function validerCapacite($adultes, $enfants, $capacite): array
    {
        $erreurs = [];
        if ($adultes <= 0) {
            $erreurs[] = "Il faut au moin un adulte.";
            return $erreurs;
        }
        if (!is_numeric($adultes) || !is_numeric($enfants)) {
            $erreurs[] = "Le nombre d'adultes et d'enfants doit être un nombre.";
            return $erreurs;
        }
        if ($adultes < 0 || $enfants < 0) {
            $erreurs[] = "Le nombre d'adultes et d'enfants ne peut pas être négatif.";
            return $erreurs;
        }
        $count = $adultes + ceil($enfants / 2);
        if ($count > $capacite) {
            $erreurs[] = "La capacité du bungalow est de $capacite personnes, vous avez demandé pour $count personnes.";
            return $erreurs;
        }
        return $erreurs;
    }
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
        if (Dates::lire($arrivee) && Dates::lire($depart) && Dates::ecartJours($arrivee, $depart) > 30) {
            $erreurs[] = "La durée du séjour ne peut pas dépasser 30 jours.";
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