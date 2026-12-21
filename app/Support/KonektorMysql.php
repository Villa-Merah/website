<?php

namespace App\Support;

use Illuminate\Database\Connectors\MySqlConnector;
use Illuminate\Support\Sleep;
use PDO;
use PDOException;

/**
 * Hosting membatasi jumlah koneksi database baru dalam waktu singkat (sekitar 20 beruntun).
 * Koneksi berikutnya langsung ditolak dengan "[2002] Operation not permitted" selama beberapa detik.
 * Daripada menampilkan halaman error, tunggu sebentar lalu coba lagi.
 */
class KonektorMysql extends MySqlConnector
{
    /**
     * Jeda sebelum tiap percobaan ulang (milidetik), total sekitar 2 detik.
     */
    public const JEDA = [50, 100, 200, 350, 500, 800];

    protected function createPdoConnection($dsn, $username, #[\SensitiveParameter] $password, $options): PDO
    {
        foreach (self::JEDA as $jeda) {
            try {
                return $this->bukaKoneksi($dsn, $username, $password, $options);
            } catch (PDOException $e) {
                if (! $this->ditolakPembatas($e)) {
                    throw $e;
                }

                // Diacak agar permintaan yang ditolak bersamaan tidak mencoba lagi bersamaan.
                Sleep::for(random_int((int) ($jeda * 0.75), (int) ($jeda * 1.25)))->milliseconds();
            }
        }

        return $this->bukaKoneksi($dsn, $username, $password, $options);
    }

    /**
     * @param  array<int, mixed>  $options
     */
    protected function bukaKoneksi(string $dsn, ?string $username, #[\SensitiveParameter] ?string $password, array $options): PDO
    {
        return parent::createPdoConnection($dsn, $username, $password, $options);
    }

    private function ditolakPembatas(PDOException $e): bool
    {
        return str_contains($e->getMessage(), '[2002] Operation not permitted');
    }
}
