<?php

function table_names(PDO $db): array
{
    return $db->query(
        'SELECT TABLE_NAME FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME'
    )->fetchAll(PDO::FETCH_COLUMN);
}

function table_columns(PDO $db, string $table): array
{
    $statement = $db->prepare(
        'SELECT COLUMN_NAME AS name, COLUMN_TYPE AS type, IS_NULLABLE AS nullable,
                COLUMN_KEY AS keytype, COLUMN_DEFAULT AS defaultvalue, EXTRA AS extra, COLUMN_COMMENT AS comment
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION'
    );
    $statement->execute([$table]);
    return $statement->fetchAll();
}
