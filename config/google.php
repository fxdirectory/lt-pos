<?php
// LT POS Google Spreadsheet Configuration
// Version: 1.0

return [
    // Scopes required for Google Spreadsheet sync
    'scopes' => [
        \Google\Client::SPREADSHEETS
    ],
    
    // Path where credentials JSON is uploaded/stored
    'credentials_path' => dirname(__DIR__) . '/storage/uploads/google-service-account.json',
    
    // Fallback/Default Spreadsheet ID (normally retrieved from database settings)
    'default_spreadsheet_id' => '',
];
