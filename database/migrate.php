<?php
require_once __DIR__ . '/../config/database.php';

$sql = file_get_contents(__DIR__ . '/chatbot_tables.sql');
if ($conn->multi_query($sql)) {
    do {
        if ($res = $conn->store_result()) {
            $res->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    echo "SUCCESS: chatbot_messages table migrated successfully!" . PHP_EOL;
} else {
    echo "ERROR: " . $conn->error . PHP_EOL;
}
