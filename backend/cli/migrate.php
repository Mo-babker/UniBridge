<?php
// Run with CLI PHP, never through the web server.
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../config/veritabani.php';

function runSql(PDO $pdo,string $sql): void {
    // This project's migration files are simple DDL without procedures, quoted semicolons, or DELIMITER.
    $sql=preg_replace('/^\s*--[^\r\n]*$/m','',$sql);
    foreach (explode(';',$sql) as $statement) if (trim($statement)!=='') $pdo->exec(trim($statement));
}

try {
    $pdo=baglan();
    $q=$pdo->prepare('SELECT GET_LOCK(?,15)');$lock='unibridge_migration_'.substr(hash('sha256',DB_NAME),0,32);
    $q->execute([$lock]);
    if ((int)$q->fetchColumn()!==1) throw new RuntimeException('Could not acquire migration lock.');
    try {
        $tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $legacy=['kullanicilar','oturumlar','universiteler','fakulteler','bolumler','kurslar','ders_aciklamalari','kaynaklar','kaynak_oylari','yorumlar','site_ayarlari'];
        $missing=array_diff($legacy,$tables);
        if (count($missing)===count($legacy) && count($tables)===0) {
            // Install original schema only (no sample admin, users, courses, or fake statistics).
            $original=file_get_contents(__DIR__.'/../database.sql');
            $parts=explode('-- BAŞLANGIÇ VERİLERİ',$original,2);
            if (count($parts)!==2) throw new RuntimeException('Original schema marker not found.');
            $schema=preg_replace('/CREATE DATABASE IF NOT EXISTS[^;]+;|USE muhendislik_platform\s*;/i','',$parts[0]);
            runSql($pdo,$schema);
            echo "Installed legacy schema without sample data.\n";
        } elseif ($missing) {
            throw new RuntimeException('Partial or incompatible database. Missing: '.implode(', ',$missing).'. Restore/repair from backup before continuing.');
        }
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) PRIMARY KEY,checksum CHAR(64) NOT NULL,
            applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $files=glob(__DIR__.'/../migrations/*.sql');sort($files);
        foreach ($files as $file) {
            $version=basename($file);$hash=hash_file('sha256',$file);
            $s=$pdo->prepare('SELECT checksum FROM schema_migrations WHERE version=?');$s->execute([$version]);$old=$s->fetchColumn();
            if ($old!==false) {
                if (!hash_equals($old,$hash)) throw new RuntimeException("Migration checksum changed: $version");
                echo "Already applied: $version\n";continue;
            }
            runSql($pdo,file_get_contents($file));
            $pdo->prepare('INSERT INTO schema_migrations(version,checksum) VALUES(?,?)')->execute([$version,$hash]);
            echo "Applied: $version\n";
        }
        echo "Migration complete.\n";
    } finally {
        $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
    }
} catch (Throwable $e) {
    fwrite(STDERR,'Migration failed: '.$e->getMessage()."\nRestore from verified backup if needed; MySQL DDL may commit independently.\n");
    exit(1);
}
