<?php
// core/platforms.php

function getInstagram($url) {
    preg_match('/\/(p|reel|tv)\/([a-zA-Z0-9_-]+)\//', $url, $m) or return ['error' => 'Invalid URL'];
    $code = $m[2];
    $json = curl_get("https://www.instagram.com/p/{$code}/?__a=1&__d=dis");
    $data = json_decode($json, true)['items'][0] ?? null;
    if (!$data || empty($data['video_versions'])) return ['error' => 'No video found'];

    $streams = array_map(fn($v) => [
        'url' => $v['url'],
        'quality' => "{$v['width']}x{$v['height']}",
        'type' => 'video/mp4'
    ], $data['video_versions']);

    return [
        'title' => $data['caption']['text'] ?? 'Instagram Video',
        'thumbnail' => $data['image_versions2']['candidates'][0]['url'] ?? '',
        'streams' => $streams
    ];
}

function getYouTube($url) {
    $id = preg_match('/(?:v=|\/)([a-zA-Z0-9_-]{11})/', $url, $m) ? $m[1] : null;
    if (!$id) return ['error' => 'Invalid YouTube URL'];
    parse_str(curl_get("https://www.youtube.com/get_video_info?video_id={$id}&el=embedded"), $info);
    $pr = json_decode($info['player_response'] ?? '', true);
    $formats = array_merge($pr['streamingData']['formats'] ?? [], $pr['streamingData']['adaptiveFormats'] ?? []);
    $streams = array_filter(array_map(fn($f) => $f['url'] ?? null ? [
        'url' => $f['url'],
        'quality' => $f['qualityLabel'] ?? $f['quality'] ?? 'Unknown',
        'type' => $f['mimeType'] ?? 'unknown'
    ] : null, $formats));
    usort($streams, fn($a,$b) => ((int)preg_replace('/\D/', '', $b['quality'])) - ((int)preg_replace('/\D/', '', $a['quality'])));
    return [
        'title' => $pr['videoDetails']['title'] ?? 'YouTube Video',
        'thumbnail' => "https://img.youtube.com/vi/{$id}/maxresdefault.jpg",
        'streams' => $streams
    ];
}

function getTikTok($url) {
    preg_match('#/video/(\d+)#', $url, $m) or return ['error' => 'Invalid TikTok URL'];
    $json = curl_get("https://www.tiktok.com/oembed?url=" . urlencode($url));
    $data = json_decode($json, true);
    if (empty($data['html'])) return ['error' => 'Video not found'];
    preg_match('/src="([^"]+)"/', $data['html'], $s);
    $page = curl_get(html_entity_decode($s[1]));
    preg_match('/"playAddr":"([^"]+)"/', $page, $p) or return ['error' => 'No video URL'];
    return [
        'title' => $data['title'] ?? 'TikTok Video',
        'thumbnail' => $data['thumbnail_url'] ?? '',
        'streams' => [[
            'url' => str_replace('\/', '/', $p[1]),
            'quality' => 'HD',
            'type' => 'video/mp4'
        ]]
    ];
}

function getTwitter($url) {
    preg_match('#/status/(\d+)#', $url, $m) or return ['error' => 'Invalid Twitter URL'];
    $tweetId = $m[1];
    $home = curl_get('https://twitter.com');
    preg_match('/"gt=(\d+)"/', $home, $gt) or return ['error' => 'Guest token failed'];
    $api = curl_get("https://api.twitter.com/2/tweets?ids={$tweetId}&expansions=attachments.media_keys&media.fields=variants,preview_image_url", [
        "Authorization: Bearer AAAAAAAAAAAAAAAAAAAAANRILgAAAAAAnNwIzUejRCOuH5E6I8xnZz4puTs%3D1Zv7ttfk8LF81IUq16cHjhLTvJu4FA33AGWWjCpTnA",
        "x-guest-token: {$gt[1]}"
    ]);
    $data = json_decode($api, true);
    $media = current(array_filter($data['includes']['media'] ?? [], fn($m) => $m['type'] === 'video'));
    if (!$media) return ['error' => 'No video found'];
    $best = array_reduce($media['variants'], fn($c, $v) => ($v['content_type'] === 'video/mp4' && ($v['bit_rate'] ?? 0) > ($c['bit_rate'] ?? 0)) ? $v : $c, []);
    return [
        'title' => $data['data'][0]['text'] ?? 'Twitter Video',
        'thumbnail' => $media['preview_image_url'] ?? '',
        'streams' => [[
            'url' => $best['url'],
            'quality' => ($best['bit_rate'] ?? 0) > 2000000 ? 'HD' : 'SD',
            'type' => 'video/mp4'
        ]]
    ];
}

function getFacebook($url) {
    $page = curl_get(preg_replace('#^https?://(m\.|www\.)?facebook\.com#', 'https://www.facebook.com', $url));
    $hd = $sd = '';
    preg_match('/"hd_src":"([^"]+)"/', $page, $m) and $hd = str_replace('\/', '/', html_entity_decode($m[1]));
    preg_match('/"sd_src":"([^"]+)"/', $page, $m) and $sd = str_replace('\/', '/', html_entity_decode($m[1]));
    if (!$hd && !$sd) return ['error' => 'Video not found'];
    $title = preg_match('/<title[^>]*>([^<]+)</title>/i', $page, $t) ? trim(preg_replace('/\s*\|\s*Facebook$/', '', html_entity_decode($t[1]))) : 'Facebook Video';
    return [
        'title' => $title,
        'thumbnail' => '',
        'streams' => [[
            'url' => $hd ?: $sd,
            'quality' => $hd ? 'HD' : 'SD',
            'type' => 'video/mp4'
        ]]
    ];
}