<?php
function petrova_time_ago(string $date): string
{
    if ($date === '') return 'Bugün';
    $timestamp = strtotime($date);
    if (!$timestamp) return 'Bugün';

    $diff = time() - $timestamp;
    if ($diff < 60) return 'Az önce';
    if ($diff < 3600) return floor($diff / 60) . ' dakika önce';
    if ($diff < 86400) return floor($diff / 3600) . ' saat önce';
    if ($diff < 172800) return 'Dün';
    return floor($diff / 86400) . ' gün önce';
}
