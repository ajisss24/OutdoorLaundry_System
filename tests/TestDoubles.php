<?php
namespace OutdoorLaundry\Tests;

/**
 * TEST DOUBLE IMPLEMENTATION
 * Modul 4 Software Quality Assurance - White-Box & Unit Testing
 */

/**
 * TEST DOUBLE 1: STUB (PDOStatementStub)
 * 
 * Tipe: Stub
 * Tujuan: Menyediakan respon tetap (predefined response) saat method fetch()
 *         atau fetchAll() dipanggil, tanpa memerlukan koneksi basis data MySQL nyata.
 * Alasan Pemilihan: Mengisolasi unit under test dari state database eksternal,
 *                   menjamin pengujian berjalan deterministik, cepat, dan konsisten.
 */
class PDOStatementStub {
    private $fetchResult;
    private $fetchAllResult;
    private $executedParams = [];

    public function __construct($fetchResult = null, array $fetchAllResult = []) {
        $this->fetchResult = $fetchResult;
        $this->fetchAllResult = $fetchAllResult;
    }

    public function setFetchResult($data) {
        $this->fetchResult = $data;
    }

    public function setFetchAllResult(array $data) {
        $this->fetchAllResult = $data;
    }

    public function execute($params = []) {
        $this->executedParams = $params;
        return true;
    }

    public function fetch($mode = null) {
        return $this->fetchResult;
    }

    public function fetchAll($mode = null) {
        return $this->fetchAllResult;
    }

    public function getExecutedParams() {
        return $this->executedParams;
    }
}

/**
 * TEST DOUBLE 2: MOCK (PDOMock)
 * 
 * Tipe: Mock
 * Tujuan: Menyimulasikan method prepare() pada objek koneksi PDO sekaligus
 *         memverifikasi interaksi pemanggilan (behavior verification), memastikan
 *         query SQL yang dikirimkan sesuai dengan rancangan spesifikasi prepared statements.
 * Alasan Pemilihan: Memastikan aspek keamanan (pencegahan SQL injection) dan verifikasi
 *                   komunikasi antar komponen berjalan sesuai aturan arsitektur.
 */
class PDOMock {
    private $preparedQueries = [];
    private $statementStub;
    private $mockInsertId = 101;

    public function __construct($statementStub = null) {
        $this->statementStub = $statementStub ?: new PDOStatementStub();
    }

    public function setStatementStub(PDOStatementStub $stub) {
        $this->statementStub = $stub;
    }

    public function getStatementStub() {
        return $this->statementStub;
    }

    public function prepare($query) {
        $this->preparedQueries[] = $query;
        return $this->statementStub;
    }

    public function lastInsertId($name = null) {
        return $this->mockInsertId;
    }

    public function setLastInsertId($id) {
        $this->mockInsertId = $id;
    }

    /**
     * Memverifikasi apakah query tertentu pernah disiapkan oleh PDO
     */
    public function assertPreparedQueryContains($expectedFragment) {
        foreach ($this->preparedQueries as $query) {
            if (strpos($query, $expectedFragment) !== false) {
                return true;
            }
        }
        throw new \Exception("MOCK VERIFICATION FAILED: Query yang memuat '{$expectedFragment}' tidak pernah dipersiapkan. Query tercatat: " . json_encode($this->preparedQueries));
    }

    public function getPreparedQueries() {
        return $this->preparedQueries;
    }

    public function getLastPreparedQuery() {
        return end($this->preparedQueries);
    }
}

/**
 * TEST DOUBLE 3: DUMMY (DummyLogger)
 * 
 * Tipe: Dummy
 * Tujuan: Objek tiruan yang disuplai ke konstruktor hanya untuk memenuhi signature
 *         parameter tanpa memiliki perilaku atau efek samping yang memengaruhi hasil pengujian.
 * Alasan Pemilihan: Menghindari null pointer exception pada modul logging tanpa
 *                   perlu mengkonfigurasi file logger atau layanan eksternal nyata.
 */
class DummyLogger {
    public function log($message) {
        // Sengaja dibiarkan kosong
    }
}
