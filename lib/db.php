<?php

require_once __DIR__ . '/../config.php';

function q(string $sql, array $params = []): PDOStatement
{
    $st = pdo()->prepare($sql);
    $st->execute($params);
    return $st;
}

function all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function scalar(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v;
}

function insert(string $table, array $row): int
{
    $cols = array_keys($row);
    $sql = sprintf(
        'INSERT INTO %s (%s) VALUES (%s)',
        $table,
        implode(', ', $cols),
        implode(', ', array_map(fn($c) => ':' . $c, $cols))
    );
    q($sql, $row);
    return (int) pdo()->lastInsertId();
}

function update_row(string $table, int $id, array $row): void
{
    $sets = implode(', ', array_map(fn($c) => "$c = :$c", array_keys($row)));
    $row['id'] = $id;
    q("UPDATE $table SET $sets WHERE id = :id", $row);
}

function delete_row(string $table, int $id): void
{
    q("DELETE FROM $table WHERE id = :id", ['id' => $id]);
}

function table_exists(string $table): bool
{
    try {
        q("SELECT 1 FROM $table LIMIT 1");
        return true;
    } catch (Throwable $e) {
        return false;
    }
}
