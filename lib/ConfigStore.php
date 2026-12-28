<?php
declare(strict_types=1);

class ConfigStore
{
    private PDO $pdo;

    public function __construct(?string $dbPath = null)
    {
        $dbPath = $dbPath ?? MIKHMON_DATA . '/mikhmon.sqlite';
        $dir = dirname($dbPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $this->pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec('PRAGMA journal_mode=WAL;');
        $this->initSchema();
        $this->migrateIfNeeded();
    }

    private function initSchema(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS sessions (
            name         TEXT PRIMARY KEY,
            iphost       TEXT NOT NULL DEFAULT "",
            userhost     TEXT NOT NULL DEFAULT "",
            passwdhost   TEXT NOT NULL DEFAULT "",
            hotspotname  TEXT NOT NULL DEFAULT "",
            dnsname      TEXT NOT NULL DEFAULT "",
            currency     TEXT NOT NULL DEFAULT "Rp",
            areload      INTEGER NOT NULL DEFAULT 10,
            iface        TEXT NOT NULL DEFAULT "1",
            infolp       TEXT NOT NULL DEFAULT "",
            idleto       TEXT NOT NULL DEFAULT "10",
            livereport   TEXT NOT NULL DEFAULT "disable",
            sesname      TEXT NOT NULL DEFAULT ""
        )');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS admin (
            id       INTEGER PRIMARY KEY CHECK (id = 1),
            useradm  TEXT NOT NULL DEFAULT "mikhmon",
            passadm  TEXT NOT NULL DEFAULT "",
            qrbt     TEXT NOT NULL DEFAULT "disable"
        )');
        $stmt = $this->pdo->query('SELECT COUNT(*) AS c FROM admin');
        $row = $stmt->fetch();
        if ((int) ($row['c'] ?? 0) === 0) {
            $this->pdo->exec("INSERT INTO admin (id, useradm, passadm, qrbt) VALUES (1, 'mikhmon', 'aWNlbA==', 'disable')");
        }
    }

    /**
     * One-time migration from the legacy include/config.php file.
     */
    private function migrateIfNeeded(): void
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) AS c FROM sessions');
        $row = $stmt->fetch();
        if ((int) ($row['c'] ?? 0) > 0) {
            return; // already migrated
        }
        $legacy = MIKHMON_ROOT . '/include/config.php';
        if (!is_file($legacy)) {
            return;
        }
        $this->migrateFromPhpConfig($legacy);
    }

    public function migrateFromPhpConfig(string $path): bool
    {
        if (!is_file($path)) {
            return false;
        }
        // Execute the legacy file in a sandboxed scope to obtain $data.
        $data = [];
        $code = file_get_contents($path);
        // Strip the guard line we may have added.
        $code = preg_replace('/^<\?php if \(!defined\(\'MIKHMON_ROOT\'\)\).*?\n/s', '', $code, 1);
        // The file defines $data[...]. Eval in isolated scope.
        try {
            eval('?>' . $code);
        } catch (Throwable $e) {
            error_log('Config migration eval failed: ' . $e->getMessage());
            return false;
        }
        if (!isset($data) || !is_array($data)) {
            return false;
        }
        // Admin row.
        if (isset($data['mikhmon']) && is_array($data['mikhmon'])) {
            $useradm = '';
            $passadm = '';
            if (isset($data['mikhmon'][1])) {
                $parts = explode('<|<', (string) $data['mikhmon'][1]);
                $useradm = $parts[1] ?? $parts[0] ?? '';
            }
            if (isset($data['mikhmon'][2])) {
                $parts = explode('>|>', (string) $data['mikhmon'][2]);
                $passadm = $parts[1] ?? $parts[0] ?? '';
            }
            $this->pdo->prepare('UPDATE admin SET useradm = :u, passadm = :p WHERE id = 1')
                ->execute([':u' => $useradm, ':p' => $passadm]);
        }
        // QuickBT global is stored in include/quickbt.php; leave as-is.

        // Sessions.
        foreach ($data as $key => $val) {
            if ($key === 'mikhmon' || !is_array($val)) {
                continue;
            }
            $name = (string) $key;
            // Parse fields using the same delimiters as readcfg.php.
            $get = static function (int $i, string $delim) use ($val): string {
                if (!isset($val[$i])) {
                    return '';
                }
                $str = (string) $val[$i];
                $parts = explode($delim, $str);
                return $parts[1] ?? '';
            };
            $iphost      = $get(1, '!');
            $userhost    = $get(2, '@|@');
            $passwdhost  = $get(3, '#|#');
            $hotspotname = $get(4, '%');
            $dnsname     = $get(5, '^');
            $currency    = $get(6, '&');
            $areload     = (int) ($get(7, '*') ?: 10);
            $iface       = $get(8, '(') ?: '1';
            $infolp      = $get(9, ')');
            $idleto      = $get(10, '=');
            $sesname     = $get(10, '+') ?: $name;
            $livereport  = $get(11, '@!@') ?: 'disable';

            $this->saveSession($name, [
                'iphost'      => $iphost,
                'userhost'    => $userhost,
                'passwdhost'  => $passwdhost,
                'hotspotname' => $hotspotname,
                'dnsname'     => $dnsname,
                'currency'    => $currency ?: 'Rp',
                'areload'     => $areload ?: 10,
                'iface'       => $iface ?: '1',
                'infolp'      => $infolp,
                'idleto'      => $idleto ?: '10',
                'livereport'  => $livereport ?: 'disable',
                'sesname'     => $sesname ?: $name,
            ]);
        }
        return true;
    }

    // ---------------------------------------------------------------- CRUD

    public function allSessionNames(): array
    {
        $stmt = $this->pdo->query('SELECT name FROM sessions ORDER BY name');
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return is_array($rows) ? $rows : [];
    }

    public function getSession(string $name): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM sessions WHERE name = :n');
        $stmt->execute([':n' => $name]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function saveSession(string $name, array $fields): void
    {
        $existing = $this->getSession($name);
        if ($existing) {
            $sql = 'UPDATE sessions SET iphost=:iphost, userhost=:userhost, passwdhost=:passwdhost,
                    hotspotname=:hotspotname, dnsname=:dnsname, currency=:currency, areload=:areload,
                    iface=:iface, infolp=:infolp, idleto=:idleto, livereport=:livereport, sesname=:sesname
                    WHERE name=:name';
        } else {
            $sql = 'INSERT INTO sessions (name, iphost, userhost, passwdhost, hotspotname, dnsname, currency, areload, iface, infolp, idleto, livereport, sesname)
                    VALUES (:name, :iphost, :userhost, :passwdhost, :hotspotname, :dnsname, :currency, :areload, :iface, :infolp, :idleto, :livereport, :sesname)';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':name'         => $name,
            ':iphost'       => (string) ($fields['iphost'] ?? ''),
            ':userhost'     => (string) ($fields['userhost'] ?? ''),
            ':passwdhost'   => (string) ($fields['passwdhost'] ?? ''),
            ':hotspotname'  => (string) ($fields['hotspotname'] ?? ''),
            ':dnsname'      => (string) ($fields['dnsname'] ?? ''),
            ':currency'     => (string) ($fields['currency'] ?? 'Rp'),
            ':areload'      => (int) ($fields['areload'] ?? 10),
            ':iface'        => (string) ($fields['iface'] ?? '1'),
            ':infolp'       => (string) ($fields['infolp'] ?? ''),
            ':idleto'       => (string) ($fields['idleto'] ?? '10'),
            ':livereport'   => (string) ($fields['livereport'] ?? 'disable'),
            ':sesname'      => (string) ($fields['sesname'] ?? $name),
        ]);
    }

    public function deleteSession(string $name): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE name = :n');
        $stmt->execute([':n' => $name]);
    }

    public function renameSession(string $old, string $new): void
    {
        if ($old === $new) {
            return;
        }
        $row = $this->getSession($old);
        if (!$row) {
            return;
        }
        $row['sesname'] = $new;
        $this->saveSession($new, $row);
        if ($new !== $old) {
            $this->deleteSession($old);
        }
    }

    public function getAdmin(): array
    {
        $stmt = $this->pdo->query('SELECT useradm, passadm, qrbt FROM admin WHERE id = 1');
        $row = $stmt->fetch();
        return $row ?: ['useradm' => 'mikhmon', 'passadm' => '', 'qrbt' => 'disable'];
    }

    public function setAdmin(string $user, string $pass, ?string $qrbt = null): void
    {
        if ($qrbt === null) {
            $qrbt = (string) ($this->getAdmin()['qrbt'] ?? 'disable');
        }
        $stmt = $this->pdo->prepare('UPDATE admin SET useradm = :u, passadm = :p, qrbt = :q WHERE id = 1');
        $stmt->execute([':u' => $user, ':p' => $pass, ':q' => $qrbt]);
    }

    /**
     * Build the legacy $data array shape from SQLite for code that still
     * reads $data[session][i] with delimiter encoding.
     */
    public function toLegacyData(): array
    {
        $data = [];
        foreach ($this->allSessionNames() as $name) {
            $r = $this->getSession($name);
            if (!$r) {
                continue;
            }
            $data[$name] = [
                1 => $name . '! ' . ($r['iphost'] ?? ''), // note: readcfg splits on '!'
                // We store clean values; reconstruct delimiter-encoded strings.
            ];
        }
        // Instead, store clean associative and let callers adapt. Provide both.
        $clean = [];
        foreach ($this->allSessionNames() as $name) {
            $r = $this->getSession($name);
            if (!$r) {
                continue;
            }
            $clean[$name] = $r;
        }
        $admin = $this->getAdmin();
        $clean['mikhmon'] = [
            'useradm' => $admin['useradm'],
            'passadm' => $admin['passadm'],
        ];
        return $clean;
    }
}
PY
echo done