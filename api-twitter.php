<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

$id = isset($_GET['id']) ? trim($_GET['id']) : '';
if (empty($id) || !is_numeric($id)) { echo json_encode(['error' => 'Invalid ID']); exit; }

$url = 'https://api.fxtwitter.com/status/' . $id;
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) { echo json_encode(['error' => 'cURL Error: ' . $error]); exit; }
if ($httpCode !== 200) { echo json_encode(['error' => 'HTTP ' . $httpCode]); exit; }

$data = json_decode($response, true);
if (!$data || !isset($data['tweet'])) { echo json_encode(['error' => '推文不存在']); exit; }

$tweet = $data['tweet'];
$author = $tweet['author'] ?? [];

$result = [
    'id' => $id,
    'url' => $tweet['url'] ?? 'https://twitter.com/i/web/status/' . $id,
    'text' => $tweet['text'] ?? '',
    'name' => $author['name'] ?? '',
    'username' => $author['screen_name'] ?? '',
    'avatar' => $author['avatar_url'] ?? '',
    'time' => intval($tweet['created_timestamp'] ?? 0),
    'replies' => intval($tweet['replies'] ?? 0),
    'retweets' => intval($tweet['retweets'] ?? 0),
    'likes' => intval($tweet['likes'] ?? 0),
    'views' => intval($tweet['views'] ?? 0),
    'media' => []
];

if (isset($tweet['media']['photos']) && is_array($tweet['media']['photos'])) {
    foreach ($tweet['media']['photos'] as $photo) {
        if (isset($photo['url'])) $result['media'][] = $photo['url'];
    }
}

echo json_encode($result);