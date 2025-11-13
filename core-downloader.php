<?php
ini_set('display_errors', 0);
$tempDir = sys_get_temp_dir();
$ffmpegAvailable = is_ffmpeg_available();

function is_ffmpeg_available() {
    exec('ffmpeg -version 2>&1', $output, $code);
    return $code === 0;
}

function curl_get($url, $headers = []) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Mozilla/5.0'
    ] + ($headers ? [CURLOPT_HTTPHEADER => $headers] : []));
    $res = curl_exec($ch);
    curl_close($ch);
    return $res;
}

function download_file($url, $path) {
    $fp = fopen($path, 'wb');
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_FILE => $fp,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 300,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    curl_exec($ch);
    curl_close($ch);
    fclose($fp);
}

if ($_POST['extract_audio'] ?? false) {
    if (!$ffmpegAvailable) die("<script>alert('FFmpeg required!');history.back();</script>");
    $url = $_POST['video_url'] ?? '';
    if (!filter_var($url, FILTER_VALIDATE_URL)) die("Invalid URL");
    $tmpVid = tempnam($tempDir, 'vid_') . '.mp4';
    $tmpAud = tempnam($tempDir, 'aud_') . '.mp3';
    download_file($url, $tmpVid);
    $cmd = "ffmpeg -y -i " . escapeshellarg($tmpVid) . " -vn -ar 44100 -ac 2 -b:a 192k " . escapeshellarg($tmpAud);
    exec($cmd . ' 2>&1', $out, $ret);
    @unlink($tmpVid);
    if ($ret !== 0) { @unlink($tmpAud); die("Audio failed"); }
    header('Content-Type: audio/mpeg');
    header('Content-Disposition: attachment; filename="audio.mp3"');
    readfile($tmpAud);
    @unlink($tmpAud);
    exit;
}

require_once __DIR__ . '/platforms.php';