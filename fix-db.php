<?php
require_once 'config/database.php';
try {
    $pdo->exec("ALTER TABLE orders MODIFY COLUMN user_id int(11) NULL DEFAULT NULL");
    echo "Success!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
unlink(__FILE__);
?>
