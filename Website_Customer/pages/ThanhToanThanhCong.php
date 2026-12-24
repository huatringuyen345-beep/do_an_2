<?php
header('Location: ThanhToanDemo.php?order=' . rawurlencode((string)($_GET['order'] ?? '')), true, 303);
exit;
?>
