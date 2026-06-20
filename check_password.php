<?php
$hash = '$2y$12$eQ9powhKaUZOAbTbkYbKyubY0TGkgd86VGye7mQhpocl6IxGAoDxm';
var_dump(password_verify('password123', $hash));
?>