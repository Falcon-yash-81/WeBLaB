<?php
declare(strict_types=1);
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
header('Location: student/receipt.php?id=' . $id);
exit;
