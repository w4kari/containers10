<?php

class Database
{
    private PDO $pdo;

    public function __construct(string $path)
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $this->pdo = new PDO("sqlite:" . $path);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $this->initialize();
    }

    private function initialize(): void
    {
        $sql = "
            CREATE TABLE IF NOT EXISTS page (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                content TEXT NOT NULL
            )
        ";
        $this->Execute($sql);

        if ($this->Count("page") === 0) {
            $this->Create("page", [
                "title" => "Главная страница",
                "content" => "Это тестовая страница, загруженная из SQLite базы данных."
            ]);
        }
    }

    public function Execute(string $sql): bool
    {
        return $this->pdo->exec($sql) !== false;
    }

    public function Fetch(string $sql): array
    {
        $stmt = $this->pdo->query($sql);
        $result = $stmt->fetch();

        return $result ?: [];
    }

    public function Create(string $table, array $data): int
    {
        $fields = array_keys($data);
        $placeholders = array_map(fn($field) => ":" . $field, $fields);

        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $table,
            implode(", ", $fields),
            implode(", ", $placeholders)
        );

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($data);

        return (int)$this->pdo->lastInsertId();
    }

    public function Read(string $table, int $id): array
    {
        $sql = sprintf("SELECT * FROM %s WHERE id = :id", $table);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(["id" => $id]);

        $result = $stmt->fetch();

        return $result ?: [];
    }

    public function Update(string $table, int $id, array $data): bool
    {
        $setParts = [];
        foreach ($data as $field => $value) {
            $setParts[] = $field . " = :" . $field;
        }

        $sql = sprintf(
            "UPDATE %s SET %s WHERE id = :id",
            $table,
            implode(", ", $setParts)
        );

        $data["id"] = $id;

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }

    public function Delete(string $table, int $id): bool
    {
        $sql = sprintf("DELETE FROM %s WHERE id = :id", $table);
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute(["id" => $id]);
    }

    public function Count(string $table): int
    {
        $sql = sprintf("SELECT COUNT(*) as count FROM %s", $table);
        $result = $this->Fetch($sql);

        return (int)($result["count"] ?? 0);
    }
}