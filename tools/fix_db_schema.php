<?php
// tools/fix_db_schema.php
// Simple migration helper: adds `title` and `data` columns to `resumes` if missing.
// Run in browser or CLI (php tools/fix_db_schema.php).

require_once __DIR__ . '/../config/db.php';

try {
    $dbName = 'resume_builder';
    // Check for `title` column
    $checkStmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'resumes' AND COLUMN_NAME IN ('title','data')");
    $checkStmt->execute([$dbName]);
    $found = $checkStmt->fetchAll(PDO::FETCH_COLUMN, 0);
    $hasTitle = in_array('title', $found);
    $hasData = in_array('data', $found);

    $actions = [];
    if (!$hasTitle) {
        $actions[] = "ALTER TABLE `resumes` ADD COLUMN `title` VARCHAR(255) NOT NULL DEFAULT 'Untitled' AFTER `user_id'`";
    }
    if (!$hasData) {
        $actions[] = "ALTER TABLE `resumes` ADD COLUMN `data` LONGTEXT NULL AFTER `title'`";
    }

    echo "<pre>Migration check for table `resumes` in database: {$dbName}\n\n";
    if (empty($actions)) {
        echo "No changes required. Columns 'title' and 'data' already exist.\n";
        echo "Done.</pre>";
        exit;
    }

    echo "Will execute the following actions:\n";
    foreach ($actions as $a) echo " - $a\n";

    echo "\nExecuting...\n";
    foreach ($actions as $a) {
        // Tweak SQL syntax for MySQL compatibility (fix stray quotes produced in template)
        $sql = str_replace("`user_id'`", "`user_id`", $a);
        $sql = str_replace("`title'`", "`title`", $sql);
        $pdo->exec($sql);
        echo "Executed: $sql\n";
    }

    echo "\nMigration complete.\n</pre>";
} catch (Exception $e) {
    echo "<pre>Migration failed: " . htmlspecialchars($e->getMessage()) . "</pre>";
    exit(1);
}
