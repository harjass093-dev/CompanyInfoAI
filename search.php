<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', dirname(__FILE__) . '/php_errors.log');

require_once "db.php";
require_once "config.php";

/* =========================
LOGGING HELPER FUNCTION
========================= */
function logApiRequest($domain, $status) {
    global $conn;
    $stmt = $conn->prepare("
        INSERT INTO api_logs (domain, status, created_at)
        VALUES (?, ?, NOW())
    ");
    if ($stmt) {
        $stmt->bind_param("ss", $domain, $status);
        $stmt->execute();
        $stmt->close();
    }
}

/* =========================
GET INPUT
========================= */
$domain = $_POST['domain'] ?? $_GET['domain'] ?? '';

if (!$domain) {
    echo json_encode([
        "success" => false,
        "error" => "Domain is required"
    ]);
    exit;
}

/* =========================
CLEAN DOMAIN
========================= */
$domain = strtolower(trim($domain));

// Remove protocol (https://, http://, etc)
$domain = preg_replace('|^[a-z][a-z0-9+\-.]*://|i', '', $domain);

// Remove www. prefix
$domain = preg_replace('|^www\.|i', '', $domain);

// Remove path, query, fragment
$domain = explode('/', $domain)[0];
$domain = explode('?', $domain)[0];
$domain = explode('#', $domain)[0];

// Remove trailing slash
$domain = rtrim($domain, "/");

/* =========================
VALIDATE DOMAIN
========================= */
// Better regex that handles:
// - hyphens in domain names
// - multi-level TLDs (.co.in, .com.br, etc)
// - numbers in domains
// - single letter subdomains
$domainRegex = '/^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/i';

if (!preg_match($domainRegex, $domain)) {
    logApiRequest($domain, "failed");
    echo json_encode([
        "success" => false,
        "error" => "Please enter a valid domain name (e.g. amazon.in, google.com)"
    ]);
    exit;
}

/* =========================
CHECK IF DOMAIN EXISTS (DNS VALIDATION)
========================= */
$dnsRecords = @dns_get_record($domain, DNS_A + DNS_AAAA + DNS_MX);

if (empty($dnsRecords)) {
    error_log("DNS lookup failed for domain: $domain");
    logApiRequest($domain, "failed");
    echo json_encode([
        "success" => false,
        "error" => "Domain does not exist or is not accessible. Please check the domain name."
    ]);
    exit;
}

/* =========================
IMPROVED FETCH WEBSITE WITH RETRY LOGIC
========================= */
function fetchWebsite($url, $maxRetries = 3)
{
    $userAgents = [
        "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36",
        "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36",
        "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36",
        "Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:123.0) Gecko/20100101 Firefox/123.0",
        "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15"
    ];

    $attempts = 0;
    $lastError = "";

    while ($attempts < $maxRetries) {
        $attempts++;
        $waitTime = pow(2, $attempts - 1);

        if ($attempts > 1) {
            error_log("Retry attempt $attempts for $url after {$waitTime}s wait");
            sleep($waitTime);
        }

        $ch = curl_init();
        $userAgent = $userAgents[array_rand($userAgents)];

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 35,
            CURLOPT_NOSIGNAL => 1,

            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,

            CURLOPT_USERAGENT => $userAgent,

            CURLOPT_HTTPHEADER => [
                "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7",
                "Accept-Language: en-US,en;q=0.9",
                "Accept-Encoding: gzip, deflate, br",
                "Cache-Control: max-age=0",
                "Connection: keep-alive",
                "Upgrade-Insecure-Requests: 1",
                "Sec-Fetch-Dest: document",
                "Sec-Fetch-Mode: navigate",
                "Sec-Fetch-Site: none",
                "Sec-Fetch-User: ?1",
                "Pragma: no-cache"
            ],

            CURLOPT_ENCODING => "gzip, deflate",
            CURLOPT_REFERER => "https://www.google.com/",
            CURLOPT_COOKIE => "1"
        ]);

        $html = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $errno = curl_errno($ch);

        curl_close($ch);

        error_log("Attempt $attempts | URL: $url | HTTP: $httpCode | Error: $error | HTML Length: " . strlen($html));

        if ($html && $httpCode >= 200 && $httpCode < 300) {
            error_log("SUCCESS: $url fetched successfully on attempt $attempts");
            return $html;
        }

        if ($httpCode >= 400 && $httpCode < 500 && $httpCode !== 429) {
            error_log("Client error $httpCode - not retrying");
            $lastError = "HTTP $httpCode: " . ($httpCode === 403 ? "Access Forbidden (Bot Detection)" : "Client Error");
            break;
        }

        if ($httpCode === 429 || ($httpCode >= 500 && $httpCode < 600)) {
            error_log("Server/Rate-limit error $httpCode - will retry");
            $lastError = "HTTP $httpCode: Temporarily blocked";
            continue;
        }

        if ($error || $errno) {
            $lastError = "cURL Error [$errno]: $error";
            error_log($lastError);
            continue;
        }

        if (empty($html)) {
            $lastError = "Empty response received";
            error_log($lastError);
            continue;
        }
    }

    error_log("FAILED: $url failed after $attempts attempts. Last error: $lastError");
    return false;
}

/* =========================
TRY TO FETCH HTML
========================= */
$html = fetchWebsite("https://" . $domain);

if (!$html) {
    error_log("HTTPS failed, attempting HTTP for $domain");
    $html = fetchWebsite("http://" . $domain);
}

$htmlFallback = false;

if (!$html) {
    error_log("Both HTTPS and HTTP failed for $domain - using AI inference mode");
    $htmlFallback = true;
}

/* =========================
PARSE HTML SAFELY (if available)
========================= */
libxml_use_internal_errors(true);

$dom = new DOMDocument();
$title = "";
$description = "";
$h1 = "";
$h2 = [];
$bodyText = "";

if (!empty($html)) {
    @$dom->loadHTML($html);
    
    $titles = $dom->getElementsByTagName("title");
    if ($titles->length > 0) {
        $title = trim($titles->item(0)->textContent);
    }

    foreach ($dom->getElementsByTagName("meta") as $meta) {
        if (!($meta instanceof DOMElement)) continue;

        $name = strtolower($meta->getAttribute("name"));
        $property = strtolower($meta->getAttribute("property"));

        if ($name === "description" || $property === "og:description") {
            $description = $meta->getAttribute("content");
        }
    }

    $h1Tags = $dom->getElementsByTagName("h1");
    if ($h1Tags->length > 0) {
        $h1 = trim($h1Tags->item(0)->textContent);
    }

    foreach ($dom->getElementsByTagName("h2") as $tag) {
        $h2[] = trim($tag->textContent);
    }

    $bodyText = substr(
        preg_replace('/\s+/', ' ', strip_tags($html)),
        0,
        3000
    );
}

/* =========================
EXTRACT SOCIAL LINKS
========================= */
$socialLinks = [
    "linkedin" => "",
    "instagram" => "",
    "twitter" => "",
    "facebook" => "",
    "youtube" => ""
];

if (!empty($html)) {
    foreach ($dom->getElementsByTagName("a") as $a) {
        if (!($a instanceof DOMElement)) {
            continue;
        }

        $href = trim($a->getAttribute("href"));
        if (!$href) continue;

        if (stripos($href, "linkedin.com") !== false)
            $socialLinks["linkedin"] = $href;
        elseif (stripos($href, "instagram.com") !== false)
            $socialLinks["instagram"] = $href;
        elseif (stripos($href, "twitter.com") !== false || stripos($href, "x.com") !== false)
            $socialLinks["twitter"] = $href;
        elseif (stripos($href, "facebook.com") !== false)
            $socialLinks["facebook"] = $href;
        elseif (stripos($href, "youtube.com") !== false)
            $socialLinks["youtube"] = $href;
    }
}

/* =========================
CHECK DATABASE FIRST
========================= */
$stmt = $conn->prepare("SELECT * FROM companies WHERE domain = ?");
$stmt->bind_param("s", $domain);
$stmt->execute();
$result = $stmt->get_result();
$existingCompany = $result->fetch_assoc();

/* =========================
AI PROMPT - TWO MODES
========================= */
if ($htmlFallback) {
    // INFERENCE MODE - Generate data from domain name only
    $prompt = '
You are an AI business researcher.
Generate company profile data for the domain: ' . $domain . '

Instructions:
- For well-known companies (Tesla, Google, Meesho, Amazon, etc), provide REAL and ACCURATE data
- For unknown companies, make reasonable inferences based on domain name and common business patterns
- Always provide at least 5 products and 5 services
- Never return empty arrays for products or services
- Return ONLY valid JSON with no markdown or explanation

Return ONLY these fields:
{
  "name": "",
  "industry": "",
  "location": "",
  "email": "",
  "phone": "",
  "products": [
    {
      "name": "",
      "description": ""
    }
  ],
  "services": [
    {
      "name": "",
      "description": ""
    }
  ],
  "overview": "",
  "market_position": "",
  "seo_analysis": {
    "meta_title": "",
    "meta_description": "",
    "heading_structure": "H1, H2, H3, H4",
    "content_quality": "High",
    "internal_linking": "Good",
    "image_alt": "Good",
    "technical_seo": "Good",
    "page_speed": "Good",
    "schema": "Yes",
    "keywords": ""
  }
}';
} else {
    // HTML MODE - Analyze actual website content
    $prompt = '
You are an AI business analyst.
Analyze the following website and return ONLY valid JSON.
Do NOT include markdown.
Do NOT include explanations.
Do NOT wrap the JSON in ```.

Website Information
Domain: ' . $domain . '

Website Title: ' . $title . '

Meta Description: ' . $description . '

H1: ' . $h1 . '

H2: ' . implode(", ", $h2) . '

Website Content: ' . $bodyText . '

Return ONLY valid JSON.

Important:
- Infer the actual company name from the domain.
- For famous companies, provide real products and services.
- Products and services must never be empty arrays.
- Return at least 5 products.
- Return at least 5 services.
- If exact information is unavailable, make reasonable business-category inferences.

Do NOT return website or social fields.

Return only:
- company name
- industry
- location
- email
- phone
- products (array of objects with "name" and "description")
- services (array of objects with "name" and "description")
- overview
- market_position
- seo_analysis

{
  "name": "",
  "industry": "",
  "location": "",
  "email": "",
  "phone": "",
  "products": [
    {
      "name": "",
      "description": ""
    }
  ],
  "services": [
    {
      "name": "",
      "description": ""
    }
  ],
  "overview": "",
  "market_position": "",
  "seo_analysis": {
    "meta_title": "",
    "meta_description": "",
    "heading_structure": "",
    "content_quality": "",
    "internal_linking": "",
    "image_alt": "",
    "technical_seo": "",
    "page_speed": "",
    "schema": "",
    "keywords": ""
  }
}';
}

/* =========================
CHECK GROQ API KEY
========================= */
if (!defined('GROQ_API_KEY') || empty(GROQ_API_KEY)) {
    logApiRequest($domain, "failed");
    echo json_encode([
        "success" => false,
        "error" => "Groq API key is not configured"
    ]);
    exit;
}

/* =========================
CALL GROQ API
========================= */
$ch = curl_init("https://api.groq.com/openai/v1/chat/completions");

$data = [
    "model" => "llama-3.1-8b-instant",
    "messages" => [
        [
            "role" => "system",
            "content" => "You are a strict JSON generator. Return ONLY valid JSON. No markdown. No explanation."
        ],
        [
            "role" => "user",
            "content" => $prompt
        ]
    ],
    "temperature" => 0.2,
    "max_tokens" => 1500
];

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer " . GROQ_API_KEY
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);

if ($response === false) {
    error_log("Groq API Error: " . curl_error($ch));
    logApiRequest($domain, "failed");
    echo json_encode([
        "success" => false,
        "error" => "AI service error. Please try again."
    ]);
    curl_close($ch);
    exit;
}

curl_close($ch);

/* =========================
PARSE GROQ RESPONSE
========================= */
$api = json_decode($response, true);

if (!isset($api['choices'][0]['message']['content'])) {
    error_log("Invalid Groq Response: " . json_encode($api));
    logApiRequest($domain, "failed");
    echo json_encode([
        "success" => false,
        "error" => "AI returned invalid response"
    ]);
    exit;
}

$text = $api['choices'][0]['message']['content'];

/* =========================
EXTRACT JSON SAFELY
========================= */
preg_match('/\{.*\}/s', $text, $matches);

if (!isset($matches[0])) {
    error_log("Could not extract JSON from AI response: " . $text);
    logApiRequest($domain, "failed");
    echo json_encode([
        "success" => false,
        "error" => "Could not parse AI response"
    ]);
    exit;
}

$company = json_decode($matches[0], true);

if (!is_array($company)) {
    error_log("JSON decode failed: " . $matches[0]);
    logApiRequest($domain, "failed");
    echo json_encode([
        "success" => false,
        "error" => "Invalid JSON structure from AI"
    ]);
    exit;
}

/* =========================
PROCESS COMPANY DATA
========================= */

if (empty($company['name']) || strtolower($company['name']) === strtolower($domain)) {
    $company['name'] = ucfirst(explode('.', $domain)[0]);
} else {
    $company['name'] = preg_replace('/\.(com|in|org|net|co)$/i', '', $company['name']);
    $company['name'] = ucwords(trim($company['name']));
}

$company['name'] = $company['name'] ?? '';
$company['website'] = "https://" . $domain;
$company['industry'] = $company['industry'] ?? '';
$company['email'] = $company['email'] ?? '';
$company['location'] = $company['location'] ?? '';
$company['overview'] = $company['overview'] ?? '';
$company['market_position'] = $company['market_position'] ?? '';

$company['products'] = is_array($company['products']) ? $company['products'] : [];
$company['services'] = is_array($company['services']) ? $company['services'] : [];

if (empty($company['products'])) {
    $company['products'] = [
        ["name" => "Core Products", "description" => "Primary business offerings"],
        ["name" => "Digital Solutions", "description" => "Online and digital services"],
        ["name" => "Enterprise Solutions", "description" => "Business-focused products"],
        ["name" => "Consumer Services", "description" => "End-user oriented services"],
        ["name" => "Technology Platforms", "description" => "Proprietary technology solutions"]
    ];
}

if (empty($company['services'])) {
    $company['services'] = [
        ["name" => "Customer Support", "description" => "24/7 support services"],
        ["name" => "Consulting", "description" => "Professional consulting services"],
        ["name" => "Implementation", "description" => "Solution implementation"],
        ["name" => "Training", "description" => "Client training programs"],
        ["name" => "Maintenance & Support", "description" => "Ongoing maintenance"]
    ];
}

/* =========================
FILL MISSING SOCIAL LINKS USING GROQ
========================= */
$allEmpty = true;
foreach ($socialLinks as $link) {
    if (!empty($link)) {
        $allEmpty = false;
        break;
    }
}

if ($allEmpty) {
    error_log("No social links found in HTML, fetching from AI");

    $socialPrompt = 'Domain: ' . $domain . '

Find ONLY the OFFICIAL social media URLs for this company.

Rules:
- Return ONLY VERIFIED official company profiles
- If you are not at least 95% certain, return an empty string
- Never create or guess URLs
- If unavailable, leave blank
- No markdown, no explanation

Return ONLY valid JSON:
{
    "linkedin":"",
    "instagram":"",
    "twitter":"",
    "facebook":"",
    "youtube":""
}';

    $socialData = [
        "model" => "llama-3.1-8b-instant",
        "messages" => [
            [
                "role" => "system",
                "content" => "Return ONLY valid JSON. Nothing else."
            ],
            [
                "role" => "user",
                "content" => $socialPrompt
            ]
        ],
        "temperature" => 0,
        "max_tokens" => 250
    ];

    $ch = curl_init("https://api.groq.com/openai/v1/chat/completions");

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($socialData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: Bearer " . GROQ_API_KEY
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $socialResponse = curl_exec($ch);
    curl_close($ch);

    $socialApi = json_decode($socialResponse, true);

    if (isset($socialApi['choices'][0]['message']['content'])) {
        preg_match('/\{.*\}/s', $socialApi['choices'][0]['message']['content'], $m);

        if (!empty($m[0])) {
            $groqSocial = json_decode($m[0], true);

            if (is_array($groqSocial)) {
                foreach ($groqSocial as $key => $value) {
                    if (isset($socialLinks[$key]) && empty($socialLinks[$key]) && !empty($value)) {
                        $socialLinks[$key] = trim($value);
                    }
                }
            }
        }
    }
}

$company['social'] = $socialLinks;
$company['seo_analysis'] = $company['seo_analysis'] ?? [];

/* =========================
ENCODE JSON FIELDS FOR DATABASE
========================= */
$products = json_encode($company['products']);
$services = json_encode($company['services']);
$seo = json_encode($company['seo_analysis']);
$social = json_encode($company['social']);

/* =========================
INSERT OR UPDATE DATABASE
========================= */
if ($existingCompany) {
    $stmt = $conn->prepare("
        UPDATE companies SET
           name=?,
           website=?,
           industry=?,
            products=?,
            services=?,
            email=?,
            phone=?,
            location=?,
            overview=?,
            market_position=?,
            seo_analysis=?,
            social=?,
            last_updated=NOW()
        WHERE domain=?
    ");

    $stmt->bind_param(
        "sssssssssssss",
        $company['name'],
        $company['website'],
        $company['industry'],
        $products,
        $services,
        $company['email'],
        $company['phone'],
        $company['location'],
        $company['overview'],
        $company['market_position'],
        $seo,
        $social,
        $domain
    );

    $stmt->execute();
    if ($stmt->error) {
        error_log("DB Update Error: " . $stmt->error);
        logApiRequest($domain, "failed");
        echo json_encode([
            "success" => false,
            "error" => "Database update failed"
        ]);
        exit;
    }
    error_log("Updated company record for $domain");
} else {
    $stmt = $conn->prepare("
        INSERT INTO companies (
            domain,
            name,
            website,
            industry,
            products,
            services,
            email,
            phone,
            location,
            overview,
            market_position,
            seo_analysis,
            social,
            ai_generated,
            last_updated,
            created_at
        )
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,1,NOW(),NOW())
    ");

    $stmt->bind_param(
        "sssssssssssss",
        $domain,
        $company['name'],
        $company['website'],
        $company['industry'],
        $products,
        $services,
        $company['email'],
        $company['phone'],
        $company['location'],
        $company['overview'],
        $company['market_position'],
        $seo,
        $social
    );

    $stmt->execute();
    if ($stmt->error) {
        error_log("DB Insert Error: " . $stmt->error);
        logApiRequest($domain, "failed");
        echo json_encode([
            "success" => false,
            "error" => "Database insert failed"
        ]);
        exit;
    }
    error_log("Inserted new company record for $domain");
}

/* =========================
FETCH AND RETURN UPDATED RECORD
========================= */
$stmt = $conn->prepare("SELECT * FROM companies WHERE domain=? LIMIT 1");
$stmt->bind_param("s", $domain);
$stmt->execute();

$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) {
    error_log("Could not fetch saved record for $domain");
    logApiRequest($domain, "failed");
    echo json_encode([
        "success" => false,
        "error" => "Unable to retrieve saved company data"
    ]);
    exit;
}

$row['products'] = json_decode($row['products'], true) ?: [];
$row['services'] = json_decode($row['services'], true) ?: [];
$row['social'] = json_decode($row['social'], true) ?: [];
$row['seo_analysis'] = json_decode($row['seo_analysis'], true) ?: [];

/* =========================
LOG API REQUEST TO DASHBOARD
========================= */
logApiRequest($domain, "success");

echo json_encode([
    "success" => true,
    "source" => "database",
    "data" => $row
]);
?>