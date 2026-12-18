<?php

namespace Bungalows;

class Tarification
{
    public static function total($arrivee, $depart, $prixBase): int
    {
        $total = 0;

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $saison = self::saison($nuit);
            $weekend = self::estWeekend($nuit) ? 120 : 100;

            $prix = intdiv($prixBase * $saison * $weekend + 5000, 10000);

            $total += $prix;
        }

        return $total;
    }
    public static function minimumNuits($arrivee, $depart): int
    {
        $minimum = 1;
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $moisJour = substr($nuit, 5);
            if ($moisJour >= '12-24' || $moisJour === '01-01') {
                return 5;
            }
            if (self::saison($nuit) === 150) {
                $minimum = 3;
            }
        }
        return $minimum;
    }
    public static function estWeekend(string $date): bool
    {
        $jour = (int) date('N', strtotime($date));

        return $jour === 5 || $jour === 6;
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
