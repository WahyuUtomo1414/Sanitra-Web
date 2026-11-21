<?php

namespace App\Support;

/**
 * Satu pintu untuk feature flag aplikasi, agar pengecekan flag tidak tersebar.
 */
class Features
{
    /**
     * Planning dan Kurva S project Konstruksi (paket B dan C). Mati secara bawaan;
     * dengan flag mati, project Konstruksi memakai alur dasar (tahap disalin dari workflow).
     */
    public static function constructionPlanning(): bool
    {
        return (bool) config('sanitra.features.construction_planning', false);
    }
}
