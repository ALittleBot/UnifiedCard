<?php
/**
 * 统一卡片插件
 * 支持 Apple Music、Twitter/X、GitHub 链接自动解析为卡片
 * 
 * @package UnifiedCard
 * @author 0c0
 * @version 1.1
 * @link https://blog.0c0.ren/archives/11/
 */
class UnifiedCard_Plugin implements Typecho_Plugin_Interface
{
    public static function activate()
    {
        Typecho_Plugin::factory('Widget_Abstract_Contents')->contentEx = array("UnifiedCard_Plugin", 'render');
        Typecho_Plugin::factory('Widget_Abstract_Contents')->excerptEx = array("UnifiedCard_Plugin", 'render');
        Typecho_Plugin::factory('Widget_Archive')->header = array(__CLASS__, 'header');
        Typecho_Plugin::factory('Widget_Archive')->footer = array(__CLASS__, 'footer');
    }
    
    public static function deactivate(){}
    
    public static function config(Typecho_Widget_Helper_Form $form){
        echo '<h2>统一卡片插件</h2>
        <p>支持以下链接自动解析为卡片：</p>
        <ul>
            <li><strong>Apple Music：</strong><code>https://music.apple.com/cn/song/xxx/数字ID</code></li>
            <li><strong>Twitter/X：</strong><code>https://twitter.com/用户名/status/推文ID</code></li>
            <li><strong>GitHub：</strong><code>https://github.com/用户名/仓库名</code></li>
        </ul>
        <p>Twitter 图片通过服务端代理转发，解决中国大陆无法访问 pbs.twimg.com 的问题。</p>';
    }
    
    public static function personalConfig(Typecho_Widget_Helper_Form $form){}
    
    public static function render($content, $archive = null)
    {
        if (empty($content) || !is_string($content)) {
            return $content;
        }

        // 1. Apple Music
        $content = preg_replace_callback(
            '/<a\s+[^>]*href=["\'](https?:\/\/music\.apple\.com\/[a-z]{2}\/song\/[^\/]+\/(\d+))["\'][^>]*>.*?<\/a>/i',
            function ($matches) {
                return sprintf(
                    '<span class="uc-placeholder" data-type="apple" data-id="%s" data-url="%s"></span>',
                    $matches[2],
                    htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8')
                );
            },
            $content
        );

        // 2. Twitter/X
        $content = preg_replace_callback(
            '/<a\s+[^>]*href=["\'](https?:\/\/(?:www\.)?(?:twitter|x)\.com\/[^\/]+\/status\/(\d+))["\'][^>]*>.*?<\/a>/i',
            function ($matches) {
                return sprintf(
                    '<span class="uc-placeholder" data-type="twitter" data-id="%s" data-url="%s"></span>',
                    $matches[2],
                    htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8')
                );
            },
            $content
        );

        // 3. GitHub
        $content = preg_replace_callback(
            '/<a\s+[^>]*href=["\'](https?:\/\/(?:www\.)?github\.com\/([^\/]+\/[^\/]+))["\'][^>]*>.*?<\/a>/i',
            function ($matches) {
                return sprintf(
                    '<span class="uc-placeholder" data-type="github" data-id="%s" data-url="%s"></span>',
                    $matches[2],
                    htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8')
                );
            },
            $content
        );

        return $content;
    }

    public static function header()
    {
        echo <<<HTML
<style>
/* ========== 统一卡片基础样式 ========== */
.uc-card {
    display: block;
    margin: 1em 0;
    padding: 16px 20px;
    border-radius: 10px;
    border: 1px solid #e0e0e0;
    background: #ffffff;
    transition: all 0.25s ease;
    cursor: pointer;
    text-decoration: none;
    color: inherit;
    overflow: hidden;
}
.uc-card:hover {
    border-color: #007aff;
    box-shadow: 0 6px 20px rgba(0,122,255,0.12);
    transform: translateY(-3px);
    background: #f8faff;
}

/* ========== Apple Music 卡片 ========== */
.uc-card.uc-apple {
    display: flex;
    align-items: center;
    gap: 12px;
}
.uc-card.uc-apple .uc-artwork {
    flex-shrink: 0;
    width: 64px;
    height: 64px;
    border-radius: 8px;
    overflow: hidden;
    background: #e8e8e8;
}
.uc-card.uc-apple .uc-artwork img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.uc-card.uc-apple .uc-info {
    flex: 1;
    min-width: 0;
}
.uc-card.uc-apple .uc-title {
    font-size: 16px;
    font-weight: 600;
    color: #1a1a1a;
    margin: 0 0 4px 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.uc-card.uc-apple .uc-subtitle {
    font-size: 14px;
    color: #666;
    margin: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.uc-card.uc-apple .uc-icon {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    color: #999;
}

/* ========== Twitter/X 卡片 ========== */
.uc-card.uc-twitter {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
}
.uc-card.uc-twitter .uc-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
}
.uc-card.uc-twitter .uc-avatar {
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    overflow: hidden;
    background: #e0e0e0;
}
.uc-card.uc-twitter .uc-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.uc-card.uc-twitter .uc-user {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 4px 8px;
}
.uc-card.uc-twitter .uc-name {
    font-weight: 700;
    font-size: 15px;
    color: #1a1a1a;
}
.uc-card.uc-twitter .uc-username {
    font-size: 14px;
    color: #666;
}
.uc-card.uc-twitter .uc-time {
    font-size: 13px;
    color: #999;
    margin-left: auto;
}
.uc-card.uc-twitter .uc-text {
    font-size: 15px;
    line-height: 1.6;
    color: #1a1a1a;
    margin: 8px 0 0 0;
    white-space: pre-wrap;
    word-break: break-word;
}
.uc-card.uc-twitter .uc-text a {
    color: #1DA1F2;
    text-decoration: none;
}
.uc-card.uc-twitter .uc-text a:hover {
    text-decoration: underline;
}
.uc-card.uc-twitter .uc-media {
    margin-top: 10px;
    border-radius: 8px;
    overflow: hidden;
    max-height: 300px;
    background: #e8e8e8;
}
.uc-card.uc-twitter .uc-media img {
    width: 100%;
    height: auto;
    max-height: 300px;
    object-fit: contain;
    display: block;
}
.uc-card.uc-twitter .uc-footer {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-top: 10px;
    font-size: 13px;
    color: #666;
}
.uc-card.uc-twitter .uc-footer .uc-stat {
    display: flex;
    align-items: center;
    gap: 4px;
}

/* ========== GitHub 卡片 ========== */
.uc-card.uc-github {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Helvetica, Arial, sans-serif;
}
.uc-card.uc-github .uc-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
}
.uc-card.uc-github .uc-icon {
    flex-shrink: 0;
    width: 20px;
    height: 20px;
    fill: #24292f;
}
.uc-card.uc-github .uc-fullname {
    font-size: 16px;
    font-weight: 600;
    color: #24292f;
}
.uc-card.uc-github .uc-description {
    font-size: 14px;
    line-height: 1.5;
    color: #24292f;
    margin: 6px 0 8px 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.uc-card.uc-github .uc-stats {
    display: flex;
    align-items: center;
    gap: 16px;
    font-size: 13px;
    color: #57606a;
}
.uc-card.uc-github .uc-stats .uc-stat {
    display: flex;
    align-items: center;
    gap: 4px;
}
.uc-card.uc-github .uc-dot {
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    flex-shrink: 0;
    margin-right: 4px;
}

/* ========== 加载 & 错误 ========== */
.uc-card .uc-loading {
    color: #999;
    font-size: 14px;
    text-align: center;
    padding: 10px 0;
}
.uc-card .uc-error {
    color: #e0245e;
    font-size: 14px;
    text-align: center;
    padding: 10px 0;
}

/* ========== 深色模式 ========== */
@media (prefers-color-scheme: dark) {
    .uc-card {
        background: #2c2c2e;
        border-color: #3a3a3c;
    }
    .uc-card:hover {
        background: #323236;
        border-color: #0a84ff;
        box-shadow: 0 6px 20px rgba(10,132,255,0.15);
        transform: translateY(-3px);
    }
    .uc-card.uc-apple .uc-title {
        color: #f5f5f5;
    }
    .uc-card.uc-apple .uc-subtitle {
        color: #aeaeae;
    }
    .uc-card.uc-twitter .uc-name {
        color: #f5f5f5;
    }
    .uc-card.uc-twitter .uc-username {
        color: #aeaeae;
    }
    .uc-card.uc-twitter .uc-text {
        color: #f5f5f5;
    }
    .uc-card.uc-twitter .uc-time {
        color: #7a7a7a;
    }
    .uc-card.uc-twitter .uc-footer {
        color: #7a7a7a;
    }
    .uc-card.uc-github .uc-fullname {
        color: #f5f5f5;
    }
    .uc-card.uc-github .uc-description {
        color: #f5f5f5;
    }
    .uc-card.uc-github .uc-icon {
        fill: #f5f5f5;
    }
    .uc-card.uc-github .uc-stats {
        color: #8b949e;
    }
}
</style>
HTML;
    }

    public static function footer()
    {
        $pluginUrl = Typecho_Common::url('UnifiedCard/', Typecho_Widget::widget('Widget_Options')->pluginUrl);
        $proxyUrl = rtrim($pluginUrl, '/') . '/proxy.php?url=';
        
        echo <<<HTML
<script>
(function() {
    'use strict';
    
    var cache = {};
    var PLUGIN_URL = '{$pluginUrl}';
    var PROXY_URL = '{$proxyUrl}';
    
    var API_URLS = {
        apple: PLUGIN_URL + 'api-apple.php?id=',
        twitter: PLUGIN_URL + 'api-twitter.php?id=',
        github: PLUGIN_URL + 'api-github.php?repo='
    };
    
    function formatNumber(num) {
        if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
        if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
        return num;
    }
    
    function formatTime(timestamp) {
        var date = new Date(timestamp * 1000);
        var now = new Date();
        var diff = (now - date) / 1000;
        if (diff < 60) return Math.floor(diff) + '秒前';
        if (diff < 3600) return Math.floor(diff / 60) + '分钟前';
        if (diff < 86400) return Math.floor(diff / 3600) + '小时前';
        if (diff < 2592000) return Math.floor(diff / 86400) + '天前';
        return date.toLocaleDateString('zh-CN');
    }
    
    // 通过服务端代理获取图片（只代理 Twitter 的图片）
    function getProxiedImageUrl(originalUrl) {
        if (!originalUrl) return '';
        // 只对 pbs.twimg.com 和 abs.twimg.com 的图片使用代理
        if (originalUrl.indexOf('pbs.twimg.com') !== -1 || originalUrl.indexOf('abs.twimg.com') !== -1) {
            return PROXY_URL + encodeURIComponent(originalUrl);
        }
        return originalUrl;
    }
    
    function fetchData(type, id) {
        var url = API_URLS[type] + encodeURIComponent(id);
        return fetch(url)
            .then(function(r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function(data) { if (data.error) throw new Error(data.error); return data; });
    }
    
    function createCardHTML(type, id, url, data) {
        var baseClass = 'uc-card uc-' + type;
        
        if (!data) {
            return '<div class="' + baseClass + '" data-type="' + type + '" data-id="' + id + '" data-url="' + url + '">' +
                '<div class="uc-loading">加载中...</div></div>';
        }
        
        if (data.error) {
            return '<div class="' + baseClass + '" data-type="' + type + '" data-id="' + id + '" data-url="' + url + '">' +
                '<div class="uc-error">⚠️ ' + data.error + '</div></div>';
        }
        
        // ---- Apple Music ----
        if (type === 'apple') {
            var artworkHTML = data.artwork ? 
                '<img src="' + data.artwork + '" alt="" loading="lazy" onerror="this.style.display=\'none\'">' :
                '<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#999;font-size:24px;">♪</div>';
            return '<div class="' + baseClass + '" data-type="' + type + '" data-id="' + id + '" data-url="' + url + '" role="link" tabindex="0">' +
                '<div class="uc-artwork">' + artworkHTML + '</div>' +
                '<div class="uc-info">' +
                    '<div class="uc-title">' + (data.title || '未知歌曲') + '</div>' +
                    '<div class="uc-subtitle">' + (data.artist || '未知艺术家') + '</div>' +
                '</div>' +
                '<div class="uc-icon"><svg viewBox="0 0 24 24" width="20" height="20" fill="#555"><polygon points="5,3 19,12 5,21"/></svg></div>' +
            '</div>';
        }
        
        // ---- Twitter/X ----（使用代理处理图片）
        if (type === 'twitter') {
            var avatarUrl = getProxiedImageUrl(data.avatar);
            var avatarHTML = avatarUrl ? 
                '<img src="' + avatarUrl + '" alt="" loading="lazy">' :
                '<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#999;font-size:16px;">🐦</div>';
            
            var mediaHTML = '';
            if (data.media && data.media.length > 0) {
                var proxiedMedia = getProxiedImageUrl(data.media[0]);
                mediaHTML = '<div class="uc-media"><img src="' + proxiedMedia + '" alt="" loading="lazy"></div>';
            }
            
            return '<div class="' + baseClass + '" data-type="' + type + '" data-id="' + id + '" data-url="' + url + '" role="link" tabindex="0">' +
                '<div class="uc-header">' +
                    '<div class="uc-avatar">' + avatarHTML + '</div>' +
                    '<div class="uc-user">' +
                        '<span class="uc-name">' + (data.name || '未知用户') + '</span>' +
                        '<span class="uc-username">@' + (data.username || 'unknown') + '</span>' +
                        '<span class="uc-time">' + (data.time ? formatTime(data.time) : '') + '</span>' +
                    '</div>' +
                '</div>' +
                '<div class="uc-text">' + (data.text || '') + '</div>' +
                mediaHTML +
                '<div class="uc-footer">' +
                    '<span class="uc-stat">💬 ' + formatNumber(data.replies || 0) + '</span>' +
                    '<span class="uc-stat">🔄 ' + formatNumber(data.retweets || 0) + '</span>' +
                    '<span class="uc-stat">❤️ ' + formatNumber(data.likes || 0) + '</span>' +
                    ((data.views || 0) > 0 ? '<span class="uc-stat">👁️ ' + formatNumber(data.views) + '</span>' : '') +
                '</div>' +
            '</div>';
        }
        
        // ---- GitHub ----
        if (type === 'github') {
            var langColor = data.language_color || '#f1e05a';
            var stars = data.stars || 0;
            var forks = data.forks || 0;
            var issues = data.issues || 0;
            return '<div class="' + baseClass + '" data-type="' + type + '" data-id="' + id + '" data-url="' + url + '" role="link" tabindex="0">' +
                '<div class="uc-header">' +
                    '<svg class="uc-icon" viewBox="0 0 16 16"><path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0016 8c0-4.42-3.58-8-8-8z"/></svg>' +
                    '<span class="uc-fullname">' + id + '</span>' +
                '</div>' +
                (data.description ? '<div class="uc-description">' + data.description + '</div>' : '') +
                '<div class="uc-stats">' +
                    (data.language ? '<span class="uc-stat"><span class="uc-dot" style="background:' + langColor + '"></span>' + data.language + '</span>' : '') +
                    '<span class="uc-stat">⭐ ' + formatNumber(stars) + '</span>' +
                    '<span class="uc-stat">🍴 ' + formatNumber(forks) + '</span>' +
                    (issues > 0 ? '<span class="uc-stat">⚠️ ' + formatNumber(issues) + '</span>' : '') +
                    (data.license ? '<span class="uc-stat">📄 ' + data.license + '</span>' : '') +
                '</div>' +
            '</div>';
        }
        
        return '<div class="' + baseClass + '"><div class="uc-error">未知类型</div></div>';
    }
    
    function renderCard(placeholder) {
        var type = placeholder.getAttribute('data-type');
        var id = placeholder.getAttribute('data-id');
        var url = placeholder.getAttribute('data-url');
        if (!type || !id || !url) return;
        if (placeholder.getAttribute('data-rendered') === '1') return;
        placeholder.setAttribute('data-rendered', '1');
        
        var cacheKey = type + ':' + id;
        var loadingHTML = createCardHTML(type, id, url, null);
        placeholder.outerHTML = loadingHTML;
        
        var card = document.querySelector('.uc-card[data-type="' + type + '"][data-id="' + id + '"]');
        if (!card) return;
        
        if (cache[cacheKey] && cache[cacheKey].resolved) {
            updateCard(card, cache[cacheKey]);
            return;
        }
        
        if (!cache[cacheKey]) {
            cache[cacheKey] = { resolved: false, success: false, data: null };
        }
        
        fetchData(type, id)
            .then(function(data) {
                cache[cacheKey] = { resolved: true, success: true, data: data };
                document.querySelectorAll('.uc-card[data-type="' + type + '"][data-id="' + id + '"]').forEach(function(c) {
                    updateCard(c, cache[cacheKey]);
                });
            })
            .catch(function(error) {
                console.warn('Unified Card: 获取数据失败 (' + type + ':' + id + ')', error);
                cache[cacheKey] = { resolved: true, success: false, data: { error: '获取数据失败' } };
                document.querySelectorAll('.uc-card[data-type="' + type + '"][data-id="' + id + '"]').forEach(function(c) {
                    updateCard(c, cache[cacheKey]);
                });
            });
    }
    
    function updateCard(card, cached) {
        var type = card.getAttribute('data-type');
        var id = card.getAttribute('data-id');
        var url = card.getAttribute('data-url');
        var newHTML = createCardHTML(type, id, url, cached.success ? cached.data : { error: '获取数据失败' });
        card.outerHTML = newHTML;
    }
    
    function loadAllCards() {
        document.querySelectorAll('.uc-placeholder:not([data-rendered="1"])').forEach(function(el) {
            renderCard(el);
        });
    }
    
    // 事件绑定
    document.addEventListener('click', function(e) {
        var card = e.target.closest('.uc-card');
        if (!card) return;
        var url = card.getAttribute('data-url');
        if (url) window.open(url, '_blank');
    });
    
    document.addEventListener('keydown', function(e) {
        if (e.key !== 'Enter') return;
        var card = e.target.closest('.uc-card');
        if (!card) return;
        var url = card.getAttribute('data-url');
        if (url) window.open(url, '_blank');
    });
    
    // MutationObserver
    var observer = new MutationObserver(function() { loadAllCards(); });
    observer.observe(document.body, { childList: true, subtree: true });
    
    // 初始化
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', loadAllCards);
    } else {
        loadAllCards();
    }
})();
</script>
HTML;
    }
}