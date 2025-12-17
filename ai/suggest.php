<?php
header('Content-Type: application/json');

$api_key = getenv('GROQ_API_KEY') ?: ($_ENV['GROQ_API_KEY'] ?? null);
if (!$api_key) {
    // Try loading from config
    $config = @include __DIR__ . '/../config/groq.php';
    $api_key = $config['api_key'] ?? null;
}

$data = json_decode(file_get_contents("php://input"), true);
$userText = $data["text"] ?? "";

if(!$userText){
    echo json_encode(["error" => "No text provided"]);
    exit;
}

$url = "https://api.groq.com/openai/v1/chat/completions";

$payload = [
    "model" => "llama-3.1-8b-instant",
    "messages" => [
        ["role" => "user", "content" => "Suggest improvements for this resume:\n\n" . $userText]
    ]
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $api_key
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);

if(isset($result["choices"][0]["message"]["content"]))
{
    echo json_encode(["output" => $result["choices"][0]["message"]["content"]]);
}
else{
    echo json_encode(["error" => "Groq API failed", "debug" => $response]);
}
?>
