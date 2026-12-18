<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_admin();

// Policy: Student attendance marking is exclusively owned by Teachers. Admin Head has read-only visibility.
json_response(
    false,
    'Attendance marking is restricted to assigned faculty in the Teacher Portal. Admin Head has read-only oversight.',
    [],
    403
);
