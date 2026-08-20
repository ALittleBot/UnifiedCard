<?php
/**
 * Twitter 图片代理
 * 转发 pbs.twimg.com 的图片，解决中国大陆无法访问的问题
 */

// 获取图片 URL
$url = isset($_GET['url']) ? trim($_GET['url']) : '';

if (empty($url)) {
    http_response_code(400);
    echo 'Missing url parameter';
    exit;
}

// 只允许代理 Twitter 的图片域名
$allowedHosts = ['pbs.twimg.com', 'abs.twimg.com', 'video.twimg.com'];
$host = parse_url($url, PHP_URL_HOST);

if (!$host || !in_array($host, $allowedHosts)) {
    http_response_code(403);
    echo 'Forbidden: Only Twitter image domains are allowed';
    exit;
}

// 验证 URL 格式
if (!filter_var($url, FILTER_VALIDATE_URL)) {
    http_response_code(400);
    echo 'Invalid URL';
    exit;
}

// 设置超时时间
$timeout = 30;

// 初始化 cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
curl_setopt($ch, CURLOPT_REFERER, 'https://twitter.com/');

// 获取图片
$imageData = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
$error = curl_error($ch);
curl_close($ch);

// 处理错误
if ($error) {
    http_response_code(500);
    echo 'cURL Error: ' . $error;
    exit;
}

if ($httpCode !== 200) {
    http_response_code($httpCode);
    echo 'HTTP Error: ' . $httpCode;
    exit;
}

if (empty($imageData)) {
    http_response_code(500);
    echo 'Empty response';
    exit;
}

// 设置正确的 Content-Type
if ($contentType) {
    header('Content-Type: ' . $contentType);
} else {
    // 根据文件扩展名猜测 Content-Type
    $ext = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);
    switch (strtolower($ext)) {
        case 'jpg':
        case 'jpeg':
            header('Content-Type: image/jpeg');
            break;
        case 'png':
            header('Content-Type: image/png');
            break;
        case 'gif':
            header('Content-Type: image/gif');
            break;
        case 'webp':
            header('Content-Type: image/webp');
            break;
        default:
            header('Content-Type: application/octet-stream');
    }
}

// 设置缓存头（缓存 7 天）
header('Cache-Control: public, max-age=604800');
header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 604800) . ' GMT');

// 输出图片数据
echo $imageData;