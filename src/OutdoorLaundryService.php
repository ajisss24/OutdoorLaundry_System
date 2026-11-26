<?php
namespace OutdoorLaundry;

/**
 * OutdoorLaundryService
 * 
 * Modul logika bisnis inti untuk OutdoorLaundry System.
 * Mengenkapsulasi 8 fitur utama yang terdaftar dalam Test Plan:
 * 1. Login
 * 2. Register
 * 3. Forgot Password
 * 4. Tambah Gear
 * 5. Buat Pesanan (Booking)
 * 6. Estimasi Harga & Kode Promo
 * 7. Lihat Riwayat Pesanan
 * 8. Lihat Riwayat Perawatan Gear
 */
class OutdoorLaundryService {
    private $pdo;
    private $dummyLogger;

    /**
     * Dependency Injection untuk PDO dan Logger
     * @param mixed $pdo Database connection atau Test Double Mock
     * @param mixed $dummyLogger Dummy object untuk logging (opsional)
     */
    public function __construct($pdo, $dummyLogger = null) {
        $this->pdo = $pdo;
        $this->dummyLogger = $dummyLogger;
    }

    // =========================================================================
    // FITUR 1: LOGIN (Autentikasi Pengguna & Penanganan Multi-Role)
    // =========================================================================
    public function login($email, $password) {
        $email = trim($email ?? '');
        $password = trim($password ?? '');

        if (empty($email) || empty($password)) {
            return [
                'success' => false,
                'redirect' => 'login.php?error=1',
                'message' => 'Email dan password tidak boleh kosong.'
            ];
        }

        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $redirect = 'dashboard_customer.php';
            if ($user['role'] === 'admin') {
                $redirect = 'dashboard_admin.php';
            } elseif ($user['role'] === 'kurir') {
                $redirect = 'dashboard_kurir.php';
            }

            if ($this->dummyLogger) {
                $this->dummyLogger->log("User logged in: " . $email);
            }

            return [
                'success' => true,
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'role' => $user['role'],
                ],
                'redirect' => $redirect,
                'message' => 'Login berhasil.'
            ];
        }

        return [
            'success' => false,
            'redirect' => 'login.php?error=1',
            'message' => 'Email atau password salah!'
        ];
    }

    // =========================================================================
    // FITUR 2: REGISTER (Pendaftaran Akun Customer)
    // =========================================================================
    public function register($data) {
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        $phone = trim($data['phone'] ?? '');
        $address = trim($data['address'] ?? '');

        if (empty($name) || empty($email) || empty($password)) {
            return [
                'success' => false,
                'redirect' => 'register.php?error=1',
                'message' => 'Nama, email, dan password wajib diisi.'
            ];
        }

        // Cek duplikasi email
        $checkStmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) {
            return [
                'success' => false,
                'redirect' => 'register.php?error=email_exists',
                'message' => 'Email sudah terdaftar.'
            ];
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, 'customer', ?, ?)");
        $stmt->execute([$name, $email, $hashedPassword, $phone, $address]);

        $newUserId = $this->pdo->lastInsertId() ?: 1;

        return [
            'success' => true,
            'user_id' => $newUserId,
            'name' => $name,
            'role' => 'customer',
            'redirect' => 'dashboard_customer.php',
            'message' => 'Registrasi berhasil.'
        ];
    }

    // =========================================================================
    // FITUR 3: FORGOT PASSWORD (Pembuatan Token Reset & Expiry)
    // =========================================================================
    public function generateResetToken($email) {
        $email = trim($email ?? '');
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Format email tidak valid.'
            ];
        }

        $stmt = $this->pdo->prepare("SELECT id, name, email FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Email tidak ditemukan di sistem.'
            ];
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $delStmt = $this->pdo->prepare("DELETE FROM password_resets WHERE email = ?");
        $delStmt->execute([$email]);

        $insStmt = $this->pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $insStmt->execute([$email, $token, $expiresAt]);

        return [
            'success' => true,
            'token' => $token,
            'expires_at' => $expiresAt,
            'reset_link' => "reset_password.php?token={$token}",
            'message' => 'Tautan reset password berhasil dibuat.'
        ];
    }

    // =========================================================================
    // FITUR 4: TAMBAH GEAR (Validasi Tipe Gear & Status Gore-Tex)
    // =========================================================================
    public function addGear($userId, $gearData) {
        $name = trim($gearData['name'] ?? '');
        $type = trim($gearData['type'] ?? '');
        $isGoreTex = !empty($gearData['is_gore_tex']) ? 1 : 0;
        $notes = trim($gearData['notes'] ?? '');

        if ($userId <= 0 || empty($name) || empty($type)) {
            return [
                'success' => false,
                'redirect' => 'dashboard_customer.php?error=empty_fields',
                'message' => 'Nama gear dan tipe wajib diisi.'
            ];
        }

        $allowedTypes = ['Carrier', 'Tenda', 'Sleeping Bag', 'Jaket', 'Sepatu'];
        if (!in_array($type, $allowedTypes)) {
            return [
                'success' => false,
                'redirect' => 'dashboard_customer.php?error=invalid_type',
                'message' => 'Tipe gear tidak valid.'
            ];
        }

        $stmt = $this->pdo->prepare("INSERT INTO gears (user_id, name, type, is_gore_tex, notes) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $name, $type, $isGoreTex, $notes]);

        $gearId = $this->pdo->lastInsertId() ?: 1;

        return [
            'success' => true,
            'gear_id' => $gearId,
            'redirect' => 'dashboard_customer.php?success=gear_added',
            'message' => 'Perlengkapan outdoor berhasil ditambahkan.'
        ];
    }

    // =========================================================================
    // FITUR 5: BUAT PESANAN (Validasi Jam Operasional 08.00–20.00)
    // =========================================================================
    public function createBooking($bookingData) {
        $userId = $bookingData['user_id'] ?? 0;
        $gearId = $bookingData['gear_id'] ?? 0;
        $pickupTime = $bookingData['pickup_time'] ?? '';
        $pickupDate = $bookingData['pickup_date'] ?? date('Y-m-d');
        $quantity = intval($bookingData['quantity'] ?? 1);
        $conditions = $bookingData['conditions'] ?? [];
        $pickupAddress = trim($bookingData['pickup_address'] ?? '');
        $deliveryAddress = trim($bookingData['delivery_address'] ?? '');
        $paymentMethod = $bookingData['payment_method'] ?? 'Transfer Bank';
        $promoCode = trim($bookingData['promo_code'] ?? '');

        if ($userId <= 0 || $gearId <= 0 || empty($pickupAddress) || empty($deliveryAddress)) {
            return [
                'success' => false,
                'message' => 'Data pesanan tidak lengkap.'
            ];
        }

        // Validasi Jam Operasional Pickup (08.00 s/d 20.00)
        if (!empty($pickupTime)) {
            $timeParts = explode(':', $pickupTime);
            $hour = intval($timeParts[0]);
            if ($hour < 8 || $hour >= 20) {
                return [
                    'success' => false,
                    'message' => 'Jam penjemputan di luar jam operasional (08.00 - 20.00).'
                ];
            }
        }

        $priceCalc = $this->calculatePrice(50000, $conditions, false, $quantity, $promoCode);
        $finalPrice = $priceCalc['final_price'];

        $stmt = $this->pdo->prepare("INSERT INTO bookings (user_id, gear_id, conditions, price, pickup_address, delivery_address, pickup_date, pickup_time, quantity, payment_method, promo_code, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");
        $stmt->execute([
            $userId, $gearId, json_encode($conditions), $finalPrice,
            $pickupAddress, $deliveryAddress, $pickupDate, $pickupTime,
            $quantity, $paymentMethod, $promoCode
        ]);

        $bookingId = $this->pdo->lastInsertId() ?: 1;

        return [
            'success' => true,
            'booking_id' => $bookingId,
            'final_price' => $finalPrice,
            'status' => 'Pending',
            'redirect' => 'dashboard_customer.php?success=order_created&order_id=' . $bookingId,
            'message' => 'Pesanan laundry berhasil dibuat.'
        ];
    }

    // =========================================================================
    // FITUR 6: ESTIMASI HARGA & KODE PROMO (Base Price + Treatments - Diskon 10%)
    // =========================================================================
    public function calculatePrice($basePrice = 50000, array $selectedTreatments = [], $isGoreTex = false, $quantity = 1, $promoCode = '') {
        $treatmentRates = [
            'Deodorizing Treatment' => 10000,
            'Deep Mud Scrub' => 15000,
            'Anti-Fungal Wash' => 20000,
            'Quick Dry System' => 10000,
            'Gore-Tex Re-coating' => 25000,
        ];

        $treatmentTotal = 0;
        foreach ($selectedTreatments as $treatment) {
            if (isset($treatmentRates[$treatment])) {
                $treatmentTotal += $treatmentRates[$treatment];
            }
        }

        if ($isGoreTex && !in_array('Gore-Tex Re-coating', $selectedTreatments)) {
            $treatmentTotal += 25000;
        }

        $subtotalPerItem = $basePrice + $treatmentTotal;
        $totalBeforeDiscount = $subtotalPerItem * max(1, intval($quantity));

        $discount = 0;
        if (strtoupper(trim($promoCode)) === 'OUTDOOR10') {
            $discount = intval($totalBeforeDiscount * 0.10);
        }

        $finalPrice = $totalBeforeDiscount - $discount;

        return [
            'base_price' => $basePrice,
            'treatment_total' => $treatmentTotal,
            'quantity' => $quantity,
            'total_before_discount' => $totalBeforeDiscount,
            'discount' => $discount,
            'final_price' => $finalPrice,
            'promo_applied' => ($discount > 0),
        ];
    }

    // =========================================================================
    // FITUR 7: LIHAT RIWAYAT PESANAN (Filter Berdasarkan user_id)
    // =========================================================================
    public function getOrderHistory($userId) {
        if ($userId <= 0) {
            return [];
        }

        $stmt = $this->pdo->prepare("SELECT b.*, g.name AS gear_name, g.type AS gear_type FROM bookings b JOIN gears g ON b.gear_id = g.id WHERE b.user_id = ? ORDER BY b.created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll() ?: [];
    }

    // =========================================================================
    // FITUR 8: LIHAT RIWAYAT PERAWATAN GEAR (Filter Berdasarkan gear_id)
    // =========================================================================
    public function getGearServiceHistory($gearId, $userId) {
        if ($gearId <= 0 || $userId <= 0) {
            return [];
        }

        $stmt = $this->pdo->prepare("SELECT b.id, b.pickup_date, b.conditions, b.price, b.status, b.created_at FROM bookings b WHERE b.gear_id = ? AND b.user_id = ? ORDER BY b.created_at DESC");
        $stmt->execute([$gearId, $userId]);
        return $stmt->fetchAll() ?: [];
    }
}
