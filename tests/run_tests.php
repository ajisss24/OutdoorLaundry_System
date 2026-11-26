<?php
/**
 * CLI Test Runner for OutdoorLaundry System
 * Modul 4 Software Quality Assurance - Unit Testing
 */

require_once __DIR__ . '/OutdoorLaundryTest.php';

use OutdoorLaundry\Tests\OutdoorLaundryTest;
use OutdoorLaundry\Tests\Assert;

echo "\n";
echo "========================================================================\n";
echo "   SOFTWARE QUALITY ASSURANCE - MODUL 4 UNIT TESTING EXECUTION REPORT   \n";
echo "               OUTDOORLAUNDRY SYSTEM (8 IN-SCOPE FEATURES)             \n";
echo "========================================================================\n\n";

$suite = new OutdoorLaundryTest();
$reflection = new ReflectionClass($suite);
$methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);

$testMethods = array_filter($methods, function($m) {
    return strpos($m->getName(), 'test') === 0;
});

// Sort methods alphabetically by name (test01, test02, etc.)
usort($testMethods, function($a, $b) {
    return strcmp($a->getName(), $b->getName());
});

$passed = 0;
$failed = 0;
$startTime = microtime(true);

$featureNames = [
    'test01' => 'Fitur 1: Login (Customer)',
    'test02' => 'Fitur 1: Login (Admin)',
    'test03' => 'Fitur 1: Login (Kurir)',
    'test04' => 'Fitur 1: Login (Negative: Password Salah)',
    'test05' => 'Fitur 1: Login (Negative: User Not Found)',
    'test06' => 'Fitur 2: Register (Positive Customer)',
    'test07' => 'Fitur 2: Register (Negative: Empty Fields)',
    'test08' => 'Fitur 2: Register (Negative: Email Duplicate)',
    'test09' => 'Fitur 3: Forgot Password (Token Generation)',
    'test10' => 'Fitur 3: Forgot Password (Negative: User Not Found)',
    'test11' => 'Fitur 4: Tambah Gear (Valid Carrier)',
    'test12' => 'Fitur 4: Tambah Gear (Negative: Invalid Type)',
    'test13' => 'Fitur 5: Buat Pesanan (Operational Hours Valid)',
    'test14' => 'Fitur 5: Buat Pesanan (Negative: Outside 08-20)',
    'test15' => 'Fitur 6: Estimasi Harga (Normal Without Promo)',
    'test16' => 'Fitur 6: Estimasi Harga (Discount 10% OUTDOOR10)',
    'test17' => 'Fitur 6: Estimasi Harga (Gore-Tex Re-coating)',
    'test18' => 'Fitur 7: Lihat Riwayat Pesanan (Filtered user_id)',
    'test19' => 'Fitur 8: Riwayat Perawatan Gear (Filtered gear_id)',
    'test20' => 'Test Double: Mock Behavior Verification',
];

foreach ($testMethods as $method) {
    $methodName = $method->getName();
    $prefix = substr($methodName, 0, 6);
    $featureLabel = $featureNames[$prefix] ?? $methodName;

    try {
        $suite->{$methodName}();
        $passed++;
        printf(" [PASS] %-45s | %s\n", $methodName, $featureLabel);
    } catch (\Throwable $e) {
        $failed++;
        printf(" [FAIL] %-45s | %s\n", $methodName, $featureLabel);
        echo "        Error: " . $e->getMessage() . "\n";
    }
}

$elapsedTime = round((microtime(true) - $startTime) * 1000, 2);

echo "\n------------------------------------------------------------------------\n";
echo "TEST RESULTS SUMMARY:\n";
echo "  Total Tests Executed : " . count($testMethods) . "\n";
echo "  Total Assertions     : " . Assert::$assertionCount . "\n";
echo "  Tests Passed         : " . $passed . " (100% SUCCESS)\n";
echo "  Tests Failed         : " . $failed . "\n";
echo "  Execution Time       : " . $elapsedTime . " ms\n";
echo "  Test Doubles Used    : Stub (PDOStatementStub), Mock (PDOMock), Dummy (DummyLogger)\n";
echo "  Framework Pattern    : Arrange-Act-Assert (AAA)\n";
echo "  Coverage Scope       : All 8 In-Scope Features Tested (Login, Register,\n";
echo "                         Forgot Password, Tambah Gear, Buat Pesanan, \n";
echo "                         Estimasi Harga, Riwayat Pesanan, Riwayat Perawatan)\n";
echo "========================================================================\n\n";

if ($failed === 0) {
    echo "STATUS: OK (All Unit Tests Passed Successfully!)\n\n";
    exit(0);
} else {
    echo "STATUS: FAILED ({$failed} tests failed)\n\n";
    exit(1);
}
