<?php
require_once 'core/downloader.php';
$platform = 'instagram';
$color = '#e1306c';
$logo = 'assets/img/logo-ig.png';
$title = 'Instagram Video Downloader';
$func = 'getInstagram';

$error = $result = null;
if ($_POST['url'] ?? false) {
    $result = $func($_POST['url']);
    if (isset($result['error'])) { $error = $result['error']; $result = null; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title><?= $title ?></title>
    <link rel="stylesheet" href="assets/css/style.css" />
    <script src="assets/js/main.js" defer></script>
    <style>:root{--accent:<?= $color ?>; --accent-dark:<?= adjustBrightness($color, -20) ?>;}</style>
</head>
<body>
<div class="container">
    <header>
        <a href="index.php"><img src="<?= $logo ?>" alt="<?= $platform ?>" class="logo"></a>
        <h1><?= $title ?></h1>
    </header>

    <div class="tool-card">
        <form method="POST">
            <div class="form-group">
                <input type="text" name="url" placeholder="Paste <?= ucfirst($platform) ?> video URL..." required value="<?= htmlspecialchars($_POST['url']??'') ?>">
            </div>
            <button type="submit" class="btn btn-primary">Fetch Video</button>
        </form>

        <?php if ($error): ?>
            <p style="color:red; margin-top:15px;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if ($result): ?>
            <div class="result">
                <h3><?= htmlspecialchars($result['title']) ?></h3>
                <?php if ($result['thumbnail']): ?>
                    <img src="<?= $result['thumbnail'] ?>" alt="thumb" class="thumbnail">
                <?php endif; ?>
                <ul class="streams">
                    <?php foreach ($result['streams'] as $s): ?>
                        <li class="stream-item">
                            <div>
                                <div class="quality"><?= $s['quality'] ?></div>
                                <div class="type"><?= $s['type'] ?></div>
                            </div>
                            <div>
                                <a href="<?= $s['url'] ?>" class="btn" download>Download</a>
                                <?php if ($ffmpegAvailable): ?>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="video_url" value="<?= $s['url'] ?>">
                                        <button type="submit" name="extract_audio" class="btn btn-audio">Audio</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <a href="index.php">Back to Home</a>
    </footer>
</div>
</body>
</html>

<?php
function adjustBrightness($hex, $steps) {
    $hex = ltrim($hex, '#');
    list($r, $g, $b) = array_map('hexdec', str_split($hex, 2));
    $r = max(0, min(255, $r + $steps));
    $g = max(0, min(255, $g + $steps));
    $b = max(0, min(255, $b + $steps));
    return sprintf("#%02X%02X%02X", $r, $g, $b);
}
?>