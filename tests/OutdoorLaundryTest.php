<?php
namespace OutdoorLaundry\Tests;

require_once __DIR__ . '/../src/OutdoorLaundryService.php';
require_once __DIR__ . '/TestDoubles.php';

use OutdoorLaundry\OutdoorLaundryService;

/**
 * OutdoorLaundryTest Suite
 * 
 * Pengujian Unit Komprehensif untuk 8 Fitur OutdoorLaundry System:
 * Menggunakan Pola Arrange-Act-Assert (AAA) dan Test Doubles (Mock, Stub, Dummy).
 */
class OutdoorLaundryTest {
    private $pdoMock;
    private $statementStub;
    private $dummyLogger;
    private $service;

    public function setUp() {
        // Inisialisasi Test Doubles
        $this->statementStub = new PDOStatementStub();
        $this->pdoMock = new PDOMock($this->statementStub);
        $this->dummyLogger = new DummyLogger(); // Dummy Object
        $this->service = new OutdoorLaundryService($this->pdoMock, $this->dummyLogger);
    }

    // =========================================================================
    // FITUR 1: LOGIN
    // =========================================================================
    public function test01_LoginCustomerSuccess() {
        // [ARRANGE]
        $this->setUp();
        $passwordHash = password_hash('123456', PASSWORD_DEFAULT);
        $fakeUser = [
            'id' => 10,
            'name' => 'Customer Budi',
            'email' => 'budi@outdoor.com',
            'password' => $passwordHash,
            'role' => 'customer'
        ];
        // Stub menyuplai data record user
        $this->statementStub->setFetchResult($fakeUser);

        // [ACT]
        $result = $this->service->login('budi@outdoor.com', '123456');

        // [ASSERT]
        Assert::assertTrue($result['success'], "Login customer seharusnya berhasil");
        Assert::assertEquals('dashboard_customer.php', $result['redirect'], "Customer harus diarahkan ke dashboard_customer.php");
        Assert::assertEquals(10, $result['user']['id']);
        Assert::assertEquals('customer', $result['user']['role']);
        
        // Verifikasi Mock
        $this->pdoMock->assertPreparedQueryContains("SELECT * FROM users WHERE email = ?");
    }

    public function test02_LoginAdminSuccess() {
        // [ARRANGE]
        $this->setUp();
        $passwordHash = password_hash('adminpass', PASSWORD_DEFAULT);
        $fakeAdmin = [
            'id' => 1,
            'name' => 'Admin Utama',
            'email' => 'admin@laundry.com',
            'password' => $passwordHash,
            'role' => 'admin'
        ];
        $this->statementStub->setFetchResult($fakeAdmin);

        // [ACT]
        $result = $this->service->login('admin@laundry.com', 'adminpass');

        // [ASSERT]
        Assert::assertTrue($result['success']);
        Assert::assertEquals('dashboard_admin.php', $result['redirect'], "Admin harus diarahkan ke dashboard_admin.php");
        Assert::assertEquals('admin', $result['user']['role']);
    }

    public function test03_LoginKurirSuccess() {
        // [ARRANGE]
        $this->setUp();
        $passwordHash = password_hash('kurir123', PASSWORD_DEFAULT);
        $fakeKurir = [
            'id' => 5,
            'name' => 'Kurir Anton',
            'email' => 'anton@laundry.com',
            'password' => $passwordHash,
            'role' => 'kurir'
        ];
        $this->statementStub->setFetchResult($fakeKurir);

        // [ACT]
        $result = $this->service->login('anton@laundry.com', 'kurir123');

        // [ASSERT]
        Assert::assertTrue($result['success']);
        Assert::assertEquals('dashboard_kurir.php', $result['redirect'], "Kurir harus diarahkan ke dashboard_kurir.php");
        Assert::assertEquals('kurir', $result['user']['role']);
    }

    public function test04_LoginFailedPasswordMismatch() {
        // [ARRANGE]
        $this->setUp();
        $fakeUser = [
            'id' => 10,
            'name' => 'Customer Budi',
            'email' => 'budi@outdoor.com',
            'password' => password_hash('123456', PASSWORD_DEFAULT),
            'role' => 'customer'
        ];
        $this->statementStub->setFetchResult($fakeUser);

        // [ACT]
        $result = $this->service->login('budi@outdoor.com', 'password_salah');

        // [ASSERT]
        Assert::assertFalse($result['success'], "Login dengan password salah harus ditolak");
        Assert::assertEquals('login.php?error=1', $result['redirect']);
    }

    public function test05_LoginFailedUserNotFound() {
        // [ARRANGE]
        $this->setUp();
        // Stub mengembalikan false (user tidak ditemukan)
        $this->statementStub->setFetchResult(false);

        // [ACT]
        $result = $this->service->login('unregistered@mail.com', 'anypassword');

        // [ASSERT]
        Assert::assertFalse($result['success'], "Login user yang tidak terdaftar harus gagal");
        Assert::assertEquals('login.php?error=1', $result['redirect']);
    }

    // =========================================================================
    // FITUR 2: REGISTER
    // =========================================================================
    public function test06_RegisterCustomerSuccess() {
        // [ARRANGE]
        $this->setUp();
        // Email belum ada di database
        $this->statementStub->setFetchResult(false);
        $this->pdoMock->setLastInsertId(25);
        $registrationData = [
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'password' => 'rahasia123',
            'phone' => '081298765432',
            'address' => 'Jl. Merbabu No. 12'
        ];

        // [ACT]
        $result = $this->service->register($registrationData);

        // [ASSERT]
        Assert::assertTrue($result['success'], "Registrasi dengan data valid harus sukses");
        Assert::assertEquals(25, $result['user_id']);
        Assert::assertEquals('customer', $result['role']);
        Assert::assertEquals('dashboard_customer.php', $result['redirect']);
        $this->pdoMock->assertPreparedQueryContains("INSERT INTO users");
    }

    public function test07_RegisterFailedEmptyFields() {
        // [ARRANGE]
        $this->setUp();
        $emptyData = ['name' => '', 'email' => '', 'password' => ''];

        // [ACT]
        $result = $this->service->register($emptyData);

        // [ASSERT]
        Assert::assertFalse($result['success'], "Registrasi data kosong harus ditolak");
        Assert::assertEquals('register.php?error=1', $result['redirect']);
    }

    public function test08_RegisterFailedEmailDuplicate() {
        // [ARRANGE]
        $this->setUp();
        // Stub mengembalikan user yang sudah ada
        $this->statementStub->setFetchResult(['id' => 8, 'email' => 'existing@example.com']);
        $data = [
            'name' => 'User Baru',
            'email' => 'existing@example.com',
            'password' => 'pass123'
        ];

        // [ACT]
        $result = $this->service->register($data);

        // [ASSERT]
        Assert::assertFalse($result['success'], "Registrasi email duplikat harus ditolak");
        Assert::assertEquals('register.php?error=email_exists', $result['redirect']);
    }

    // =========================================================================
    // FITUR 3: FORGOT PASSWORD
    // =========================================================================
    public function test09_ForgotPasswordSuccessGeneratesToken() {
        // [ARRANGE]
        $this->setUp();
        $this->statementStub->setFetchResult(['id' => 12, 'name' => 'Rina', 'email' => 'rina@gmail.com']);

        // [ACT]
        $result = $this->service->generateResetToken('rina@gmail.com');

        // [ASSERT]
        Assert::assertTrue($result['success'], "Generate token reset password harus sukses");
        Assert::assertEquals(64, strlen($result['token']), "Token reset harus 64 karakter heksadesimal");
        Assert::assertContains('reset_password.php?token=', $result['reset_link']);
        $this->pdoMock->assertPreparedQueryContains("INSERT INTO password_resets");
    }

    public function test10_ForgotPasswordFailedUserNotFound() {
        // [ARRANGE]
        $this->setUp();
        $this->statementStub->setFetchResult(false);

        // [ACT]
        $result = $this->service->generateResetToken('notfound@gmail.com');

        // [ASSERT]
        Assert::assertFalse($result['success']);
        Assert::assertEquals('Email tidak ditemukan di sistem.', $result['message']);
    }

    // =========================================================================
    // FITUR 4: TAMBAH GEAR
    // =========================================================================
    public function test11_AddGearSuccessValidType() {
        // [ARRANGE]
        $this->setUp();
        $this->pdoMock->setLastInsertId(42);
        $gearData = [
            'name' => 'Deuter Aircontact 65+10',
            'type' => 'Carrier',
            'is_gore_tex' => 1,
            'notes' => 'Warna biru dongker'
        ];

        // [ACT]
        $result = $this->service->addGear(10, $gearData);

        // [ASSERT]
        Assert::assertTrue($result['success']);
        Assert::assertEquals(42, $result['gear_id']);
        Assert::assertEquals('dashboard_customer.php?success=gear_added', $result['redirect']);
        $this->pdoMock->assertPreparedQueryContains("INSERT INTO gears");
    }

    public function test12_AddGearFailedInvalidType() {
        // [ARRANGE]
        $this->setUp();
        $gearData = [
            'name' => 'Kompor Portable',
            'type' => 'Elektronik / Memasak', // Jenis tidak valid di Test Plan
            'is_gore_tex' => 0
        ];

        // [ACT]
        $result = $this->service->addGear(10, $gearData);

        // [ASSERT]
        Assert::assertFalse($result['success'], "Tipe gear di luar kategori harus ditolak");
        Assert::assertEquals('dashboard_customer.php?error=invalid_type', $result['redirect']);
    }

    // =========================================================================
    // FITUR 5: BUAT PESANAN (BOOKING)
    // =========================================================================
    public function test13_CreateBookingSuccessWithinOperationalHours() {
        // [ARRANGE]
        $this->setUp();
        $this->pdoMock->setLastInsertId(88);
        $bookingData = [
            'user_id' => 10,
            'gear_id' => 42,
            'pickup_time' => '10:00', // Jam 10 pagi (jam operasional 08.00 - 20.00)
            'pickup_date' => '2026-12-01',
            'quantity' => 1,
            'conditions' => ['Deep Mud Scrub'],
            'pickup_address' => 'Jl. Pendaki No. 1',
            'delivery_address' => 'Jl. Pendaki No. 1',
            'payment_method' => 'Transfer Bank',
            'promo_code' => ''
        ];

        // [ACT]
        $result = $this->service->createBooking($bookingData);

        // [ASSERT]
        Assert::assertTrue($result['success']);
        Assert::assertEquals(88, $result['booking_id']);
        Assert::assertEquals('Pending', $result['status']);
        Assert::assertEquals(65000, $result['final_price'], "Harga 50k base + 15k scrub = 65k");
        $this->pdoMock->assertPreparedQueryContains("INSERT INTO bookings");
    }

    public function test14_CreateBookingFailedOutsideOperationalHours() {
        // [ARRANGE]
        $this->setUp();
        $bookingData = [
            'user_id' => 10,
            'gear_id' => 42,
            'pickup_time' => '22:30', // Jam 10 malam (di luar 08.00 - 20.00)
            'pickup_address' => 'Jl. Pendaki No. 1',
            'delivery_address' => 'Jl. Pendaki No. 1'
        ];

        // [ACT]
        $result = $this->service->createBooking($bookingData);

        // [ASSERT]
        Assert::assertFalse($result['success'], "Pesanan di luar jam operasional harus ditolak");
        Assert::assertContains('di luar jam operasional', $result['message']);
    }

    // =========================================================================
    // FITUR 6: ESTIMASI HARGA & KODE PROMO
    // =========================================================================
    public function test15_CalculatePriceNormalWithoutPromo() {
        // [ARRANGE]
        $this->setUp();
        $treatments = ['Deodorizing Treatment', 'Quick Dry System']; // 10k + 10k = 20k
        $quantity = 2;

        // [ACT]
        $calc = $this->service->calculatePrice(50000, $treatments, false, $quantity, '');

        // [ASSERT]
        // Subtotal per item: 50k + 20k = 70k. Total for 2: 140k.
        Assert::assertEquals(20000, $calc['treatment_total']);
        Assert::assertEquals(140000, $calc['total_before_discount']);
        Assert::assertEquals(0, $calc['discount']);
        Assert::assertEquals(140000, $calc['final_price']);
        Assert::assertFalse($calc['promo_applied']);
    }

    public function test16_CalculatePriceWithDiscountPromo() {
        // [ARRANGE]
        $this->setUp();
        $treatments = ['Anti-Fungal Wash']; // 20k
        $quantity = 1;

        // [ACT]
        // Total = 50k + 20k = 70k. Promo OUTDOOR10 = diskon 10% (7k). Final = 63k.
        $calc = $this->service->calculatePrice(50000, $treatments, false, $quantity, 'OUTDOOR10');

        // [ASSERT]
        Assert::assertEquals(70000, $calc['total_before_discount']);
        Assert::assertEquals(7000, $calc['discount'], "Diskon kode OUTDOOR10 harus 10%");
        Assert::assertEquals(63000, $calc['final_price']);
        Assert::assertTrue($calc['promo_applied']);
    }

    public function test17_CalculatePriceWithGoreTexTreatment() {
        // [ARRANGE]
        $this->setUp();
        // Gear Gore-Tex otomatis ditambah 25k jika belum dipilih
        $calc = $this->service->calculatePrice(50000, [], true, 1, '');

        // [ASSERT]
        Assert::assertEquals(25000, $calc['treatment_total']);
        Assert::assertEquals(75000, $calc['final_price']);
    }

    // =========================================================================
    // FITUR 7: LIHAT RIWAYAT PESANAN
    // =========================================================================
    public function test18_GetOrderHistoryFilteredByUserId() {
        // [ARRANGE]
        $this->setUp();
        $fakeBookings = [
            ['id' => 101, 'user_id' => 10, 'gear_name' => 'Tenda Dome', 'price' => 75000, 'status' => 'Completed'],
            ['id' => 102, 'user_id' => 10, 'gear_name' => 'Sepatu Salomon', 'price' => 60000, 'status' => 'Pending']
        ];
        $this->statementStub->setFetchAllResult($fakeBookings);

        // [ACT]
        $history = $this->service->getOrderHistory(10);

        // [ASSERT]
        Assert::assertCount(2, $history);
        Assert::assertEquals('Tenda Dome', $history[0]['gear_name']);
        Assert::assertEquals('Sepatu Salomon', $history[1]['gear_name']);
        $this->pdoMock->assertPreparedQueryContains("SELECT b.*, g.name AS gear_name");
    }

    // =========================================================================
    // FITUR 8: LIHAT RIWAYAT PERAWATAN GEAR
    // =========================================================================
    public function test19_GetGearServiceHistoryFilteredByGearId() {
        // [ARRANGE]
        $this->setUp();
        $fakeGearHistory = [
            ['id' => 201, 'pickup_date' => '2026-10-10', 'conditions' => '["Deep Mud Scrub"]', 'status' => 'Completed']
        ];
        $this->statementStub->setFetchAllResult($fakeGearHistory);

        // [ACT]
        $gearHistory = $this->service->getGearServiceHistory(42, 10);

        // [ASSERT]
        Assert::assertCount(1, $gearHistory);
        Assert::assertEquals('2026-10-10', $gearHistory[0]['pickup_date']);
        $this->pdoMock->assertPreparedQueryContains("WHERE b.gear_id = ? AND b.user_id = ?");
    }

    public function test20_TestDoubleMockBehaviorVerification() {
        // [ARRANGE]
        $this->setUp();
        $this->statementStub->setFetchResult(false);

        // [ACT]
        $this->service->login('mocktest@example.com', 'password');

        // [ASSERT]
        // Memverifikasi interaksi PDO Mock menerima query yang sesuai
        $queries = $this->pdoMock->getPreparedQueries();
        Assert::assertCount(1, $queries);
        Assert::assertContains('SELECT * FROM users WHERE email = ?', $queries[0]);
    }
}

/**
 * Custom Assertion Engine untuk Standalone Runner
 */
class Assert {
    public static $assertionCount = 0;

    public static function assertTrue($condition, $message = "Expected true, got false") {
        self::$assertionCount++;
        if ($condition !== true) {
            throw new \Exception($message);
        }
    }

    public static function assertFalse($condition, $message = "Expected false, got true") {
        self::$assertionCount++;
        if ($condition !== false) {
            throw new \Exception($message);
        }
    }

    public static function assertEquals($expected, $actual, $message = "") {
        self::$assertionCount++;
        if ($expected !== $actual) {
            $msg = $message ? $message . " | " : "";
            throw new \Exception("{$msg}Expected " . var_export($expected, true) . ", got " . var_export($actual, true));
        }
    }

    public static function assertCount($expectedCount, $array, $message = "") {
        self::$assertionCount++;
        if (count($array) !== $expectedCount) {
            throw new \Exception("{$message} Expected count {$expectedCount}, got " . count($array));
        }
    }

    public static function assertContains($needle, $haystack, $message = "") {
        self::$assertionCount++;
        if (strpos($haystack, $needle) === false) {
            throw new \Exception("{$message} Expected string to contain '{$needle}'");
        }
    }
}
