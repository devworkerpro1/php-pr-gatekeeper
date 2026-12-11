<?php
declare(strict_types=1);

$input =stream_get_contents(STDIN);

if(empty(trim($input))) {
  http_response_code(400);
  echo json_encode(["error" => "Empty payload received"]);
  exit(1);
}

$payload = json_decode((string)$input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
  http_response_code(400);
  echo json_encode(["error" => "Invalid JSON"]);
  exit(1);
}

$action = $payload['action'] ?? 'unknown';
$prAuthor = $payload['pull_request']['user']['login'] ?? 'unknown';
$changedFilesUrl = $payload['pull_request']['url'] . '/files';

$isBlocked = false;
$reason = "";

if ($prAuthor === 'hacker') {
  $isBlocked = true;
  $reason = "Unauthorized author detected";
}

$modifiedFiles = $payload['mock_files'] ?? [];
if (in_array('.env', $modifiedFiles, true)) {
  $isBlocked = true;
  $reason .= " Attempted to modify .env file.";
}

$result = [
  "status" => $isBlocked ? "blocked" : "approved",
  "reason" => trim($reason) ?: "All checks passed.",
  "pr_number" => $payload['number'] ?? 0
];

echo json_encode($result, JSON_PRETTY_PRINT);
