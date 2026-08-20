<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

$repo = isset($_GET['repo']) ? trim($_GET['repo']) : '';
if (empty($repo)) { echo json_encode(['error' => 'Invalid repository']); exit; }
if (!preg_match('/^[a-zA-Z0-9\-_]+\/[a-zA-Z0-9\-_\.]+$/', $repo)) {
    echo json_encode(['error' => 'Invalid format']); exit;
}

$url = 'https://api.github.com/repos/' . $repo;
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/vnd.github+json', 'X-GitHub-Api-Version: 2022-11-28']);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) { echo json_encode(['error' => 'cURL Error: ' . $error]); exit; }
if ($httpCode === 404) { echo json_encode(['error' => '仓库不存在']); exit; }
if ($httpCode !== 200) { echo json_encode(['error' => 'HTTP ' . $httpCode]); exit; }

$data = json_decode($response, true);
if (!$data) { echo json_encode(['error' => 'Invalid response']); exit; }

$languageColors = [
    'JavaScript' => '#f1e05a', 'TypeScript' => '#3178c6', 'Python' => '#3572A5',
    'Java' => '#b07219', 'Go' => '#00ADD8', 'Rust' => '#dea584',
    'C++' => '#f34b7d', 'C' => '#555555', 'C#' => '#178600',
    'PHP' => '#4F5D95', 'Ruby' => '#701516', 'Swift' => '#ffac45',
    'Kotlin' => '#F18E33', 'Vue' => '#41b883', 'HTML' => '#e34c26',
    'CSS' => '#563d7c', 'Shell' => '#89e051', 'Lua' => '#000080',
    'Dart' => '#00B4AB', 'Scala' => '#c22d40', 'Elixir' => '#6e4a7e',
];

$result = [
    'full_name' => $data['full_name'] ?? $repo,
    'description' => $data['description'] ?? '',
    'language' => $data['language'] ?? '',
    'language_color' => $languageColors[$data['language'] ?? ''] ?? '#f1e05a',
    'stars' => intval($data['stargazers_count'] ?? 0),
    'forks' => intval($data['forks_count'] ?? 0),
    'issues' => intval($data['open_issues_count'] ?? 0),
    'license' => $data['license']['name'] ?? '',
    'html_url' => $data['html_url'] ?? '',
];

echo json_encode($result);