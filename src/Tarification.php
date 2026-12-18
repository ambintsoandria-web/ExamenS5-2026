<?php

namespace Bungalows;

class Tarification
{
    public static function total($arrivee, $depart, $prixBase): int
    {
        $total = 0;

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $pourcentage = self::saison($nuit);
            $prix = intdiv($prixBase * $pourcentage + 50, 100);
            $total += $prix;
        }

        return $total;
    }

    public static function saison($date): int
    {
        $moisJour = substr($date, 5);

        if ($moisJour >= '07-15' && $moisJour <= '09-15') {
            return 150;
        }

        if ($moisJour >= '12-15' || $moisJour <= '01-05') {
            return 150;
        }

        if ($moisJour >= '05-01' && $moisJour <= '07-14') {
            return 120;
        }

        if ($moisJour >= '09-16' && $moisJour <= '11-30') {
            return 120;
        }

        return 100;
    }
}
