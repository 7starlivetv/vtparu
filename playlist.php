<?php
// ---------------- CONFIG ----------------
$jsonFile = 'channel.json';
$reportsFile = 'reports.json'; // Stores the reports
$prefsDir = __DIR__ . '/prefs'; 
$cacheDir = __DIR__ . '/cache';
$cacheTime = 300; // 5 minutes

// Initialize Global Config
if (!file_exists($jsonFile)) {
    $defaultData = ['playlists' => [], 'channels' => []];
    file_put_contents($jsonFile, json_encode($defaultData, JSON_PRETTY_PRINT));
}
$config = json_decode(file_get_contents($jsonFile), true);
if (!$config) $config = ['playlists' => [], 'channels' => []];

$playlists = $config['playlists'] ?? [];
$channels = $config['channels'] ?? [];

// Ensure directories exist
if (!is_dir($cacheDir)) mkdir($cacheDir, 0777, true);
if (!is_dir($prefsDir)) mkdir($prefsDir, 0777, true);

// ---------------- USER PREFERENCE FUNCTIONS ----------------
function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return $_SERVER['HTTP_X_FORWARDED_FOR'];
    return $_SERVER['REMOTE_ADDR'];
}

function getUserPrefs($prefsDir) {
    $ip = getUserIP();
    $file = $prefsDir . '/' . md5($ip) . '.json';
    if (file_exists($file)) return json_decode(file_get_contents($file), true) ?? [];
    return ['playlists' => [], 'channels' => []];
}

function saveUserPrefs($prefsDir, $prefs) {
    $ip = getUserIP();
    $file = $prefsDir . '/' . md5($ip) . '.json';
    file_put_contents($file, json_encode($prefs, JSON_PRETTY_PRINT));
}

$userPrefs = getUserPrefs($prefsDir);

// ---------------- HANDLE POST REQUESTS ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $saveGlobal = false;
    $saveUser = false;
    $msg = 'updated';

    // 1. Add Channel (Global)
    if (isset($_POST['action']) && $_POST['action'] === 'add_channel') {
        $name = trim($_POST['name'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $logo = trim($_POST['logo'] ?? '');
        $group = trim($_POST['group'] ?? 'Custom');
        
        if (!empty($name) && !empty($url)) {
            $config['channels'][] = [
                'id' => uniqid(), 'name' => $name, 'url' => $url, 'logo' => $logo, 'group' => $group
            ];
            $saveGlobal = true;
        }
    }

    // 2. Toggle Playlist (User)
    if (isset($_POST['action']) && $_POST['action'] === 'toggle_playlist') {
        $targetUrl = $_POST['url'] ?? '';
        $userPrefs['playlists'][$targetUrl] = isset($_POST['enabled']);
        $saveUser = true;
    }

    // 3. Toggle Channel (User)
    if (isset($_POST['action']) && $_POST['action'] === 'toggle_channel') {
        $targetId = $_POST['id'] ?? '';
        $userPrefs['channels'][$targetId] = isset($_POST['enabled']);
        $saveUser = true;
    }

    // 4. Submit Report (New Separate Logic)
    if (isset($_POST['action']) && $_POST['action'] === 'submit_report') {
        $rPlaylist = trim($_POST['playlist_name'] ?? 'Unknown');
        $rChannel  = trim($_POST['channel_name'] ?? 'Unknown');
        
        // Load existing reports
        $reports = file_exists($reportsFile) ? json_decode(file_get_contents($reportsFile), true) : [];
        if (!is_array($reports)) $reports = [];

        // Add new report
        $reports[] = [
            'playlist' => $rPlaylist,
            'channel'  => $rChannel,
            'ip'       => getUserIP(),
            'date'     => date('Y-m-d H:i:s')
        ];

        file_put_contents($reportsFile, json_encode($reports, JSON_PRETTY_PRINT));
        $msg = 'reported'; 
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . $msg);
        exit;
    }

    if ($saveGlobal) {
        file_put_contents($jsonFile, json_encode($config, JSON_PRETTY_PRINT));
    }
    if ($saveUser) saveUserPrefs($prefsDir, $userPrefs);

    if ($saveGlobal || $saveUser) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . $msg);
        exit;
    }
}

// ---------------- CLIENT DETECTION ----------------
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$forceM3u = (isset($_GET['ext']) && $_GET['ext'] == 1);
$isBrowser = false;

if (!$forceM3u) {
    if (
        (stripos($userAgent, 'Mozilla') !== false) && 
        (stripos($userAgent, 'Chrome') !== false || stripos($userAgent, 'Safari') !== false || stripos($userAgent, 'Firefox') !== false) &&
        (stripos($userAgent, 'okhttp') === false) && 
        (stripos($userAgent, 'Dalvik') === false) && 
        (stripos($userAgent, 'ExoPlayer') === false) &&
        (stripos($userAgent, 'TiviMate') === false)
    ) {
        $isBrowser = true;
    }
}

// ---------------- BROWSER GUI ----------------
if ($isBrowser) {
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JioStar Exclusive</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Global & Card */
        body { background-color: #050505; color: #fff; font-family: Arial, sans-serif; height: 100vh; overflow: hidden; margin: 0; display: flex; align-items: center; justify-content: center; }
        .exclusive-card { background: #101010; border: 1px solid #333; position: relative; padding: 0; border-radius: 8px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.9); max-width: 500px; width: 90%; z-index: 1; overflow: hidden; }
        .gold-bar { width: 100%; height: 5px; background: linear-gradient(135deg, #bf953f, #fcf6ba, #b38728, #fbf5b7, #aa771c); background-color: #bf953f; display: block; }
        .card-content { padding: 3rem 2rem; }
        h1 { font-weight: 700; font-size: 2.5rem; color: #bf953f; text-transform: uppercase; margin-bottom: 0.5rem; }
        h2 { font-size: 1.1rem; color: #888; border-bottom: 1px solid #333; display: inline-block; padding-bottom: 10px; text-transform: uppercase; margin-bottom: 1.5rem; }
        
        /* Buttons */
        .btn-vip { font-weight: 700; text-transform: uppercase; letter-spacing: 1px; padding: 12px 0; color: #000; background: linear-gradient(135deg, #bf953f, #fcf6ba, #b38728, #fbf5b7, #aa771c); background-color: #bf953f; border: none; border-radius: 2px; width: 100%; display: block; text-align: center; text-decoration: none; margin-bottom: 10px; cursor: pointer; }
        .btn-vip:hover { opacity: 0.9; color: #000; }
        
        .btn-vip-outline { background: transparent; color: #bf953f; border: 1px solid #bf953f; }
        .btn-vip-outline:hover { background: rgba(191, 149, 63, 0.1); color: #bf953f; }
        
        .btn-playlist { background: rgba(255, 255, 255, 0.05); color: #888; border: 1px solid #333; }
        .btn-playlist:hover { border-color: #bf953f; color: #bf953f; }
        
        .btn-report-main { background: transparent; color: #ff4444; border: 1px solid #ff4444; margin-top: 5px; }
        .btn-report-main:hover { background: rgba(255, 68, 68, 0.1); color: #ff6666; }

        /* Modal System */
        .modal-checkbox { display: none; } /* Hidden checkboxes control the modals */
        
        .vip-modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); backdrop-filter: blur(5px); z-index: 1000; display: none; align-items: center; justify-content: center; }
        
        /* Show specific modal when its checkbox is checked */
        #toggle-playlist-modal:checked ~ #modal-playlist { display: flex; }
        #toggle-report-modal:checked ~ #modal-report { display: flex; }

        .vip-modal-content { background: #111; border: 1px solid #bf953f; padding: 20px; border-radius: 8px; width: 95%; max-width: 450px; max-height: 90vh; overflow-y: auto; box-shadow: 0 0 20px rgba(191, 149, 63, 0.2); }
        .vip-input { background: #222; border: 1px solid #444; color: #fff; width: 100%; padding: 8px; margin-bottom: 8px; border-radius: 4px; font-size: 0.9rem; }
        .vip-input:focus { outline: none; border-color: #bf953f; }
        
        /* Lists */
        .list-section { margin-top: 15px; border-top: 1px solid #333; padding-top: 10px; }
        .list-title { color: #bf953f; font-size: 0.8rem; text-transform: uppercase; margin-bottom: 8px; letter-spacing: 1px; }
        .list-item { display: flex; align-items: center; background: #1a1a1a; padding: 8px; margin-bottom: 5px; border-radius: 4px; border: 1px solid #222; }
        .list-item.disabled { opacity: 0.5; border-color: #333; }
        .switch-form { margin-right: 10px; display: flex; align-items: center; }
        .form-check-input { width: 1.2em; height: 1.2em; background-color: #333; border-color: #555; cursor: pointer; }
        .form-check-input:checked { background-color: #bf953f; border-color: #bf953f; }
        .list-info { font-size: 0.9rem; color: #eee; flex-grow: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        /* Notification */
        .notification { position: fixed; top: 20px; left: 50%; transform: translateX(-50%); background: #bf953f; color: #000; padding: 10px 20px; border-radius: 4px; font-weight: bold; z-index: 2000; display: none; box-shadow: 0 5px 15px rgba(0,0,0,0.5); }
    </style>
</head>
<body>

    <div id="status-msg" class="notification"></div>

    <input type="checkbox" id="toggle-playlist-modal" class="modal-checkbox" '.(isset($_GET['msg']) && $_GET['msg']=='updated' ? 'checked' : '').'>
    <input type="checkbox" id="toggle-report-modal" class="modal-checkbox" '.(isset($_GET['msg']) && $_GET['msg']=='reported' ? 'checked' : '').'>

    <div class="exclusive-card">
        <div class="gold-bar"></div>
        <div class="card-content text-center">
            
            <div class="mb-4 d-inline-block">
                <svg width="100" height="100" viewBox="0 0 100 100">
                    <circle cx="50" cy="50" r="48" stroke="#bf953f" stroke-width="2" fill="none" />
                    <text x="50%" y="60%" text-anchor="middle" fill="#bf953f" font-weight="bold" font-family="serif" font-size="60">S</text>
                </svg>
            </div>

            <div class="mb-4">
                <h1>JioStar</h1>
                <h2>Premium Access Only</h2>
                <p class="small text-white-50 px-2">
                    We apologize, but this stream is reserved for members of the exclusive tier. [COPY THIS URL AND PAST OTT OR TIVIMATE]
                </p>
            </div>

            <div class="d-grid gap-2">
                <div class="d-flex flex-column flex-sm-row gap-2">
                    <a class="btn btn-vip" href="https://www.youtube.com/@servertvhub" target="_blank">Subscribe</a>
                    <a class="btn btn-vip btn-vip-outline" href="https://t.me/+4Cv_8nvY9hhhMzM9" target="_blank">Telegram</a>
                </div>
                
                <label for="toggle-playlist-modal" class="btn btn-vip btn-playlist">
                    <span class="me-2">❖</span> Custom Playlist
                </label>
                
                <label for="toggle-report-modal" class="btn btn-vip btn-report-main">
                    ⚠️ Report Issue
                </label>
            </div>
        </div>
    </div>

    <div id="modal-playlist" class="vip-modal-overlay">
        <div class="vip-modal-content">
            <h5 style="color: #bf953f; text-transform: uppercase; margin-bottom: 15px; text-align: center;">Manage Content</h5>
            
            <form method="POST" class="mb-3">
                <input type="hidden" name="action" value="add_channel">
                <input type="text" name="name" class="vip-input" placeholder="New Channel Name" required>
                <input type="text" name="url" class="vip-input" placeholder="Stream URL" required>
                <input type="text" name="logo" class="vip-input" placeholder="Logo URL (Optional)">
                <button type="submit" class="btn btn-vip py-2" style="font-size:0.9rem;">+ Add Channel</button>
            </form>

            <div class="list-section">
                <div class="list-title">Playlists (Tick to Enable)</div>';
                if (empty($playlists)) echo '<p class="text-muted small">No playlists.</p>';
                else {
                    foreach ($playlists as $p) {
                        $pUrl = $p['url'];
                        $isEnabled = isset($userPrefs['playlists'][$pUrl]) ? $userPrefs['playlists'][$pUrl] : true;
                        $checked = $isEnabled ? 'checked' : '';
                        $class = $isEnabled ? '' : 'disabled';
                        echo '<div class="list-item '.$class.'">
                                <form method="POST" class="switch-form">
                                    <input type="hidden" name="action" value="toggle_playlist">
                                    <input type="hidden" name="url" value="'.$pUrl.'">
                                    <input type="checkbox" name="enabled" class="form-check-input" onchange="this.form.submit()" '.$checked.'>
                                </form>
                                <span class="list-info">'.htmlspecialchars($p['name']).'</span>
                              </div>';
                    }
                }
    echo '  </div>

            <div class="list-section">
                <div class="list-title">My Channels (Tick to Enable)</div>';
                if (empty($channels)) echo '<p class="text-muted small">No channels.</p>';
                else {
                    foreach (array_reverse($channels) as $c) {
                        $cId = $c['id'];
                        $isEnabled = isset($userPrefs['channels'][$cId]) ? $userPrefs['channels'][$cId] : true;
                        $checked = $isEnabled ? 'checked' : '';
                        $class = $isEnabled ? '' : 'disabled';
                        echo '<div class="list-item '.$class.'">
                                <form method="POST" class="switch-form">
                                    <input type="hidden" name="action" value="toggle_channel">
                                    <input type="hidden" name="id" value="'.$cId.'">
                                    <input type="checkbox" name="enabled" class="form-check-input" onchange="this.form.submit()" '.$checked.'>
                                </form>
                                <span class="list-info">'.htmlspecialchars($c['name']).'</span>
                              </div>';
                    }
                }
    echo '  </div>
            
            <label for="toggle-playlist-modal" class="btn btn-sm btn-link text-secondary w-100 mt-2" style="text-decoration:none;">Close</label>
        </div>
    </div>

    <div id="modal-report" class="vip-modal-overlay">
        <div class="vip-modal-content">
            <h5 style="color: #ff4444; text-transform: uppercase; margin-bottom: 15px; text-align: center;">Report Broken Channel</h5>
            
            <p class="small text-secondary text-center mb-3">Please provide details about the content that is not working.</p>

            <form method="POST">
                <input type="hidden" name="action" value="submit_report">
                
                <label class="small text-muted mb-1">Playlist Name</label>
                <input type="text" name="playlist_name" class="vip-input" placeholder="e.g. JioStar or Zee5" required>
                
                <label class="small text-muted mb-1">Channel Name</label>
                <input type="text" name="channel_name" class="vip-input" placeholder="e.g. Sports HD 1" required>

                <button type="submit" class="btn btn-vip py-2 mt-3" style="background:#ff4444; border:none; color:#fff;">Submit Report</button>
            </form>
            
            <label for="toggle-report-modal" class="btn btn-sm btn-link text-secondary w-100 mt-2" style="text-decoration:none;">Cancel</label>
        </div>
    </div>
    
    <script>
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has("msg")) {
            const msgBox = document.getElementById("status-msg");
            const type = urlParams.get("msg");
            
            if(type === "reported") {
                msgBox.innerText = "⚠️ Report Sent Successfully!";
                msgBox.style.background = "#ff4444";
                msgBox.style.color = "#fff";
            } else {
                msgBox.innerText = "✅ Saved Successfully!";
                msgBox.style.background = "#bf953f";
                msgBox.style.color = "#000";
            }
            
            msgBox.style.display = "block";
            
            // Clean URL after 2.5 seconds
            setTimeout(() => {
                window.location.href = window.location.pathname; 
            }, 2500);
        }
    </script>
</body>
</html>';
    exit;
}

// ---------------- M3U GENERATION ----------------
function fetch_remote_playlist($url, $cacheDir, $cacheTime, $headers) {
    $cacheFile = $cacheDir . '/' . md5($url) . '.m3u';
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTime) return file_get_contents($cacheFile);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, trim($url));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $data = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code === 200 && $data) {
        file_put_contents($cacheFile, $data);
        return $data;
    }
    return "";
}

while (ob_get_level()) ob_end_clean();
ob_start();
echo "#EXTM3U\n\n";

$headers = ['User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/108.0.0.0 Safari/537.36', 'Referer: https://www.google.com/'];
$catchup = 'catchup-type="append" catchup-days="8" catchup-source="&begin={utc}&end={utcend}"';
$dummy = "http://localhost/separator.ts";

// Playlists
foreach ($playlists as $p) {
    if (isset($userPrefs['playlists'][$p['url']]) && !$userPrefs['playlists'][$p['url']]) continue;
    if ($p['url']) {
        $sep = "-------- {$p['name']} --------";
        echo "#EXTINF:-1 tvg-logo=\"\" group-title=\"Sections\",\"$sep\",$sep\n$dummy\n\n";
        $content = fetch_remote_playlist($p['url'], $cacheDir, $cacheTime, $headers);
        $content = preg_replace("/#EXTM3U\s*/i", "", $content);
        $content = preg_replace_callback('/#EXTINF:(-?\d+)(.*?),(.+)/i', function($m) use ($p, $catchup) {
            $a = $m[2]; $g = $p['group']??'Others'; $l = $p['logo']??'';
            if (stripos($a, 'group-title=') === false && $g) $a .= " group-title=\"$g\"";
            if (stripos($a, 'tvg-logo=') === false && $l) $a .= " tvg-logo=\"$l\"";
            if (stripos($a, 'catchup-') === false) $a .= " $catchup";
            return "#EXTINF:{$m[1]}{$a},{$m[3]}";
        }, $content);
        echo $content . "\n";
    }
}

// Channels
$hasActive = false;
foreach ($channels as $c) {
    if (!isset($userPrefs['channels'][$c['id']]) || $userPrefs['channels'][$c['id']]) { $hasActive = true; break; }
}
if ($hasActive) {
    echo "#EXTINF:-1 tvg-logo=\"\" group-title=\"Sections\",\"-------- Local Channels --------\",-------- Local Channels --------\n$dummy\n\n";
    foreach ($channels as $c) {
        if (isset($userPrefs['channels'][$c['id']]) && !$userPrefs['channels'][$c['id']]) continue;
        $tId = $c['id'] ?? $c['name'];
        echo "#EXTINF:-1 tvg-id=\"$tId\" tvg-logo=\"{$c['logo']}\" group-title=\"{$c['group']}\" $catchup,{$c['name']}\n{$c['url']}\n\n";
    }
}

$output = ob_get_clean();
header("Content-Type: audio/mpegurl");
header("Content-Disposition: attachment; filename=playlist.m3u");
header("Content-Length: " . strlen($output));
echo $output;
exit;
?>