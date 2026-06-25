<?php
/**
 * Turkish Public Holidays Utility for Petrova
 */

function getTurkishHolidays($year) {
    $holidays = [
        "$year-01-01" => "Yılbaşı",
        "$year-04-23" => "Ulusal Egemenlik ve Çocuk Bayramı",
        "$year-05-01" => "Emek ve Dayanışma Günü",
        "$year-05-19" => "Atatürk'ü Anma, Gençlik ve Spor Bayramı",
        "$year-07-15" => "Demokrasi ve Milli Birlik Günü",
        "$year-08-30" => "Zafer Bayramı",
        "$year-10-29" => "Cumhuriyet Bayramı",
    ];

    // Note: Religious holidays (Ramazan and Kurban) change every year.
    // For a real production app, we would use an API or a pre-calculated list.
    // Here are the 2024 dates as a baseline:
    if ($year == 2024) {
        $holidays["2024-04-10"] = "Ramazan Bayramı 1. Gün";
        $holidays["2024-04-11"] = "Ramazan Bayramı 2. Gün";
        $holidays["2024-04-12"] = "Ramazan Bayramı 3. Gün";
        $holidays["2024-06-16"] = "Kurban Bayramı 1. Gün";
        $holidays["2024-06-17"] = "Kurban Bayramı 2. Gün";
        $holidays["2024-06-18"] = "Kurban Bayramı 3. Gün";
        $holidays["2024-06-19"] = "Kurban Bayramı 4. Gün";
    }
    
    // 2026 dates (Current user context seems to be 2026 based on metadata/logs)
    if ($year == 2026) {
        $holidays["2026-03-20"] = "Ramazan Bayramı 1. Gün";
        $holidays["2026-03-21"] = "Ramazan Bayramı 2. Gün";
        $holidays["2026-03-22"] = "Ramazan Bayramı 3. Gün";
        $holidays["2026-05-27"] = "Kurban Bayramı 1. Gün";
        $holidays["2026-05-28"] = "Kurban Bayramı 2. Gün";
        $holidays["2026-05-29"] = "Kurban Bayramı 3. Gün";
        $holidays["2026-05-30"] = "Kurban Bayramı 4. Gün";
    }

    return $holidays;
}

function isTodayHoliday() {
    $today = date('Y-m-d');
    $year = date('Y');
    $holidays = getTurkishHolidays($year);
    
    if (isset($holidays[$today])) {
        return $holidays[$today];
    }
    return false;
}
?>
