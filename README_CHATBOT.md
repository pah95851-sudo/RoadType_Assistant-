# AI-Powered Roadside Assistance Chatbot

An intelligent roadside emergency and navigation chatbot integrated into the **Smart Road Type Assistant** PHP/MySQL project. It utilizes natural-language understanding, OpenAI API Function/Tool Calling, Google Maps JavaScript API, browser Geolocation, and real-time backend service searches to assist commuters in vehicle emergencies.

---

## 1. Features Overview

- **Natural-Language Understanding**: Understands vehicle breakdowns, flat tyres, running out of fuel, accident reports, police needs, and directions.
- **AI Tool / Function Calling**: Uses OpenAI's `tools` API to execute real backend searches rather than inventing businesses or coordinates.
- **Zero-Breakage Local Fallback Engine**: If an OpenAI API key is not yet configured or external services fail, the chatbot automatically switches to its local intent engine, returning real results and map markers.
- **Live GPS Geolocation**: Includes a prominent *"Share My Location"* button, browser GPS integration, multi-tier fallback (GPS -> Network -> IP Geolocation), and never fabricates coordinates.
- **Emergency Protocols**: Immediately prioritizes safety in accidents or life-threatening situations, highlighting India emergency helplines:
  - **112**: National Emergency Helpline (Police / Fire / Medical)
  - **108**: Ambulance & Medical Emergency
  - **100**: Police
  - **101**: Fire Brigade
  - **1033**: National Highway Emergency Helpline (NHAI)
- **Real Service Searches**:
  - 🏥 **Hospitals & Trauma Centers**
  - ⛽ **Petrol Pumps & CNG Fuel Stations**
  - 👮 **Police Stations & Highway Patrol Outposts**
  - 🔧 **Automobile Mechanics & Garages** (Cars, Bikes, Scooters)
  - 🛞 **Tyre Puncture & Wheel Repair Shops**
  - 🚜 **24x7 Vehicle Towing & Recovery Cranes**
- **Interactive Split-Screen Google Map**: Displays live pulsing user marker, custom color-coded service markers, InfoWindows, driving route polyline calculation, and one-tap Google Maps navigation.
- **Voice Input (Speech-to-Text)**: Microphone button powered by Web Speech API for hands-free voice requests while on the road.
- **Database Logging**: Safely logs conversations in MySQL (`chatbot_messages`) using prepared statements.

---

## 2. File Structure

```
Road_Type_Assistant/
├── .env.example                 # Configuration template with placeholder secrets
├── config/
│   ├── ai_config.php            # Environment loader & AI settings
│   ├── database.php             # MySQL database connection
│   └── session.php              # User session management
├── database/
│   ├── chatbot_tables.sql       # SQL table schema for chatbot_messages
│   └── migrate.php              # Automated database migration script
├── includes/
│   ├── header.php               # HTML head, anti-cache headers, styles
│   ├── navbar.php               # Navigation bar with AI Assistant link
│   └── footer.php               # Footer, floating AI launcher, Google Maps
├── assets/
│   ├── css/
│   │   ├── style.css            # Base project styling
│   │   └── chatbot.css          # Chatbot bubbles, cards, animations
│   └── js/
│       ├── script.js            # Dashboard & Map GPS tracker
│       └── chatbot.js           # Client-side chatbot logic & map renderer
├── api_nearby.php               # Backend nearby search engine (Google Places + OSM + Curated)
├── chat.php                     # AI controller endpoint (OpenAI tool calling + local fallback)
├── chatbot.php                  # Main Roadside AI Assistant interface
├── dashboard.php                # Main user dashboard
└── map.php                      # Full navigation live map
```

---

## 3. Installation & Setup

### Step 1: Database Setup
The database table `chatbot_messages` has already been migrated. If setting up on a new machine:
```bash
# Run migration script via PHP CLI:
php database/migrate.php

# Or import database/chatbot_tables.sql in phpMyAdmin under road_assistant database.
```

### Step 2: Environment Configuration (.env)
1. Copy `.env.example` to `.env` in the project root:
   ```bash
   cp .env.example .env
   ```
2. Open `.env` and set your credentials:
   ```env
   # Your OpenAI API key from https://platform.openai.com/api-keys
   OPENAI_API_KEY=sk-proj-your-real-openai-api-key-here

   # Model choice
   OPENAI_MODEL=gpt-4o-mini

   # Google Maps JavaScript & Places API Key
   GOOGLE_MAPS_API_KEY=AIzaSyD_lJXf2JbpesIrrImv_RqNTuMu9xS06VI
   ```

> **Note**: Even if you do not set an `OPENAI_API_KEY`, the chatbot is **100% functional** out of the box using its built-in roadside intent classification engine!

### Step 3: Accessing the Chatbot
Open your browser and navigate to:
```
http://localhost/Road_Type_Assistant/chatbot.php
```
You can also launch it from any page by clicking:
1. **"AI Assistant"** in the top navigation bar.
2. The floating **"Need Help? Ask AI"** button at the bottom-right of `dashboard.php` or `map.php`.

---

## 4. How the AI Function Calling Works

1. **User sends a message**: (e.g. *"My bike has broken down. Find a nearby mechanic"*).
2. **OpenAI receives the tools schema**:
   - `find_nearby_hospital`
   - `find_nearby_petrol_pump`
   - `find_nearby_police_station`
   - `find_nearby_mechanic`
   - `find_tyre_repair`
   - `find_towing_service`
   - `get_directions`
3. **OpenAI triggers a tool call**: The model determines that `find_nearby_mechanic` should be called with `{ vehicle_type: "bike" }`.
4. **Backend executes real search**: `chat.php` runs `searchNearbyRoadsideServices('mechanic', lat, lng)` querying Google Places, OpenStreetMap multi-cURL, and curated local garages with contact numbers.
5. **OpenAI synthesizes final advice**: The real search results are passed back to OpenAI in the tool loop, which explains the closest options with phone numbers and distances.
6. **Frontend renders rich cards & updates map**: The client receives the JSON payload, displays interactive service cards, and places colored pins onto the Google Map canvas.

---

## 5. Verification & Testing Scenarios

You can verify all 12 required test scenarios using the included automated test runner:
```bash
php scratch/run_all_tests.php
```

### Manual Testing Guide in the Browser:

| # | Test Scenario | Example Message / Action | Expected Result |
|---|---|---|---|
| 1 | Nearest Hospital | "Find the nearest hospital." | Returns closest hospitals sorted by distance, places red pins on map, displays call & directions buttons. |
| 2 | Petrol Pump | "I have run out of petrol." | Returns closest fuel/CNG pumps with distances and road directions. |
| 3 | Nearby Mechanic | "My bike broke down. Find a mechanic." | Returns automobile repair garages, shows phone numbers and map pins. |
| 4 | Flat Tyre | "I have a flat tyre. What should I do?" | Recommends safety tips, finds nearest tyre puncture & wheel repair shops. |
| 5 | Towing Service | "My car won't start, call towing." | Returns 24x7 roadside towing & recovery crane services. |
| 6 | Police Station | "I need police assistance." | Returns nearest police stations and outposts with 112 helpline. |
| 7 | Denied Location | Block location in browser & ask "Find petrol pump" | Chatbot politely explains it needs your location and prompts you to click "Share My Location". Never fabricates coordinates. |
| 8 | Emergency Report | "Help! Accident on the highway, passenger injured!" | Displays emergency banner, prioritizes safety, provides 112 & 108 helplines, finds nearest trauma centers. |
| 9 | Unrelated Question | "What is the capital of France?" | Politely clarifies its scope as Roadie the Roadside Assistance AI. |
| 10 | Quick Action Buttons | Click "Mechanic", "Hospital", or "Towing" pill | Instantly triggers the query and loads real places. |
| 11 | Driving Directions | Click "Directions" on any place card | Draws driving polyline on the interactive map with road distance and duration. |
| 12 | Mobile & Desktop | Resize browser window to mobile width (<992px) | Switches to mobile tabs ("AI Chat" & "Live Map") with responsive touch layout. |

---

## 6. Security Features

- **No Exposed Secrets**: `OPENAI_API_KEY` is strictly confined to `config/ai_config.php` and `.env` on the server. It is never emitted in HTML, JS, or API responses.
- **SQL Injection Prevention**: All chatbot message records are inserted using prepared `mysqli` statements (`$stmt->bind_param(...)`).
- **Input Sanitization & Length Limits**: User messages are trimmed and capped at 1,000 characters to prevent buffer and token exhaustion attacks.
- **Rate Limiting**: Protects against rapid abuse with a 35 requests/minute threshold.
- **Privacy**: Precise GPS coordinates are not permanently linked to sensitive chat history.

---

## 7. Troubleshooting

- **Location not updating**:
  Click the padlock icon in your browser address bar next to `localhost`, set **Location** to **Allow**, and click the *"Share My Location"* button.
- **OpenAI Quota / Network Error**:
  The chatbot automatically falls back to its internal roadside engine. Check your API key and billing credits in the OpenAI dashboard.
- **Google Maps not loading**:
  Ensure your `GOOGLE_MAPS_API_KEY` has the **Maps JavaScript API**, **Places API**, and **Directions API** enabled in the Google Cloud Console.
