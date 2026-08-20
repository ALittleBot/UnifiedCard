<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { echo json_encode(['error' => 'Invalid ID']); exit; }

$url = 'https://music.apple.com/cn/song/' . $id;
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
curl_setopt($ch, CURLOPT_REFERER, 'https://music.apple.com/');
curl_setopt($ch, CURLOPT_ENCODING, 'gzip, deflate');
$html = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) { echo json_encode(['error' => 'cURL Error: ' . $error]); exit; }
if ($httpCode !== 200) { echo json_encode(['error' => 'HTTP ' . $httpCode]); exit; }

$result = ['title' => '未知歌曲', 'artist' => '未知艺术家', 'artwork' => '', 'album' => ''];

if (preg_match('/<title>(.*?)<\/title>/i', $html, $matches)) {
    $title = $matches[1];
    $title = preg_replace('/\s*-\s*由[^-]+演唱\s*-\s*Apple\s*Music$/i', '', $title);
    $title = preg_replace('/\s*-\s*Apple\s*Music$/i', '', $title);
    $title = preg_replace('/\s*-\s*由.*$/i', '', $title);
    $result['title'] = trim($title);
}

if (preg_match('/<script\s+id="schema:song"\s+type="application\/ld\+json">(.*?)<\/script>/is', $html, $matches)) {
    $data = json_decode(trim($matches[1]), true);
    if ($data && isset($data['audio'])) {
        $audio = $data['audio'];
        if (isset($audio['byArtist'][0]['name'])) $result['artist'] = $audio['byArtist'][0]['name'];
        if (!empty($audio['image'])) {
            $result['artwork'] = str_replace(['/1200x630bb.jpg', '/1200x630wp-60.jpg'], '/300x300bb-60.jpg', $audio['image']);
        }
        if (isset($audio['inAlbum']['name'])) $result['album'] = $audio['inAlbum']['name'];
    }
}

if (empty($result['artwork']) && preg_match('/<meta\s+property="og:image"\s+content="([^"]+)"\s*\/?>/i', $html, $matches)) {
    $result['artwork'] = str_replace(['/1200x630wp-60.jpg', '/1200x630bb.jpg'], '/300x300bb-60.jpg', $matches[1]);
}

if ($result['artist'] === '未知艺术家' && preg_match('/<meta\s+property="og:title"\s+content="([^"]+)"\s*\/?>/i', $html, $matches)) {
    if (preg_match('/上([^的]+)的歌曲/i', $matches[1], $m)) $result['artist'] = trim($m[1]);
}

echo json_encode($result);