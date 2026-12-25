<?php
/**
 * AI Roadside Assistance Chatbot Controller
 * 
 * Handles:
 * - OpenAI Function / Tool Calling API
 * - Real Backend Tool Execution for nearby emergency & roadside services
 * - Graceful Local Intent Engine (fallback when OpenAI key is absent/unavailable)
 * - Emergency Safety Protocols (112, 108, 100, NHAI 1033)
 * - Session & Database Logging with prepared statements
 */

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/ai_config.php';
require_once __DIR__ . '/api_nearby.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed. Use POST.']);
    exit;
}

// Session & User identifier
$sessionId = session_id();
if (empty($sessionId)) {
    $sessionId = 'anon_' . bin2hex(random_bytes(16));
}
$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;

// Parse incoming JSON or POST data
$rawInput = file_get_contents('php://input');
$inputData = [];
if (!empty($rawInput)) {
    $inputData = json_decode($rawInput, true) ?: [];
}
if (empty($inputData)) {
    $inputData = $_POST;
}

$userMessage     = trim($inputData['message'] ?? '');
$latitude        = isset($inputData['latitude']) && is_numeric($inputData['latitude']) ? floatval($inputData['latitude']) : null;
$longitude       = isset($inputData['longitude']) && is_numeric($inputData['longitude']) ? floatval($inputData['longitude']) : null;
$locationGranted = !empty($inputData['location_granted']);
$conversationHistory = is_array($inputData['history'] ?? null) ? $inputData['history'] : [];

// Basic Rate Limiting (Session-based)
if (!isset($_SESSION['chat_rate_ts'])) {
    $_SESSION['chat_rate_ts'] = [];
}
$now = time();
$_SESSION['chat_rate_ts'] = array_filter($_SESSION['chat_rate_ts'], function ($t) use ($now) {
    return ($now - $t) < 60;
});
if (count($_SESSION['chat_rate_ts']) > 35) {
    http_response_code(429);
    echo json_encode([
        'status'  => 'error',
        'reply'   => 'You are sending messages too quickly. Please pause for a few seconds.',
        'action'  => null,
        'places'  => []
    ]);
    exit;
}
$_SESSION['chat_rate_ts'][] = $now;

// Validation
if ($userMessage === '') {
    echo json_encode([
        'status'  => 'error',
        'reply'   => 'Please enter a message to begin.',
        'action'  => null,
        'places'  => []
    ]);
    exit;
}
if (mb_strlen($userMessage) > 1000) {
    $userMessage = mb_substr($userMessage, 0, 1000);
}

// Database Logger Helper
function logChatMessage($conn, $userId, $sessionId, $sender, $message, $actionType = null, $actionData = null) {
    try {
        if ($conn && !$conn->connect_error) {
            $stmt = $conn->prepare("INSERT INTO chatbot_messages (user_id, session_id, sender, message, action_type, action_data) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                $actionJson = $actionData ? json_encode($actionData, JSON_UNESCAPED_UNICODE) : null;
                $stmt->bind_param("isssss", $userId, $sessionId, $sender, $message, $actionType, $actionJson);
                $stmt->execute();
                $stmt->close();
            }
        }
    } catch (\Throwable $e) {
        // Silently continue if database logging fails to prevent breaking chat
    }
}

// Log incoming user message
logChatMessage($conn, $userId, $sessionId, 'user', $userMessage);

// Emergency Heuristic Check
function detectEmergencySituation($text) {
    $emergencyPattern = '/\b(accident|injured|injury|bleeding|blood|unconscious|fire|burning|heart\s*attack|chest\s*pain|dying|crash|collision|hit\s*and\s*run|life\s*threat|attacked|robbery|help\s*me\s*quick|critical)\b/i';
    return preg_match($emergencyPattern, $text) === 1;
}

$isEmergency = detectEmergencySituation($userMessage);

// Function Tools Definition for OpenAI
$aiTools = [
    [
        'type' => 'function',
        'function' => [
            'name' => 'find_nearby_hospital',
            'description' => 'Find the nearest verified hospitals, clinics, or trauma centers using the user\'s current GPS location.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'reason' => ['type' => 'string', 'description' => 'Reason or medical condition, e.g. accident, injury, fever'],
                    'radius_km' => ['type' => 'number', 'description' => 'Search radius in kilometers, default 25']
                ]
            ]
        ]
    ],
    [
        'type' => 'function',
        'function' => [
            'name' => 'find_nearby_petrol_pump',
            'description' => 'Find the nearest petrol pumps, fuel stations, or CNG stations.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'fuel_type' => ['type' => 'string', 'enum' => ['petrol', 'diesel', 'cng', 'any'], 'description' => 'Type of fuel needed'],
                    'radius_km' => ['type' => 'number', 'description' => 'Search radius in kilometers, default 25']
                ]
            ]
        ]
    ],
    [
        'type' => 'function',
        'function' => [
            'name' => 'find_nearby_police_station',
            'description' => 'Find the nearest police stations, chowkis, or highway patrol posts.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'emergency_type' => ['type' => 'string', 'description' => 'Crime, accident report, safety escort, or lost item'],
                    'radius_km' => ['type' => 'number', 'description' => 'Search radius in kilometers, default 25']
                ]
            ]
        ]
    ],
    [
        'type' => 'function',
        'function' => [
            'name' => 'find_nearby_mechanic',
            'description' => 'Find nearby automobile mechanics, garages, or repair workshops for bikes, cars, or scooters.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'vehicle_type' => ['type' => 'string', 'enum' => ['bike', 'car', 'scooter', 'heavy', 'general'], 'description' => 'Type of vehicle'],
                    'issue' => ['type' => 'string', 'description' => 'Mechanical fault, e.g. engine breakdown, chain issue, battery dead, clutch failure'],
                    'radius_km' => ['type' => 'number', 'description' => 'Search radius in kilometers, default 25']
                ]
            ]
        ]
    ],
    [
        'type' => 'function',
        'function' => [
            'name' => 'find_tyre_repair',
            'description' => 'Find nearby tyre puncture repair shops, tube vulcanizers, or wheel repair centers.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'vehicle_type' => ['type' => 'string', 'description' => 'Car, bike, or truck tyre'],
                    'radius_km' => ['type' => 'number', 'description' => 'Search radius in kilometers, default 25']
                ]
            ]
        ]
    ],
    [
        'type' => 'function',
        'function' => [
            'name' => 'find_towing_service',
            'description' => 'Find nearby 24x7 vehicle towing services, recovery cranes, or flatbed tow trucks.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'vehicle_type' => ['type' => 'string', 'description' => 'Type of vehicle needing towing'],
                    'breakdown_reason' => ['type' => 'string', 'description' => 'Engine dead, accident recovery, ditch recovery'],
                    'radius_km' => ['type' => 'number', 'description' => 'Search radius in kilometers, default 35']
                ]
            ]
        ]
    ],
    [
        'type' => 'function',
        'function' => [
            'name' => 'get_directions',
            'description' => 'Request navigation route and driving directions to a destination.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'destination_name' => ['type' => 'string', 'description' => 'Name of the destination'],
                    'dest_lat' => ['type' => 'number', 'description' => 'Destination latitude'],
                    'dest_lng' => ['type' => 'number', 'description' => 'Destination longitude']
                ],
                'required' => ['destination_name', 'dest_lat', 'dest_lng']
            ]
        ]
    ]
];

// Helper to execute backend tool
function executeBackendTool($toolName, $arguments, $lat, $lng, $locationGranted) {
    if (!$locationGranted || $lat === null || $lng === null) {
        return [
            'success' => false,
            'action'  => $toolName,
            'message' => 'Location permission has not been granted by the user yet. Please ask the user to click the "Share My Location" button.',
            'places'  => []
        ];
    }

    $radius = isset($arguments['radius_km']) ? floatval($arguments['radius_km']) : 25;

    switch ($toolName) {
        case 'find_nearby_hospital':
            $places = searchNearbyRoadsideServices('hospital', $lat, $lng, $radius);
            return [
                'success' => true,
                'action'  => 'find_nearby_hospital',
                'type'    => 'hospital',
                'count'   => count($places),
                'places'  => $places
            ];

        case 'find_nearby_petrol_pump':
            $places = searchNearbyRoadsideServices('gas_station', $lat, $lng, $radius);
            return [
                'success' => true,
                'action'  => 'find_nearby_petrol_pump',
                'type'    => 'gas_station',
                'count'   => count($places),
                'places'  => $places
            ];

        case 'find_nearby_police_station':
            $places = searchNearbyRoadsideServices('police', $lat, $lng, $radius);
            return [
                'success' => true,
                'action'  => 'find_nearby_police_station',
                'type'    => 'police',
                'count'   => count($places),
                'places'  => $places
            ];

        case 'find_nearby_mechanic':
            $places = searchNearbyRoadsideServices('mechanic', $lat, $lng, $radius);
            return [
                'success' => true,
                'action'  => 'find_nearby_mechanic',
                'type'    => 'mechanic',
                'count'   => count($places),
                'places'  => $places
            ];

        case 'find_tyre_repair':
            $places = searchNearbyRoadsideServices('tyre_repair', $lat, $lng, $radius);
            return [
                'success' => true,
                'action'  => 'find_tyre_repair',
                'type'    => 'tyre_repair',
                'count'   => count($places),
                'places'  => $places
            ];

        case 'find_towing_service':
            $places = searchNearbyRoadsideServices('towing', $lat, $lng, $radius);
            return [
                'success' => true,
                'action'  => 'find_towing_service',
                'type'    => 'towing',
                'count'   => count($places),
                'places'  => $places
            ];

        case 'get_directions':
            $destName = $arguments['destination_name'] ?? 'Selected Destination';
            $destLat  = floatval($arguments['dest_lat'] ?? $lat);
            $destLng  = floatval($arguments['dest_lng'] ?? $lng);
            $distKm   = getHaversineKm($lat, $lng, $destLat, $destLng);
            return [
                'success' => true,
                'action'  => 'get_directions',
                'destination' => [
                    'name'       => $destName,
                    'lat'        => $destLat,
                    'lng'        => $destLng,
                    'distanceKm' => round($distKm, 2)
                ]
            ];

        default:
            return ['success' => false, 'message' => 'Unknown tool'];
    }
}

// Local Fallback Rule-Based Engine (Guarantees full functionality even when OpenAI API key is unset or unavailable)
function executeLocalIntentEngine($userMessage, $lat, $lng, $locationGranted, $isEmergency, $EMERGENCY_CONTACTS) {
    $msg = mb_strtolower($userMessage);

    // 1. Emergency situation
    if ($isEmergency) {
        $places = [];
        if ($locationGranted && $lat !== null && $lng !== null) {
            $places = searchNearbyRoadsideServices('hospital', $lat, $lng, 25);
        }
        $reply = "🚨 **EMERGENCY ASSISTANCE ALERT**\n\n" .
                 "1. Please **stay calm** and ensure your immediate personal safety. Move to a safe roadside location away from traffic if possible.\n" .
                 "2. Call National Emergency Helpline immediately: **112** or Ambulance: **108**.\n" .
                 "3. Police Helpline: **100** | Fire Helpline: **101**.\n\n";

        if ($locationGranted && count($places) > 0) {
            $reply .= "I have located the nearest emergency hospitals and trauma centers below based on your live location. You can tap any card to view directions or call them directly.";
        } elseif (!$locationGranted) {
            $reply .= "⚠️ Please click the **'Share My Location'** button so I can locate the nearest trauma hospitals right next to you.";
        }

        return [
            'status'     => 'success',
            'reply'      => $reply,
            'action'     => 'find_nearby_hospital',
            'places'     => $places,
            'emergency'  => true,
            'helplines'  => $EMERGENCY_CONTACTS
        ];
    }

    // 2. Hospital / Medical
    if (preg_match('/(hospital|doctor|clinic|medical|ambulance|dawa|davakhana|chikitsa|trauma)/i', $msg)) {
        if (!$locationGranted || $lat === null || $lng === null) {
            return [
                'status'  => 'success',
                'reply'   => "I would be happy to find the nearest hospitals for you. Please click the **'Share My Location'** button above so I can search around your exact coordinates.",
                'action'  => 'request_location',
                'places'  => []
            ];
        }
        $places = searchNearbyRoadsideServices('hospital', $lat, $lng, 25);
        $top = !empty($places[0]) ? $places[0]['name'] . " (" . $places[0]['distanceKm'] . " km away)" : "";
        $reply = "Here are the closest verified hospitals and medical facilities near your live location. " .
                 ($top ? "The closest is **{$top}**. " : "") .
                 "Tap any card to view directions or call them.";
        return [
            'status' => 'success',
            'reply'  => $reply,
            'action' => 'find_nearby_hospital',
            'places' => $places
        ];
    }

    // 3. Petrol Pump / Fuel / Gas / CNG
    if (preg_match('/(petrol|diesel|fuel|gas\s*station|cng|petrol\s*pump|tank\s*empty|out\s*of\s*fuel)/i', $msg)) {
        if (!$locationGranted || $lat === null || $lng === null) {
            return [
                'status'  => 'success',
                'reply'   => "To find the closest petrol pump or fuel station, please grant location access by clicking the **'Share My Location'** button.",
                'action'  => 'request_location',
                'places'  => []
            ];
        }
        $places = searchNearbyRoadsideServices('gas_station', $lat, $lng, 25);
        $top = !empty($places[0]) ? $places[0]['name'] . " (" . $places[0]['distanceKm'] . " km away)" : "";
        $reply = "I found the nearest petrol pumps and fuel stations for you. " .
                 ($top ? "The closest is **{$top}**. " : "") .
                 "You can select any station on the map or tap for driving directions.";
        return [
            'status' => 'success',
            'reply'  => $reply,
            'action' => 'find_nearby_petrol_pump',
            'places' => $places
        ];
    }

    // 4. Police Station / Assistance
    if (preg_match('/(police|thana|chowki|cop|security|fir|rob|theft|harass|safety)/i', $msg)) {
        if (!$locationGranted || $lat === null || $lng === null) {
            return [
                'status'  => 'success',
                'reply'   => "Please share your location using the **'Share My Location'** button so I can locate the nearest police stations and outposts.",
                'action'  => 'request_location',
                'places'  => []
            ];
        }
        $places = searchNearbyRoadsideServices('police', $lat, $lng, 25);
        $reply = "Here are the closest police stations and chowkis near you. For immediate emergencies, you can also dial **112** (National Emergency Helpline).";
        return [
            'status' => 'success',
            'reply'  => $reply,
            'action' => 'find_nearby_police_station',
            'places' => $places
        ];
    }

    // 5. Flat Tyre / Puncture
    if (preg_match('/(flat\s*tyre|flat\s*tire|puncture|panchar|tire|tyre|wheel|air\s*pressure)/i', $msg)) {
        if (!$locationGranted || $lat === null || $lng === null) {
            return [
                'status'  => 'success',
                'reply'   => "Having a flat tyre can be frustrating! Please click the **'Share My Location'** button so I can find the nearest puncture repair shops for you.",
                'action'  => 'request_location',
                'places'  => []
            ];
        }
        $places = searchNearbyRoadsideServices('tyre_repair', $lat, $lng, 25);
        $top = !empty($places[0]) ? $places[0]['name'] . " (" . $places[0]['distanceKm'] . " km away)" : "";
        $reply = "Don't worry! Here are the closest tyre puncture and repair shops near you. " .
                 ($top ? "The closest is **{$top}**. " : "") .
                 "Tip: Park safely on the road shoulder, turn on your hazard lights, and avoid driving on a completely flat rim.";
        return [
            'status' => 'success',
            'reply'  => $reply,
            'action' => 'find_tyre_repair',
            'places' => $places
        ];
    }

    // 6. Mechanic / Garage / Breakdown
    if (preg_match('/(mechanic|garage|breakdown|broke\s*down|broken|repair|service|engine|start\s*nhi|battery|clutch|bike|car\s*problem)/i', $msg)) {
        if (!$locationGranted || $lat === null || $lng === null) {
            return [
                'status'  => 'success',
                'reply'   => "I can locate nearby mechanics and auto repair garages for you. Please click the **'Share My Location'** button above to get started.",
                'action'  => 'request_location',
                'places'  => []
            ];
        }
        $places = searchNearbyRoadsideServices('mechanic', $lat, $lng, 25);
        $top = !empty($places[0]) ? $places[0]['name'] . " (" . $places[0]['distanceKm'] . " km away)" : "";
        $reply = "I have found the closest automobile mechanics and repair garages near you. " .
                 ($top ? "Nearest: **{$top}**. " : "") .
                 "You can call them directly from the card to check if mobile doorstep/roadside repair is available.";
        return [
            'status' => 'success',
            'reply'  => $reply,
            'action' => 'find_nearby_mechanic',
            'places' => $places
        ];
    }

    // 7. Towing Service
    if (preg_match('/(towing|tow|crane|tow\s*truck|recovery|ditch|stuck|pull)/i', $msg)) {
        if (!$locationGranted || $lat === null || $lng === null) {
            return [
                'status'  => 'success',
                'reply'   => "To find 24x7 towing and recovery cranes near you, please grant location access using the **'Share My Location'** button.",
                'action'  => 'request_location',
                'places'  => []
            ];
        }
        $places = searchNearbyRoadsideServices('towing', $lat, $lng, 35);
        $reply = "Here are verified 24x7 roadside towing and recovery services near your coordinates. You can call them directly or tap 'Get Directions' to view their workshop.";
        return [
            'status' => 'success',
            'reply'  => $reply,
            'action' => 'find_towing_service',
            'places' => $places
        ];
    }

    // 8. Directions request
    if (preg_match('/(direction|reach|route|navigate|how\s*to\s*go|rasta)/i', $msg)) {
        return [
            'status'  => 'success',
            'reply'   => "To get step-by-step directions, please search for a service or tap 'Get Directions' on any nearby place card. You can also visit our full Live Map.",
            'action'  => 'get_directions',
            'places'  => []
        ];
    }

    // 9. Greeting / General Roadside Inquiries
    if (preg_match('/(hi|hello|hey|namaste|kem\s*cho|kaise\s*ho|help|who\s*are\s*you)/i', $msg)) {
        return [
            'status'  => 'success',
            'reply'   => "Hello! I am **Roadie**, your Roadside Assistance AI Assistant. 🚗\n\n" .
                         "I can assist you with:\n" .
                         "• 🏥 **Hospitals & Medical Care**\n" .
                         "• ⛽ **Petrol Pumps & Fuel Stations**\n" .
                         "• 👮 **Police Stations & Security**\n" .
                         "• 🔧 **Mechanics & Auto Garages**\n" .
                         "• 🛞 **Tyre Puncture & Wheel Repair**\n" .
                         "• 🚜 **24x7 Vehicle Towing Services**\n\n" .
                         "How can I assist you on the road today? You can type your request or click any quick-action button above!",
            'action'  => null,
            'places'  => []
        ];
    }

    // Default polite response
    return [
        'status'  => 'success',
        'reply'   => "I understand. I am specialized in roadside emergency and navigation assistance. You can ask me to find nearby hospitals, petrol pumps, mechanics, tyre puncture shops, police stations, or towing services. What assistance do you need right now?",
        'action'  => null,
        'places'  => []
    ];
}

// Check if OpenAI Key is configured
$openAiApiKey = defined('OPENAI_API_KEY') ? trim(OPENAI_API_KEY) : '';
$useOpenAi = !empty($openAiApiKey) && strpos($openAiApiKey, 'sk-') === 0;

$finalResult = null;

if ($useOpenAi) {
    // Prepare Messages Payload
    $systemPrompt = "You are Roadie, the official intelligent roadside assistance AI for the Smart Road Type Assistant project.\n" .
                    "Your mission is to assist commuters and drivers with real-time roadside help, emergency navigation, and emergency services.\n" .
                    "Capabilities:\n" .
                    "- You have access to real tools: find_nearby_hospital, find_nearby_petrol_pump, find_nearby_police_station, find_nearby_mechanic, find_tyre_repair, find_towing_service, get_directions.\n" .
                    "- When the user expresses a need for emergency care, fuel, police, vehicle repair, flat tyres, or towing, ALWAYS call the corresponding function tool.\n" .
                    "- User coordinates are provided by the backend: Latitude = " . ($latitude !== null ? $latitude : 'Not provided') . ", Longitude = " . ($longitude !== null ? $longitude : 'Not provided') . ", Location Granted = " . ($locationGranted ? 'Yes' : 'No') . ".\n" .
                    "- If Location Granted is No and the user asks for nearby services, politely instruct them to click the 'Share My Location' button. NEVER fabricate coordinates or pretend you already know their location.\n" .
                    "- NEVER invent fake hospital names, garages, or phone numbers. Let the tool provide the real data.\n" .
                    "- For accidents, injury, or severe danger, calmly prioritize their safety first, provide Indian emergency helpline 112 (and 108 for medical), offer the nearest hospital, and clarify emergency services have not been automatically dispatched unless authorized.\n" .
                    "- Be empathetic, concise, and professional.";

    $messages = [
        ['role' => 'system', 'content' => $systemPrompt]
    ];

    // Append last 6 turns of valid history for context
    if (is_array($conversationHistory)) {
        $recentHistory = array_slice($conversationHistory, -6);
        foreach ($recentHistory as $turn) {
            if (isset($turn['role']) && isset($turn['content']) && in_array($turn['role'], ['user', 'assistant'])) {
                $messages[] = [
                    'role'    => $turn['role'],
                    'content' => mb_substr(strval($turn['content']), 0, 500)
                ];
            }
        }
    }

    $messages[] = ['role' => 'user', 'content' => $userMessage];

    // First OpenAI API Call (with tools)
    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $openAiApiKey
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 12);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'model'       => defined('OPENAI_MODEL') ? OPENAI_MODEL : 'gpt-4o-mini',
        'messages'    => $messages,
        'tools'       => $aiTools,
        'tool_choice' => 'auto',
        'temperature' => 0.3
    ]));

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        $resData = json_decode($response, true);
        $choice = $resData['choices'][0]['message'] ?? null;

        if ($choice) {
            // Check if model requested a tool call
            if (!empty($choice['tool_calls'])) {
                $toolCall = $choice['tool_calls'][0];
                $callId   = $toolCall['id'];
                $toolName = $toolCall['function']['name'];
                $toolArgs = json_decode($toolCall['function']['arguments'] ?? '{}', true) ?: [];

                // Execute backend tool with real location data
                $toolResult = executeBackendTool($toolName, $toolArgs, $latitude, $longitude, $locationGranted);

                // Second OpenAI API Call to synthesize response with real tool data
                $messages[] = $choice; // Assistant message with tool_calls
                $messages[] = [
                    'role'         => 'tool',
                    'tool_call_id' => $callId,
                    'content'      => json_encode($toolResult, JSON_UNESCAPED_UNICODE)
                ];

                $ch2 = curl_init('https://api.openai.com/v1/chat/completions');
                curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch2, CURLOPT_POST, true);
                curl_setopt($ch2, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $openAiApiKey
                ]);
                curl_setopt($ch2, CURLOPT_TIMEOUT, 10);
                curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode([
                    'model'       => defined('OPENAI_MODEL') ? OPENAI_MODEL : 'gpt-4o-mini',
                    'messages'    => $messages,
                    'temperature' => 0.4
                ]));
                $response2 = curl_exec($ch2);
                $httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
                curl_close($ch2);

                $finalReply = "";
                if ($httpCode2 === 200 && $response2) {
                    $resData2 = json_decode($response2, true);
                    $finalReply = $resData2['choices'][0]['message']['content'] ?? '';
                }

                if (empty($finalReply)) {
                    $finalReply = "I have fetched the nearest verified results for you below. You can view them on the interactive map or tap for direct directions.";
                }

                $finalResult = [
                    'status'    => 'success',
                    'reply'     => $finalReply,
                    'action'    => $toolName,
                    'places'    => $toolResult['places'] ?? [],
                    'emergency' => $isEmergency
                ];
            } else {
                // Direct textual answer from model
                $finalResult = [
                    'status'    => 'success',
                    'reply'     => $choice['content'] ?? 'How can I assist you further?',
                    'action'    => null,
                    'places'    => [],
                    'emergency' => $isEmergency
                ];
            }
        }
    } else {
        // OpenAI API returned error or timeout -> fallback to local intent engine
        error_log("OpenAI API call failed (HTTP {$httpCode}): {$curlErr}. Falling back to local engine.");
        $finalResult = executeLocalIntentEngine($userMessage, $latitude, $longitude, $locationGranted, $isEmergency, $EMERGENCY_CONTACTS);
        $finalResult['fallback_note'] = 'Processed via internal roadside engine (OpenAI connection unavailable).';
    }
}

// If OpenAI was not used or failed, run local intent engine
if ($finalResult === null) {
    $finalResult = executeLocalIntentEngine($userMessage, $latitude, $longitude, $locationGranted, $isEmergency, $EMERGENCY_CONTACTS);
}

// Log assistant response to database
logChatMessage($conn, $userId, $sessionId, 'assistant', $finalResult['reply'], $finalResult['action'] ?? null, $finalResult['places'] ?? null);

echo json_encode($finalResult, JSON_UNESCAPED_UNICODE);
exit;
