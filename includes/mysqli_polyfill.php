<?php

declare(strict_types=1);

if (function_exists('mysqli_connect')) {
    return;
}

final class MysqliResultPolyfill
{
    /** @var array<int, array<string, mixed>> */
    private array $rows;
    private int $idx = 0;

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }

    public function fetchAssoc(): ?array
    {
        if (!isset($this->rows[$this->idx])) {
            return null;
        }
        return $this->rows[$this->idx++];
    }
}

final class MysqliStmtPolyfill
{
    private MysqliConnectionPolyfill $conn;
    private string $sql;
    /** @var array<int, mixed> */
    private array $boundValues = [];
    /** @var array<int, array<string, mixed>>|null */
    private ?array $resultRows = null;

    public function __construct(MysqliConnectionPolyfill $conn, string $sql)
    {
        $this->conn = $conn;
        $this->sql = $sql;
    }

    /**
     * @param string $types
     * @param mixed ...$vars
     */
    public function bindParamValues(string $types, mixed &...$vars): bool
    {
        $this->boundValues = [];
        foreach ($vars as &$v) {
            $this->boundValues[] = $v;
        }
        return true;
    }

    public function execute(): bool
    {
        try {
            $stmt = $this->conn->pdo()->prepare($this->sql);
            if ($stmt === false) {
                $this->conn->setLastError('Failed to prepare statement.');
                return false;
            }
            $ok = $stmt->execute($this->boundValues);
            if (!$ok) {
                $this->conn->setLastError('Statement execution failed.');
                return false;
            }

            $isSelect = preg_match('/^\s*(SELECT|SHOW|DESCRIBE|EXPLAIN)\b/i', $this->sql) === 1;
            if ($isSelect) {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $this->resultRows = is_array($rows) ? $rows : [];
            } else {
                $this->resultRows = null;
            }

            return true;
        } catch (Throwable $e) {
            $this->conn->setLastError($e->getMessage());
            return false;
        }
    }

    public function getResult(): MysqliResultPolyfill|false
    {
        if ($this->resultRows === null) {
            return false;
        }
        return new MysqliResultPolyfill($this->resultRows);
    }

    public function close(): bool
    {
        return true;
    }
}

final class MysqliConnectionPolyfill
{
    private PDO $pdo;
    private string $lastError = '';
    private string $connectError = '';

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function setLastError(string $message): void
    {
        $this->lastError = $message;
    }

    public function error(): string
    {
        return $this->lastError;
    }

    public function setConnectError(string $message): void
    {
        $this->connectError = $message;
    }

    public function connectError(): string
    {
        return $this->connectError;
    }

    public function prepare(string $sql): MysqliStmtPolyfill|false
    {
        return new MysqliStmtPolyfill($this, $sql);
    }
}

/** @var string */
$GLOBALS['_mysqli_polyfill_connect_error'] = '';

function mysqli_connect(string $host, string $username, string $password, string $database): MysqliConnectionPolyfill|false
{
    try {
        $dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => true,
        ]);
        $conn = new MysqliConnectionPolyfill($pdo);
        $GLOBALS['_mysqli_polyfill_connect_error'] = '';
        return $conn;
    } catch (Throwable $e) {
        $GLOBALS['_mysqli_polyfill_connect_error'] = $e->getMessage();
        return false;
    }
}

function mysqli_connect_error(): string
{
    return (string) ($GLOBALS['_mysqli_polyfill_connect_error'] ?? 'Unknown connection error');
}

function mysqli_set_charset(MysqliConnectionPolyfill $conn, string $charset): bool
{
    try {
        $safe = preg_replace('/[^a-zA-Z0-9_]/', '', $charset) ?: 'utf8mb4';
        $conn->pdo()->exec("SET NAMES {$safe}");
        return true;
    } catch (Throwable $e) {
        $conn->setLastError($e->getMessage());
        return false;
    }
}

function mysqli_get_server_info(MysqliConnectionPolyfill $conn): string
{
    try {
        $v = $conn->pdo()->getAttribute(PDO::ATTR_SERVER_VERSION);
        return (string) $v;
    } catch (Throwable) {
        return '';
    }
}

function mysqli_query(MysqliConnectionPolyfill $conn, string $sql): MysqliResultPolyfill|bool
{
    try {
        $stmt = $conn->pdo()->query($sql);
        if ($stmt === false) {
            $conn->setLastError('Query failed.');
            return false;
        }
        $isSelect = preg_match('/^\s*(SELECT|SHOW|DESCRIBE|EXPLAIN)\b/i', $sql) === 1;
        if (!$isSelect) {
            return true;
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return new MysqliResultPolyfill(is_array($rows) ? $rows : []);
    } catch (Throwable $e) {
        $conn->setLastError($e->getMessage());
        return false;
    }
}

function mysqli_error(MysqliConnectionPolyfill $conn): string
{
    return $conn->error();
}

function mysqli_fetch_assoc(MysqliResultPolyfill $result): ?array
{
    return $result->fetchAssoc();
}

function mysqli_prepare(MysqliConnectionPolyfill $conn, string $sql): MysqliStmtPolyfill|false
{
    return $conn->prepare($sql);
}

function mysqli_stmt_bind_param(MysqliStmtPolyfill $stmt, string $types, mixed &...$vars): bool
{
    return $stmt->bindParamValues($types, ...$vars);
}

function mysqli_stmt_execute(MysqliStmtPolyfill $stmt): bool
{
    return $stmt->execute();
}

function mysqli_stmt_get_result(MysqliStmtPolyfill $stmt): MysqliResultPolyfill|false
{
    return $stmt->getResult();
}

function mysqli_stmt_close(MysqliStmtPolyfill $stmt): bool
{
    return $stmt->close();
}
