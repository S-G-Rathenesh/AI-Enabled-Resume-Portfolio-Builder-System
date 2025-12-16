<?php
header('Content-Type: application/json');

$api_key = "AIzaSyAJ7VNHShP1VycfTnpDmEQirtRETAxxXN0";
$endpoint = "https://generativelanguage.googleapis.com/v1/models/gemini-pro:generateText?key=$api_key";

// Receive extracted resume text
$input_text = $_POST['text'] ?? '';

if (empty($input_text)) {
    echo json_encode(["error" => "No resume text found"]);
    exit;
}

$prompt = "Extract the following resume into JSON with fields:
{
'name':'',
'title':'',
'summary':'',
'skills':'comma separated',
'experience':'one paragraph'
}
Resume Text: $input_text";

$data = [
    "prompt" => [
        "text" => $prompt
    ],
    "temperature" => 0.2
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $endpoint);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json"
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

$response = curl_exec($ch);
curl_close($ch);

echo $response;
?>
