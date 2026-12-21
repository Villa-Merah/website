<?php

namespace Tests\Feature;

use App\Support\KonektorMysql;
use Illuminate\Support\Sleep;
use PDO;
use PDOException;
use Tests\TestCase;

class KonektorMysqlTest extends TestCase
{
    private const DITOLAK = 'SQLSTATE[HY000] [2002] Operation not permitted';

    /**
     * Konektor yang gagal sebanyak $gagal kali sebelum berhasil.
     */
    private function konektor(int $gagal, string $pesan = self::DITOLAK): KonektorMysql
    {
        return new class($gagal, $pesan) extends KonektorMysql
        {
            public int $percobaan = 0;

            public function __construct(private int $gagal, private string $pesan) {}

            protected function bukaKoneksi(string $dsn, ?string $username, #[\SensitiveParameter] ?string $password, array $options): PDO
            {
                if (++$this->percobaan <= $this->gagal) {
                    throw new PDOException($this->pesan);
                }

                return new PDO('sqlite::memory:');
            }
        };
    }

    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();
    }

    public function test_koneksi_mysql_memakai_konektor_dengan_coba_ulang(): void
    {
        $this->assertInstanceOf(KonektorMysql::class, app('db.factory')->createConnector(['driver' => 'mysql']));
    }

    public function test_koneksi_yang_ditolak_pembatas_dicoba_lagi(): void
    {
        $konektor = $this->konektor(gagal: 3);

        $this->assertInstanceOf(PDO::class, $konektor->createConnection('mysql:', [], []));
        $this->assertSame(4, $konektor->percobaan);
        Sleep::assertSleptTimes(3);
    }

    public function test_menyerah_setelah_semua_percobaan_ditolak(): void
    {
        $konektor = $this->konektor(gagal: 100);

        try {
            $konektor->createConnection('mysql:', [], []);
            $this->fail('Seharusnya melempar PDOException.');
        } catch (PDOException $e) {
            $this->assertSame(self::DITOLAK, $e->getMessage());
        }

        $this->assertSame(count(KonektorMysql::JEDA) + 1, $konektor->percobaan);
    }

    public function test_error_lain_tidak_dicoba_ulang(): void
    {
        $konektor = $this->konektor(gagal: 100, pesan: 'SQLSTATE[HY000] [1049] Unknown database');

        try {
            $konektor->createConnection('mysql:', [], []);
            $this->fail('Seharusnya melempar PDOException.');
        } catch (PDOException) {
            $this->assertSame(1, $konektor->percobaan);
        }

        Sleep::assertNeverSlept();
    }
}
