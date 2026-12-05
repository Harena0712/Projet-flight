<?php
/**
 * Runner de migrations / seeds pour Flight + SQLite.
 * Usage : php migrate.php [migrate|rollback|fresh|refresh|seed [NomSeeder]]
 */

$base   = __DIR__ . '/app/database';
$dbFile = $base . '/database.sqlite';

// Charge les classes de base sans dépendre de Composer
require_once $base . '/Migration.php';
require_once $base . '/Seeder.php';

$db = new PDO('sqlite:' . $dbFile);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

$db->exec("
    CREATE TABLE IF NOT EXISTS migrations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        migration TEXT NOT NULL UNIQUE,
        batch INTEGER NOT NULL
    )
");

function migrationFiles(string $base): array
{
    $files = glob($base . '/migrations/*.php');
    sort($files);
    return $files;
}

function migrationClass(string $key): string
{
    // 001_CreateUtilisateurs -> App\Database\Migrations\CreateUtilisateurs
    return 'App\\Database\\Migrations\\' . preg_replace('/^\d+_/', '', $key);
}

function runMigrate(PDO $db, string $base): void
{
    $done  = $db->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
    $batch = (int) $db->query('SELECT COALESCE(MAX(batch), 0) FROM migrations')->fetchColumn() + 1;
    $count = 0;
    foreach (migrationFiles($base) as $file) {
        $key = basename($file, '.php');
        if (in_array($key, $done, true)) continue;
        require_once $file;
        $class = migrationClass($key);
        (new $class($db))->up();
        $db->prepare('INSERT INTO migrations (migration, batch) VALUES (?, ?)')->execute([$key, $batch]);
        echo "Migré : $key\n";
        $count++;
    }
    if ($count === 0) echo "Rien à migrer.\n";
}

function runFresh(PDO $db): void
{
    $db->exec('PRAGMA foreign_keys = OFF');
    $tables = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")
                 ->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) $db->exec("DROP TABLE IF EXISTS \"$t\"");
    $db->exec('PRAGMA foreign_keys = ON');
    // Recrée la table de suivi, supprimée avec le reste
    $db->exec("
        CREATE TABLE IF NOT EXISTS migrations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            migration TEXT NOT NULL UNIQUE,
            batch INTEGER NOT NULL
        )
    ");
    echo "Base vidée.\n";
}

function runSeed(PDO $db, string $base, string $name): void
{
    $file = "$base/seeds/$name.php";
    if (!is_file($file)) {
        fwrite(STDERR, "Seeder introuvable : $name\n");
        exit(1);
    }
    require_once $file;
    $class = "App\\Database\\Seeds\\$name";
    (new $class($db))->run();
    echo "Seed exécuté : $name\n";
}

$command = $argv[1] ?? 'help';

switch ($command) {
    case 'migrate':
        runMigrate($db, $base);
        break;

    case 'rollback':
        $batch = (int) $db->query('SELECT COALESCE(MAX(batch), 0) FROM migrations')->fetchColumn();
        $stmt  = $db->prepare('SELECT migration FROM migrations WHERE batch = ? ORDER BY id DESC');
        $stmt->execute([$batch]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $key) {
            require_once "$base/migrations/$key.php";
            $class = migrationClass($key);
            (new $class($db))->down();
            $db->prepare('DELETE FROM migrations WHERE migration = ?')->execute([$key]);
            echo "Annulé : $key\n";
        }
        break;

    case 'fresh':
        runFresh($db);
        break;

    case 'refresh': // fresh + migrate + seed
        runFresh($db);
        runMigrate($db, $base);
        runSeed($db, $base, $argv[2] ?? 'DemoSeeder');
        break;

    case 'seed':
        runSeed($db, $base, $argv[2] ?? 'DemoSeeder');
        break;

    default:
        echo "Usage : php migrate.php [migrate|rollback|fresh|refresh|seed [NomSeeder]]\n";
}
