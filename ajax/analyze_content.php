<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../includes/AIModerationAPI.php';

$input = json_decode(file_get_contents('php://input'), true);
$text = $input['text'] ?? '';
$sensitivity = $input['sensitivity'] ?? 'normal';
$useAPI = $input['use_api'] ?? true;

if (empty($text)) {
    echo json_encode(['success' => false, 'error' => 'No text provided']);
    exit;
}

$moderator = new AIModerationAPI();
$result = $moderator->analyzeText($text, $sensitivity);

echo json_encode($result);
?>