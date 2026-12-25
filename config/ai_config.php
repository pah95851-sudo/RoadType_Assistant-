<?php
/**
 * AI & Roadside Assistance Chatbot Configuration
 * 
 * Safely loads environment variables or configuration settings for OpenAI,
 * Google Maps, and Roadside Assistance defaults.
 */

// Function to safely read .env file if available
function load_roadside_env($filePath = null) {
    if ($filePath === null) {
        $filePath = __DIR__ . '/../.env';
    }
    if (!file_exists($filePath)) {
        return;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (strpos($line, '=') !== false) {
            list($key, $val) = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val);
            // Remove wrapping quotes if present
            $val = trim($val, "\"'");
            if (!isset($_SERVER[$key]) && !isset($_ENV[$key])) {
                putenv("{$key}={$val}");
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
            }
        }
    }
}

// Load .env automatically
load_roadside_env();

function get_roadside_config($key, $default = '') {
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return $_SERVER[$key];
    }
    return $default;
}

// Configuration Constants
if (!defined('OPENAI_API_KEY')) {
    define('OPENAI_API_KEY', get_roadside_config('OPENAI_API_KEY', ''));
}

if (!defined('OPENAI_MODEL')) {
    define('OPENAI_MODEL', get_roadside_config('OPENAI_MODEL', 'gpt-4o-mini'));
}

if (!defined('GOOGLE_MAPS_SERVER_KEY')) {
    define('GOOGLE_MAPS_SERVER_KEY', get_roadside_config('GOOGLE_MAPS_API_KEY', 'AIzaSyD_lJXf2JbpesIrrImv_RqNTuMu9xS06VI'));
}

// Standard National Emergency Helplines (India)
$EMERGENCY_CONTACTS = [
    'national'   => ['number' => '112', 'label' => 'National Emergency Helpline (Police / Fire / Medical)'],
    'ambulance'  => ['number' => '108', 'label' => 'Ambulance & Emergency Medical Service'],
    'police'     => ['number' => '100', 'label' => 'Police Helpline'],
    'traffic'    => ['number' => '1095', 'label' => 'Traffic Police Helpline'],
    'fire'       => ['number' => '101', 'label' => 'Fire Brigade'],
    'highway'    => ['number' => '1033', 'label' => 'National Highway Emergency Helpline (NHAI)'],
    'towing_247' => ['number' => '1800-103-7494', 'label' => '24x7 Roadside Assistance & Towing Helpline']
];
