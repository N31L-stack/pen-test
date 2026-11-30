<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');
require_admin();

$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : 'ALL';
$query = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$allowedTypes = [
    'ALL',
    'Client Contract',
    'Design & Estimate',
    'Project Costing',
    'Invoice',
];

if (!in_array($type, $allowedTypes, true) || strlen($query) > 200) {
    json_response(422, ['error' => 'The record filter is invalid.']);
}

$records = [
    ['id' => 'CTR-2026-014', 'type' => 'Client Contract', 'client' => 'Medical Center Wing (Bacolod)', 'scope' => '16-Ch IP-CCTV & Nurse Call Maintenance Agreement', 'status' => 'PHP 185,000.00 / Active'],
    ['id' => 'EST-2026-089', 'type' => 'Design & Estimate', 'client' => 'Commercial Complex (Talisay City)', 'scope' => 'NEC IP-PABX 128-Ext & Cat6 Cabling Layout', 'status' => 'PHP 240,500.00 / Approved'],
    ['id' => 'CST-2026-052', 'type' => 'Project Costing', 'client' => 'Industrial Plant (San Carlos City)', 'scope' => 'GFE Addressable FDAS 12-Loop BOM & Labor', 'status' => 'PHP 312,000.00 / Reviewed'],
    ['id' => 'INV-2026-118', 'type' => 'Invoice', 'client' => 'Retail Branch Network (Bacolod)', 'scope' => '08-Ch Hikvision CCTV & POS Structured LAN', 'status' => 'PHP 96,400.00 / Paid'],
    ['id' => 'EST-2026-093', 'type' => 'Design & Estimate', 'client' => 'Campus Admin Building (Iloilo City)', 'scope' => 'TOA Zone Paging & Himmax Synchro-Clock Setup', 'status' => 'PHP 158,000.00 / For Sign-Off'],
    ['id' => 'INV-2026-121', 'type' => 'Invoice', 'client' => 'Hospital Annex (Bacolod City)', 'scope' => 'Touch Screen Queueing System (4-Counter)', 'status' => 'PHP 74,800.00 / For Collection'],
];

$normalizedQuery = strtolower($query);
$filteredRecords = array_values(array_filter(
    $records,
    static function (array $record) use ($type, $normalizedQuery): bool {
        if ($type !== 'ALL' && $record['type'] !== $type) {
            return false;
        }

        if ($normalizedQuery === '') {
            return true;
        }

        return strpos(strtolower(
            $record['id'] . ' ' . $record['client'] . ' ' . $record['scope']
        ), $normalizedQuery) !== false;
    }
));

json_response(200, ['records' => $filteredRecords]);
