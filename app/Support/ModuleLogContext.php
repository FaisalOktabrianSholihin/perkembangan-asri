<?php

namespace App\Support;

/**
 * Konteks pencatatan riwayat status modul.
 * Default: tanggal hari ini dari Kelola Modul. Saat laporan mingguan disimpan,
 * tanggal & id laporan dipakai agar riwayat sesuai tanggal rapat.
 */
class ModuleLogContext
{
    private static ?string $date = null;

    private static ?int $reportId = null;

    private static ?string $notes = null;

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function run(string $date, ?int $reportId, callable $callback): mixed
    {
        [$prevDate, $prevReport] = [self::$date, self::$reportId];
        self::$date = $date;
        self::$reportId = $reportId;

        try {
            return $callback();
        } finally {
            self::$date = $prevDate;
            self::$reportId = $prevReport;
            self::$notes = null;
        }
    }

    public static function setNotes(?string $notes): void
    {
        self::$notes = $notes;
    }

    public static function date(): string
    {
        return self::$date ?? now()->toDateString();
    }

    public static function reportId(): ?int
    {
        return self::$reportId;
    }

    public static function notes(): ?string
    {
        return self::$notes;
    }
}
