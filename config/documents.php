<?php

return [
    'max_size_kb' => (int) env('DOCUMENTS_MAX_SIZE_KB', 10240),
    'antivirus_binary' => env('DOCUMENTS_ANTIVIRUS_BINARY'),
    'require_antivirus' => (bool) env('DOCUMENTS_REQUIRE_ANTIVIRUS', false),
    'allowed_mimes' => ['application/pdf', 'image/jpeg', 'image/png'],
];
