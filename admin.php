<?php
session_start();

// CONFIG
$jsonFile    = 'channel.json';
$adminFile   = 'admin.json';
$reportsFile = 'reports.json'; // New Config

// Load or create channel.json
if (!file_exists($jsonFile)) {
    file_put_contents($jsonFile, json_encode(["playlists" => [], "channels" => []], JSON_PRETTY_PRINT));
}
$data = json_decode(file_get_contents($jsonFile), true);

// Load or create admin.json
if (!file_exists($adminFile)) {
    file_put_contents($adminFile, json_encode(["username" => "admin", "password" => "password123"], JSON_PRETTY_PRINT));
}
$admin = json_decode(file_get_contents($adminFile), true);

// Load or create reports.json
if (!file_exists($reportsFile)) {
    file_put_contents($reportsFile, json_encode([], JSON_PRETTY_PRINT));
}
$reportsData = json_decode(file_get_contents($reportsFile), true);
// Ensure it's an array (handle empty file case)
if (!is_array($reportsData)) { $reportsData = []; }

// ---------- LOGIN ----------
if (isset($_POST['login'])) {
    $u = $_POST['username'] ?? '';
    $p = $_POST['password'] ?? '';
    if ($u === $admin['username'] && $p === $admin['password']) {
        $_SESSION['admin'] = true;
        header("Location: admin.php");
        exit;
    } else {
        $error = "❌ Invalid username or password";
    }
}

// ---------- LOGOUT ----------
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

// Protect Admin Panel
if (!isset($_SESSION['admin'])) {
    ?>
    <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal | Login</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            height: 100vh;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 1.5rem;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
            padding: 2rem;
            width: 100%;
            max-width: 400px;
        }
        .card-header {
            border-bottom: none;
            background: transparent;
            padding-bottom: 1.5rem;
        }
        .card-header h3 { color: #fff; font-weight: 600; letter-spacing: 1px; }
        .card-header p { color: rgba(255, 255, 255, 0.6); font-size: 0.9rem; margin-bottom: 0; }
        .input-group-text {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-right: none;
            color: #fff;
        }
        .form-control {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-left: none;
            color: #fff;
            height: 50px;
        }
        .form-control:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.5);
            box-shadow: none;
            color: #fff;
        }
        .form-control::placeholder { color: rgba(255, 255, 255, 0.5); }
        .btn-login {
            background: linear-gradient(45deg, #4776E6, #8E54E9);
            border: none;
            height: 50px;
            border-radius: 50px;
            font-weight: 600;
            letter-spacing: 1px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(142, 84, 233, 0.4);
            background: linear-gradient(45deg, #4776E6, #8E54E9);
            color: #fff;
        }
        .alert-danger {
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: #ff8b94;
            border-radius: 0.75rem;
        }
    </style>
</head>
<body>
    <div class="container d-flex justify-content-center">
        <div class="login-card">
            <div class="card-header text-center">
                <div class="mb-3">
                    <i class="bi bi-shield-lock-fill text-primary" style="font-size: 3rem;"></i>
                </div>
                <h3>Admin Portal</h3>
                <p>Please enter your credentials</p>
            </div>
            
            <div class="card-body p-0">
                <?php if (!empty($error)) echo "<div class='alert alert-danger text-center py-2 mb-4'> <i class='bi bi-exclamation-circle me-2'></i> $error</div>"; ?>
                
                <form method="post">
                    <div class="input-group mb-3">
                        <span class="input-group-text rounded-start-4 ps-3"><i class="bi bi-person"></i></span>
                        <input type="text" name="username" class="form-control rounded-end-4" placeholder="Username" required autofocus autocomplete="off">
                    </div>
                    <div class="input-group mb-4">
                        <span class="input-group-text rounded-start-4 ps-3"><i class="bi bi-key"></i></span>
                        <input type="password" name="password" class="form-control rounded-end-4" placeholder="Password" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary btn-login w-100 mt-2">LOGIN <i class="bi bi-arrow-right ms-2"></i></button>
                </form>
            </div>
            <div class="text-center mt-4">
                <small style="color: rgba(255,255,255,0.4);">© 2025 Your Company</small>
            </div>
        </div>
    </div>
</body>
</html>
    <?php
    exit;
}

// ------------------ ADMIN PANEL CODE ------------------

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- PLAYLIST ACTIONS ---
    if (isset($_POST['add_playlist'])) {
        $data['playlists'][] = ["name" => $_POST['name'], "url" => $_POST['url']];
        file_put_contents($jsonFile, json_encode($data, JSON_PRETTY_PRINT));
        header("Location: admin.php"); exit;
    }
    if (isset($_POST['delete_playlist'])) {
        $id = intval($_POST['id']);
        if (isset($data['playlists'][$id])) {
            unset($data['playlists'][$id]);
            $data['playlists'] = array_values($data['playlists']);
            file_put_contents($jsonFile, json_encode($data, JSON_PRETTY_PRINT));
        }
    }
    if (isset($_POST['save_update_playlist'])) {
        $id = intval($_POST['id']);
        if (isset($data['playlists'][$id])) {
            $data['playlists'][$id] = ["name" => $_POST['name'], "url" => $_POST['url']];
            file_put_contents($jsonFile, json_encode($data, JSON_PRETTY_PRINT));
            header("Location: admin.php"); exit;
        }
    }

    // --- CHANNEL ACTIONS ---
    if (isset($_POST['add_channel'])) {
        $data['channels'][] = [
            "name"    => $_POST['name'], "url"     => $_POST['url'], "group"   => $_POST['group'],
            "logo"    => $_POST['logo'], "catchup" => $_POST['catchup']
        ];
        file_put_contents($jsonFile, json_encode($data, JSON_PRETTY_PRINT));
        header("Location: admin.php"); exit;
    }
    if (isset($_POST['delete_channel'])) {
        $id = intval($_POST['id']);
        if (isset($data['channels'][$id])) {
            unset($data['channels'][$id]);
            $data['channels'] = array_values($data['channels']);
            file_put_contents($jsonFile, json_encode($data, JSON_PRETTY_PRINT));
        }
    }
    if (isset($_POST['save_update_channel'])) {
        $id = intval($_POST['id']);
        if (isset($data['channels'][$id])) {
            $data['channels'][$id] = [
                "name" => $_POST['name'], "url" => $_POST['url'], "group" => $_POST['group'],
                "logo" => $_POST['logo'], "catchup"=> $_POST['catchup']
            ];
            file_put_contents($jsonFile, json_encode($data, JSON_PRETTY_PRINT));
            header("Location: admin.php"); exit;
        }
    }

    // --- REPORT ACTIONS (SOLVE / REJECT) ---
    // Both actions essentially remove the report from the list
    if (isset($_POST['solve_report']) || isset($_POST['reject_report'])) {
        $id = intval($_POST['id']);
        if (isset($reportsData[$id])) {
            unset($reportsData[$id]);
            // Re-index array
            $reportsData = array_values($reportsData);
            file_put_contents($reportsFile, json_encode($reportsData, JSON_PRETTY_PRINT));
        }
        // Return to reports tab
        header("Location: admin.php?tab=reports"); 
        exit;
    }
}

// If update mode, load channel/playlist
$editPlaylist = null;
if (isset($_GET['edit_playlist'])) {
    $id = intval($_GET['edit_playlist']);
    if (isset($data['playlists'][$id])) {
        $editPlaylist = $data['playlists'][$id];
        $editPlaylist['id'] = $id;
    }
}

$editChannel = null;
if (isset($_GET['edit_channel'])) {
    $id = intval($_GET['edit_channel']);
    if (isset($data['channels'][$id])) {
        $editChannel = $data['channels'][$id];
        $editChannel['id'] = $id;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stream Admin Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-dark: #0f172a;
            --bg-panel: rgba(30, 41, 59, 0.7);
            --accent-color: #6366f1; /* Indigo */
            --accent-hover: #4f46e5;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --glass-border: 1px solid rgba(255, 255, 255, 0.1);
        }

        body {
            background-color: var(--bg-dark);
            background-image: radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.15) 0px, transparent 50%),
                              radial-gradient(at 100% 100%, rgba(168, 85, 247, 0.15) 0px, transparent 50%);
            background-attachment: fixed;
            color: var(--text-main);
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
        }

        /* Glassmorphism Cards */
        .glass-panel {
            background: var(--bg-panel);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: var(--glass-border);
            border-radius: 16px;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            padding: 2rem;
            border-right: var(--glass-border);
            z-index: 1000;
        }

        .main-content {
            margin-left: 260px;
            padding: 2rem;
        }

        /* Navigation Links */
        .nav-link {
            color: var(--text-muted);
            padding: 0.8rem 1rem;
            border-radius: 10px;
            transition: all 0.3s ease;
            margin-bottom: 0.5rem;
        }

        .nav-link:hover, .nav-link.active {
            background: rgba(99, 102, 241, 0.2);
            color: #fff;
            transform: translateX(5px);
        }

        /* Tables */
        .table-custom {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
        }

        .table-custom th {
            color: var(--text-muted);
            font-weight: 600;
            border: none;
            padding: 1rem;
            background: transparent;
        }

        .table-custom td {
            background: rgba(30, 41, 59, 0.5);
            padding: 1rem;
            vertical-align: middle;
            border: none;
            color: var(--text-main);
        }

        .table-custom tr td:first-child { border-radius: 10px 0 0 10px; }
        .table-custom tr td:last-child { border-radius: 0 10px 10px 0; }
        
        .table-custom tr { transition: transform 0.2s; }
        .table-custom tr:hover { transform: scale(1.01); }

        /* Forms */
        .form-control {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255,255,255,0.1);
            color: white;
            padding: 0.8rem;
            border-radius: 8px;
        }
        .form-control:focus {
            background: rgba(15, 23, 42, 0.8);
            border-color: var(--accent-color);
            box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.25);
            color: white;
        }

        /* Utilities */
        .text-truncate-custom {
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: inline-block;
            vertical-align: middle;
        }
        
        .btn-gradient {
            background: linear-gradient(135deg, var(--accent-color), #818cf8);
            border: none;
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
        }
        .btn-gradient:hover {
            box-shadow: 0 0 15px rgba(99, 102, 241, 0.5);
            color: white;
        }

        /* Report Badges */
        .badge-report-channel { background: rgba(59, 130, 246, 0.2); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.3); }
        .badge-report-playlist { background: rgba(168, 85, 247, 0.2); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.3); }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar { width: 80px; padding: 1rem 0.5rem; }
            .sidebar .nav-text { display: none; }
            .main-content { margin-left: 80px; padding: 1rem; }
            .text-truncate-custom { max-width: 100px; }
        }
    </style>
</head>
<body>

    <div class="sidebar glass-panel rounded-0 border-top-0 border-bottom-0 border-start-0">
        <div class="d-flex align-items-center mb-5 px-2">
            <i class="bi bi-broadcast-pin fs-2 text-primary me-2"></i>
            <span class="fs-4 fw-bold nav-text">Admin</span>
        </div>
        
        <ul class="nav flex-column nav-pills" id="adminTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link w-100 text-start active" id="channels-tab" data-bs-toggle="pill" data-bs-target="#channels" type="button">
                    <i class="bi bi-tv me-2"></i> <span class="nav-text">Channels</span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link w-100 text-start" id="playlists-tab" data-bs-toggle="pill" data-bs-target="#playlists" type="button">
                    <i class="bi bi-collection-play me-2"></i> <span class="nav-text">Playlists</span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link w-100 text-start" id="reports-tab" data-bs-toggle="pill" data-bs-target="#reports" type="button">
                    <i class="bi bi-flag me-2"></i> <span class="nav-text">Reports</span>
                    <?php if(count($reportsData) > 0): ?>
                        <span class="badge bg-danger rounded-pill float-end mt-1"><?= count($reportsData) ?></span>
                    <?php endif; ?>
                </button>
            </li>
        </ul>

        <div class="mt-auto position-absolute bottom-0 mb-4 px-2">
            <a href="?logout=1" class="btn btn-outline-danger w-100 d-flex align-items-center justify-content-center">
                <i class="bi bi-box-arrow-left"></i> <span class="nav-text ms-2">Logout</span>
            </a>
        </div>
    </div>

    <div class="main-content">
        
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h2 class="fw-bold m-0">Dashboard</h2>
                <p class="text-muted m-0">Manage your stream assets & reports</p>
            </div>
            <div class="d-flex gap-3">
               </div>
        </div>

        <?php if ($editPlaylist || $editChannel): ?>
        <div class="alert glass-panel border-warning d-flex align-items-center mb-4" role="alert">
            <i class="bi bi-pencil-square fs-4 text-warning me-3"></i>
            <div class="flex-grow-1">
                <h5 class="alert-heading text-warning mb-1">Editing Mode Active</h5>
                <p class="mb-0 text-muted small">You are currently modifying a specific item. Finish saving to return to standard view.</p>
            </div>
        </div>
        <?php endif; ?>

        <div class="tab-content" id="adminTabsContent">
            
            <div class="tab-pane fade show active" id="channels" role="tabpanel">
                <div class="glass-panel p-4 mb-5">
                    <h5 class="mb-3 text-primary"><i class="bi bi-plus-circle-dotted me-2"></i><?= $editChannel ? 'Update Channel' : 'New Channel' ?></h5>
                    <form method="post" class="row g-3">
                        <?php if ($editChannel): ?><input type="hidden" name="id" value="<?= $editChannel['id'] ?>"><?php endif; ?>
                        
                        <div class="col-md-6">
                            <input type="text" name="name" class="form-control" placeholder="Channel Name" value="<?= $editChannel ? htmlspecialchars($editChannel['name']) : '' ?>" required>
                        </div>
                        <div class="col-md-6">
                            <input type="text" name="group" class="form-control" placeholder="Group / Category" value="<?= $editChannel ? htmlspecialchars($editChannel['group']) : '' ?>">
                        </div>
                        <div class="col-12">
                            <div class="input-group">
                                <span class="input-group-text bg-dark border-secondary text-light"><i class="bi bi-link-45deg"></i></span>
                                <input type="text" name="url" class="form-control" placeholder="Stream URL (m3u8/ts)" value="<?= $editChannel ? htmlspecialchars($editChannel['url']) : '' ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <input type="text" name="logo" class="form-control" placeholder="Logo URL" value="<?= $editChannel ? htmlspecialchars($editChannel['logo']) : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <input type="text" name="catchup" class="form-control" placeholder="Catchup Days" value="<?= $editChannel ? htmlspecialchars($editChannel['catchup']) : '' ?>">
                        </div>
                        
                        <div class="col-12 text-end mt-4">
                            <?php if ($editChannel): ?>
                                <a href="admin.php" class="btn btn-outline-light me-2">Cancel</a>
                                <button type="submit" name="save_update_channel" class="btn btn-warning">Save Changes</button>
                            <?php else: ?>
                                <button type="submit" name="add_channel" class="btn btn-gradient">Create Channel</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="fw-bold">Active Channels</h4>
                    <span class="badge bg-primary bg-opacity-25 text-primary px-3 py-2 rounded-pill"><?= count($data['channels']) ?> Items</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>Logo</th>
                                <th>Name</th>
                                <th>Group</th>
                                <th>Stream URL</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data['channels'] as $i => $ch): ?>
                            <tr>
                                <td width="60">
                                    <?php if ($ch['logo']): ?>
                                        <img src="<?= htmlspecialchars($ch['logo']) ?>" class="rounded bg-light" style="height:35px; width:35px; object-fit:contain;">
                                    <?php else: ?>
                                        <div class="rounded bg-secondary d-flex align-items-center justify-content-center" style="height:35px; width:35px;"><i class="bi bi-image"></i></div>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-bold"><?= htmlspecialchars($ch['name']) ?></td>
                                <td><span class="badge bg-secondary bg-opacity-50 text-light fw-normal"><?= htmlspecialchars($ch['group']) ?></span></td>
                                <td>
                                    <span class="text-truncate-custom text-muted" title="<?= htmlspecialchars($ch['url']) ?>"><?= htmlspecialchars($ch['url']) ?></span>
                                    <button class="btn btn-link btn-sm text-secondary p-0 ms-1" onclick="copyToClipboard('<?= htmlspecialchars($ch['url']) ?>')"><i class="bi bi-copy"></i></button>
                                </td>
                                <td class="text-end">
                                    <a href="admin.php?edit_channel=<?= $i ?>" class="btn btn-icon btn-sm text-warning"><i class="bi bi-pencil-fill"></i></a>
                                    <form method="post" style="display:inline-block;">
                                        <input type="hidden" name="id" value="<?= $i ?>">
                                        <button type="submit" name="delete_channel" class="btn btn-icon btn-sm text-danger border-0 bg-transparent" onclick="return confirm('Delete this channel?')"><i class="bi bi-trash-fill"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tab-pane fade" id="playlists" role="tabpanel">
                <div class="glass-panel p-4 mb-5">
                    <h5 class="mb-3 text-info"><i class="bi bi-plus-circle-dotted me-2"></i><?= $editPlaylist ? 'Update Playlist' : 'New Playlist' ?></h5>
                    <form method="post" class="row g-3">
                        <?php if ($editPlaylist): ?><input type="hidden" name="id" value="<?= $editPlaylist['id'] ?>"><?php endif; ?>
                        
                        <div class="col-md-5">
                            <input type="text" name="name" class="form-control" placeholder="Playlist Name" value="<?= $editPlaylist ? htmlspecialchars($editPlaylist['name']) : '' ?>" required>
                        </div>
                        <div class="col-md-5">
                            <input type="text" name="url" class="form-control" placeholder="http://domain.com/playlist.m3u" value="<?= $editPlaylist ? htmlspecialchars($editPlaylist['url']) : '' ?>" required>
                        </div>
                        <div class="col-md-2">
                             <?php if ($editPlaylist): ?>
                                <button type="submit" name="save_update_playlist" class="btn btn-warning w-100">Save</button>
                            <?php else: ?>
                                <button type="submit" name="add_playlist" class="btn btn-info text-white w-100">Add</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <h4 class="fw-bold mb-3">Managed Playlists</h4>
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Source URL</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data['playlists'] as $i => $pl): ?>
                            <tr>
                                <td class="text-muted">#<?= $i ?></td>
                                <td class="fw-bold text-info"><?= htmlspecialchars($pl['name']) ?></td>
                                <td>
                                    <a href="<?= htmlspecialchars($pl['url']) ?>" target="_blank" class="text-decoration-none text-muted">
                                        <i class="bi bi-box-arrow-up-right me-1"></i> Open Link
                                    </a>
                                </td>
                                <td class="text-end">
                                    <a href="admin.php?edit_playlist=<?= $i ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    <form method="post" style="display:inline-block;">
                                        <input type="hidden" name="id" value="<?= $i ?>">
                                        <button type="submit" name="delete_playlist" class="btn btn-sm btn-outline-danger ms-1" onclick="return confirm('Delete?')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tab-pane fade" id="reports" role="tabpanel">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="fw-bold text-danger"><i class="bi bi-exclamation-triangle me-2"></i>User Reports</h4>
                    <span class="badge bg-danger bg-opacity-25 text-danger px-3 py-2 rounded-pill"><?= count($reportsData) ?> Pending</span>
                </div>

                <?php if(empty($reportsData)): ?>
                    <div class="glass-panel p-5 text-center text-muted">
                        <i class="bi bi-check-circle-fill fs-1 text-success mb-3"></i>
                        <h5>All Clear!</h5>
                        <p>No pending reports at the moment.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Target Channel</th>
                                    <th>Details / URL</th>
                                    <th>Reporter Info</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportsData as $i => $r): ?>
                                <?php 
                                    // Determine type based on keys in JSON
                                    $isPlaylist = isset($r['playlist']); 
                                ?>
                                <tr>
                                    <td>
                                        <?php if($isPlaylist): ?>
                                            <span class="badge badge-report-playlist rounded-pill">Playlist Issue</span>
                                        <?php else: ?>
                                            <span class="badge badge-report-channel rounded-pill">Broken Link</span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($r['channel'] ?? 'Unknown') ?></div>
                                        <?php if($isPlaylist): ?>
                                            <small class="text-muted">In: <?= htmlspecialchars($r['playlist']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td>
                                        <?php if(isset($r['url'])): ?>
                                            <div class="text-truncate-custom text-muted" title="<?= htmlspecialchars($r['url']) ?>">
                                                <?= htmlspecialchars($r['url']) ?>
                                            </div>
                                            <button class="btn btn-link btn-sm text-secondary p-0 ms-1" onclick="copyToClipboard('<?= htmlspecialchars($r['url']) ?>')"><i class="bi bi-copy"></i></button>
                                        <?php else: ?>
                                            <span class="text-muted fst-italic">No URL provided</span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td>
                                        <div style="font-size:0.85rem;">IP: <?= htmlspecialchars($r['ip'] ?? 'N/A') ?></div>
                                        <div class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($r['date'] ?? '') ?></div>
                                    </td>
                                    
                                    <td class="text-end">
                                        <form method="post" class="d-flex gap-2 justify-content-end">
                                            <input type="hidden" name="id" value="<?= $i ?>">
                                            
                                            <button type="submit" name="solve_report" class="btn btn-sm btn-success d-flex align-items-center" title="Mark as Solved">
                                                <i class="bi bi-check-lg me-1"></i> Solve
                                            </button>
                                            
                                            <button type="submit" name="reject_report" class="btn btn-sm btn-danger d-flex align-items-center" title="Reject Report">
                                                <i class="bi bi-x-lg me-1"></i> Reject
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div> </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Simple helper to copy text
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                alert('URL copied to clipboard!');
            }, function(err) {
                console.error('Async: Could not copy text: ', err);
            });
        }

        // Logic to keep the correct tab open if PHP reloads the page
        document.addEventListener("DOMContentLoaded", function() {
            const urlParams = new URLSearchParams(window.location.search);
            
            // Check for edit modes
            if(urlParams.has('edit_playlist')) {
                new bootstrap.Tab(document.querySelector('#playlists-tab')).show();
            } else if (urlParams.has('edit_channel')) {
                new bootstrap.Tab(document.querySelector('#channels-tab')).show();
            } 
            // Check for specific tab request (e.g. after solving a report)
            else if (urlParams.get('tab') === 'reports') {
                new bootstrap.Tab(document.querySelector('#reports-tab')).show();
            }
        });
    </script>
</body>
</html>