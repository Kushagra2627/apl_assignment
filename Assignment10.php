<?php
// ─────────────────────────────────────────────────────────────
//  SESSION & DATABASE
// ─────────────────────────────────────────────────────────────
session_start();

// ── Change these to your InfinityFree database details ──────
$db_host = getenv('DB_HOST') ?: "sql.infinityfree.com";   // InfinityFree MySQL host
$db_user = getenv('DB_USER') ?: "epiz_XXXXXXX";           // Your InfinityFree DB username
$db_pass = getenv('DB_PASS') ?: "YOUR_DB_PASSWORD";        // Your DB password
$db_name = getenv('DB_NAME') ?: "epiz_XXXXXXX_conf_db";   // Your full DB name

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("<div style='padding:20px;color:red;'>Database Connection Failed: " . $conn->connect_error . "</div>");
}
$conn->set_charset("utf8mb4");

// ─────────────────────────────────────────────────────────────
//  LOGOUT
// ─────────────────────────────────────────────────────────────
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// ─────────────────────────────────────────────────────────────
//  AUTH MESSAGES
// ─────────────────────────────────────────────────────────────
$auth_message = "";
$auth_type    = "";   // "success" | "error"
$open_modal   = false;
$active_tab   = "login";  // "login" | "register"

// ─── REGISTRATION ────────────────────────────────────────────
if (isset($_POST['action']) && $_POST['action'] === 'register') {
    $open_modal  = true;
    $active_tab  = "register";

    $first_name = trim($conn->real_escape_string($_POST['first_name']));
    $last_name  = trim($conn->real_escape_string($_POST['last_name']));
    $email      = trim($conn->real_escape_string($_POST['email']));
    $contact    = trim($conn->real_escape_string($_POST['contact']));
    $gender     = $conn->real_escape_string($_POST['gender']);
    $education  = trim($conn->real_escape_string($_POST['education']));
    $role       = $conn->real_escape_string($_POST['role']);
    $state      = trim($conn->real_escape_string($_POST['state']));
    $city       = trim($conn->real_escape_string($_POST['city']));
    $password   = $_POST['password'];
    $confirm_pw = $_POST['confirm_password'];

    // Validation
    $errors = [];
    if (empty($first_name) || empty($last_name)) $errors[] = "Full name is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))  $errors[] = "Invalid email address.";
    if (!preg_match('/^[0-9]{10}$/', $contact))      $errors[] = "Contact must be 10 digits.";
    if (strlen($password) < 6)                       $errors[] = "Password must be at least 6 characters.";
    if ($password !== $confirm_pw)                   $errors[] = "Passwords do not match.";
    if (empty($education) || empty($state) || empty($city)) $errors[] = "Education, State and City are required.";

    if (empty($errors)) {
        // Check duplicate email
        $chk = $conn->query("SELECT id FROM users WHERE email='$email' LIMIT 1");
        if ($chk->num_rows > 0) {
            $auth_message = "An account with this email already exists. Please login.";
            $auth_type    = "error";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users
                        (first_name, last_name, email, password, contact, gender, education, role, state, city)
                    VALUES
                        ('$first_name','$last_name','$email','$hashed','$contact','$gender','$education','$role','$state','$city')";
            if ($conn->query($sql)) {
                $auth_message = "Registration successful! You can now log in.";
                $auth_type    = "success";
                $active_tab   = "login";
            } else {
                $auth_message = "Registration failed. Please try again.";
                $auth_type    = "error";
            }
        }
    } else {
        $auth_message = implode("<br>• ", array_merge([""], $errors));
        $auth_type    = "error";
    }
}

// ─── LOGIN ──────────────────────────────────────────────────
if (isset($_POST['action']) && $_POST['action'] === 'login') {
    $open_modal = true;
    $active_tab = "login";

    $email    = trim($conn->real_escape_string($_POST['email']));
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $auth_message = "Email and Password are required.";
        $auth_type    = "error";
    } else {
        $res = $conn->query("SELECT * FROM users WHERE email='$email' LIMIT 1");
        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id']    = $row['id'];
                $_SESSION['user_name']  = $row['first_name'] . " " . $row['last_name'];
                $_SESSION['user_email'] = $row['email'];
                $_SESSION['user_role']  = $row['role'];
                $open_modal   = false;
                $auth_message = "";
            } else {
                $auth_message = "Incorrect password. Please try again.";
                $auth_type    = "error";
            }
        } else {
            $auth_message = "No account found with that email. Please register.";
            $auth_type    = "error";
        }
    }
}

// ─────────────────────────────────────────────────────────────
//  FETCH DB CONTENT
// ─────────────────────────────────────────────────────────────
$speakers       = $conn->query("SELECT * FROM speakers");
$imp_dates      = $conn->query("SELECT * FROM important_dates ORDER BY event_date ASC");
$tracks         = $conn->query("SELECT * FROM tracks");
$logged_in      = isset($_SESSION['user_id']);
$user_name      = $logged_in ? htmlspecialchars($_SESSION['user_name'])  : "";
$user_role      = $logged_in ? htmlspecialchars($_SESSION['user_role'])  : "";
$user_email     = $logged_in ? htmlspecialchars($_SESSION['user_email']) : "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ICA2S 2026 – International Conference on Advances in AI for Society</title>
<meta name="description" content="ICA2S 2026 – 2nd International Conference on Advances in Artificial Intelligence for Society. Submit papers, meet keynote speakers and join us in November 2026.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
/* ───────────────────────────────────────────────────────────
   DESIGN TOKENS
─────────────────────────────────────────────────────────── */
:root {
    --primary:        #0f172a;
    --primary-light:  #1e293b;
    --accent:         #6366f1;
    --accent-2:       #8b5cf6;
    --accent-glow:    rgba(99,102,241,0.35);
    --gold:           #f59e0b;
    --gold-light:     #fbbf24;
    --success:        #10b981;
    --error:          #ef4444;
    --text:           #e2e8f0;
    --text-muted:     #94a3b8;
    --card-bg:        rgba(30,41,59,0.85);
    --glass:          rgba(255,255,255,0.05);
    --glass-border:   rgba(255,255,255,0.10);
    --radius:         14px;
    --radius-lg:      20px;
    --shadow:         0 8px 32px rgba(0,0,0,0.45);
    --nav-height:     72px;
    --transition:     0.3s cubic-bezier(0.4,0,0.2,1);
}

/* ───────────────────────────────────────────────────────────
   RESET & BASE
─────────────────────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; }
body {
    font-family: 'Inter', sans-serif;
    background: var(--primary);
    color: var(--text);
    line-height: 1.6;
    min-height: 100vh;
    overflow-x: hidden;
}
a { text-decoration: none; color: inherit; }
img { max-width: 100%; display: block; }
ul { list-style: none; }
button { cursor: pointer; font-family: inherit; }
input, select, textarea { font-family: inherit; }

/* ───────────────────────────────────────────────────────────
   BACKGROUND AMBIENT
─────────────────────────────────────────────────────────── */
body::before {
    content: '';
    position: fixed;
    inset: 0;
    background:
        radial-gradient(ellipse 80% 60% at 20% -10%, rgba(99,102,241,0.18) 0%, transparent 70%),
        radial-gradient(ellipse 60% 50% at 80% 110%, rgba(139,92,246,0.15) 0%, transparent 60%);
    pointer-events: none;
    z-index: 0;
}

/* ───────────────────────────────────────────────────────────
   NAVIGATION
─────────────────────────────────────────────────────────── */
.navbar {
    position: fixed;
    top: 0; left: 0; right: 0;
    height: var(--nav-height);
    background: rgba(15,23,42,0.92);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-bottom: 1px solid var(--glass-border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 32px;
    z-index: 1000;
    transition: background var(--transition);
}
.nav-brand {
    display: flex;
    align-items: center;
    gap: 10px;
}
.nav-logo-badge {
    width: 40px; height: 40px;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    font-weight: 800;
    color: #fff;
    flex-shrink: 0;
}
.nav-brand-text { font-family: 'Outfit', sans-serif; }
.nav-brand-text strong { font-size: 18px; font-weight: 800; color: #fff; display: block; }
.nav-brand-text span   { font-size: 11px; color: var(--text-muted); letter-spacing: 0.05em; }

.nav-links {
    display: flex;
    align-items: center;
    gap: 4px;
}
.nav-links a {
    padding: 8px 14px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    color: var(--text-muted);
    transition: color var(--transition), background var(--transition);
}
.nav-links a:hover {
    color: #fff;
    background: var(--glass);
}
.nav-links a.active { color: #fff; }

/* Login / User Badge */
.nav-auth { display: flex; align-items: center; gap: 12px; }

.btn-login-nav {
    padding: 9px 20px;
    border-radius: 8px;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    color: #fff;
    font-size: 14px;
    font-weight: 600;
    border: none;
    transition: opacity var(--transition), transform var(--transition);
    display: flex;
    align-items: center;
    gap: 6px;
}
.btn-login-nav:hover { opacity: 0.88; transform: translateY(-1px); }

.user-badge {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 6px 14px 6px 6px;
    background: var(--glass);
    border: 1px solid var(--glass-border);
    border-radius: 30px;
}
.user-avatar {
    width: 34px; height: 34px;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 700;
    color: #fff;
    flex-shrink: 0;
}
.user-info { line-height: 1.2; }
.user-info .name { font-size: 13px; font-weight: 600; color: #fff; }
.user-info .role { font-size: 11px; color: var(--accent); }

.btn-logout {
    padding: 7px 14px;
    border-radius: 8px;
    background: rgba(239,68,68,0.15);
    border: 1px solid rgba(239,68,68,0.3);
    color: #ef4444;
    font-size: 13px;
    font-weight: 600;
    transition: background var(--transition);
}
.btn-logout:hover { background: rgba(239,68,68,0.25); }

/* Hamburger */
.hamburger {
    display: none;
    flex-direction: column;
    gap: 5px;
    background: none;
    border: none;
    padding: 6px;
    border-radius: 8px;
    cursor: pointer;
}
.hamburger span {
    display: block;
    width: 24px; height: 2px;
    background: var(--text);
    border-radius: 2px;
    transition: transform var(--transition), opacity var(--transition);
}

/* ───────────────────────────────────────────────────────────
   MOBILE NAV DRAWER
─────────────────────────────────────────────────────────── */
.mobile-nav {
    display: none;
    position: fixed;
    top: var(--nav-height);
    left: 0; right: 0;
    background: rgba(15,23,42,0.98);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid var(--glass-border);
    padding: 16px 24px 24px;
    flex-direction: column;
    gap: 8px;
    z-index: 999;
}
.mobile-nav.open { display: flex; }
.mobile-nav a {
    padding: 12px 16px;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 500;
    color: var(--text-muted);
    transition: color var(--transition), background var(--transition);
}
.mobile-nav a:hover { color: #fff; background: var(--glass); }

/* ───────────────────────────────────────────────────────────
   HERO
─────────────────────────────────────────────────────────── */
.hero {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: calc(var(--nav-height) + 60px) 24px 80px;
    position: relative;
    z-index: 1;
}
.hero-inner { max-width: 820px; }

.hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 16px;
    background: rgba(99,102,241,0.15);
    border: 1px solid rgba(99,102,241,0.35);
    border-radius: 30px;
    font-size: 12px;
    font-weight: 600;
    color: #a5b4fc;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    margin-bottom: 28px;
}
.hero-badge::before {
    content: '';
    width: 6px; height: 6px;
    background: #6366f1;
    border-radius: 50%;
    box-shadow: 0 0 8px #6366f1;
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0%,100% { opacity:1; transform:scale(1); }
    50%      { opacity:0.5; transform:scale(1.4); }
}

.hero h1 {
    font-family: 'Outfit', sans-serif;
    font-size: clamp(2.4rem, 6vw, 4.2rem);
    font-weight: 900;
    line-height: 1.1;
    margin-bottom: 24px;
    background: linear-gradient(135deg, #fff 30%, #a5b4fc 70%, var(--gold-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.hero-sub {
    font-size: clamp(1rem, 2vw, 1.2rem);
    color: var(--text-muted);
    max-width: 620px;
    margin: 0 auto 16px;
}

.hero-conf-details {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 16px;
    margin: 36px 0;
}
.hero-detail-chip {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    background: var(--glass);
    border: 1px solid var(--glass-border);
    border-radius: 30px;
    font-size: 14px;
    color: var(--text-muted);
}
.chip-icon { font-size: 18px; }

.hero-ctas {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 14px;
    margin-top: 40px;
}
.btn-primary {
    padding: 14px 32px;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    color: #fff;
    font-size: 15px;
    font-weight: 700;
    border: none;
    border-radius: 12px;
    transition: transform var(--transition), box-shadow var(--transition);
    box-shadow: 0 4px 24px var(--accent-glow);
}
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 32px var(--accent-glow); }

.btn-outline {
    padding: 14px 32px;
    background: transparent;
    color: #fff;
    font-size: 15px;
    font-weight: 700;
    border: 2px solid var(--glass-border);
    border-radius: 12px;
    transition: border-color var(--transition), background var(--transition);
}
.btn-outline:hover { border-color: var(--accent); background: rgba(99,102,241,0.08); }

/* Stats row */
.hero-stats {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 40px;
    margin-top: 64px;
}
.stat-item { text-align: center; }
.stat-item .num {
    font-family: 'Outfit', sans-serif;
    font-size: 2.4rem;
    font-weight: 800;
    background: linear-gradient(135deg, #fff, var(--gold-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    display: block;
}
.stat-item .lbl { font-size: 13px; color: var(--text-muted); margin-top: 4px; }

/* ───────────────────────────────────────────────────────────
   SECTION WRAPPER
─────────────────────────────────────────────────────────── */
.section {
    padding: 96px 24px;
    position: relative;
    z-index: 1;
}
.section-inner { max-width: 1140px; margin: 0 auto; }

.section-header { text-align: center; margin-bottom: 64px; }
.section-label {
    display: inline-block;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 14px;
}
.section-header h2 {
    font-family: 'Outfit', sans-serif;
    font-size: clamp(1.8rem, 4vw, 2.6rem);
    font-weight: 800;
    color: #fff;
    margin-bottom: 16px;
}
.section-header p { font-size: 16px; color: var(--text-muted); max-width: 560px; margin: 0 auto; }

.divider {
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--glass-border), transparent);
    margin: 0 24px;
}

/* ───────────────────────────────────────────────────────────
   ABOUT SECTION
─────────────────────────────────────────────────────────── */
.about-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    align-items: center;
}
.about-text h3 {
    font-family: 'Outfit', sans-serif;
    font-size: 1.7rem;
    font-weight: 700;
    color: #fff;
    margin-bottom: 16px;
}
.about-text p { color: var(--text-muted); font-size: 15px; margin-bottom: 16px; }

.about-highlights {
    display: flex;
    flex-direction: column;
    gap: 14px;
    margin-top: 24px;
}
.highlight-item {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 16px;
    background: var(--glass);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius);
}
.hi-icon {
    width: 38px; height: 38px;
    border-radius: 8px;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}
.hi-text .title { font-size: 14px; font-weight: 600; color: #fff; }
.hi-text .desc  { font-size: 13px; color: var(--text-muted); }

.about-card {
    background: var(--card-bg);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius-lg);
    padding: 36px;
    backdrop-filter: blur(12px);
}
.about-card h4 {
    font-family: 'Outfit', sans-serif;
    font-size: 1.1rem;
    font-weight: 700;
    color: #fff;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.conf-info-list { display: flex; flex-direction: column; gap: 14px; }
.ci-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--glass-border);
}
.ci-item:last-child { border-bottom: none; padding-bottom: 0; }
.ci-key { font-size: 13px; color: var(--text-muted); }
.ci-val { font-size: 13px; font-weight: 600; color: #fff; text-align: right; }
.ci-val.accent { color: var(--accent); }

/* ───────────────────────────────────────────────────────────
   TRACKS
─────────────────────────────────────────────────────────── */
#tracks { background: rgba(30,41,59,0.4); }
.tracks-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 24px;
}
.track-card {
    background: var(--card-bg);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius);
    padding: 28px;
    backdrop-filter: blur(12px);
    transition: transform var(--transition), border-color var(--transition), box-shadow var(--transition);
    position: relative;
    overflow: hidden;
}
.track-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--accent), var(--accent-2));
}
.track-card:hover {
    transform: translateY(-4px);
    border-color: rgba(99,102,241,0.3);
    box-shadow: 0 16px 40px rgba(0,0,0,0.3);
}
.track-num {
    font-size: 11px;
    font-weight: 700;
    color: var(--accent);
    letter-spacing: 0.1em;
    text-transform: uppercase;
    margin-bottom: 10px;
}
.track-card h3 { font-size: 17px; font-weight: 700; color: #fff; margin-bottom: 10px; }
.track-card p  { font-size: 14px; color: var(--text-muted); line-height: 1.65; }

/* ───────────────────────────────────────────────────────────
   SPEAKERS
─────────────────────────────────────────────────────────── */
.speakers-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 24px;
}
.speaker-card {
    background: var(--card-bg);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius);
    padding: 28px 24px;
    backdrop-filter: blur(12px);
    text-align: center;
    transition: transform var(--transition), box-shadow var(--transition);
}
.speaker-card:hover { transform: translateY(-4px); box-shadow: 0 16px 40px rgba(0,0,0,0.3); }
.speaker-avatar {
    width: 80px; height: 80px;
    border-radius: 50%;
    margin: 0 auto 18px;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    font-weight: 700;
    color: #fff;
    border: 3px solid var(--glass-border);
}
.speaker-card h3 { font-size: 16px; font-weight: 700; color: #fff; margin-bottom: 6px; }
.speaker-card .affil { font-size: 13px; color: var(--accent); margin-bottom: 10px; }
.speaker-card .topic { font-size: 13px; color: var(--text-muted); }

/* ───────────────────────────────────────────────────────────
   IMPORTANT DATES
─────────────────────────────────────────────────────────── */
#dates { background: rgba(30,41,59,0.4); }
.dates-list { max-width: 620px; margin: 0 auto; display: flex; flex-direction: column; gap: 16px; }
.date-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px;
    background: var(--card-bg);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius);
    backdrop-filter: blur(12px);
    transition: border-color var(--transition);
    gap: 16px;
}
.date-item:hover { border-color: rgba(99,102,241,0.35); }
.date-label { font-size: 15px; font-weight: 500; color: var(--text); }
.date-val {
    font-size: 13px;
    font-weight: 700;
    color: var(--gold-light);
    white-space: nowrap;
    background: rgba(245,158,11,0.12);
    padding: 4px 12px;
    border-radius: 6px;
}

/* ───────────────────────────────────────────────────────────
   CALL FOR PAPERS
─────────────────────────────────────────────────────────── */
.cfp-box {
    background: linear-gradient(135deg, rgba(99,102,241,0.15), rgba(139,92,246,0.12));
    border: 1px solid rgba(99,102,241,0.25);
    border-radius: var(--radius-lg);
    padding: 60px 40px;
    text-align: center;
    max-width: 740px;
    margin: 0 auto;
}
.cfp-box h2 {
    font-family: 'Outfit', sans-serif;
    font-size: clamp(1.6rem, 4vw, 2.2rem);
    font-weight: 800;
    color: #fff;
    margin-bottom: 18px;
}
.cfp-box p { font-size: 16px; color: var(--text-muted); margin-bottom: 32px; max-width: 520px; margin-inline: auto; }
.cfp-steps {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 20px;
    margin-bottom: 40px;
}
.cfp-step {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 18px;
    background: var(--glass);
    border: 1px solid var(--glass-border);
    border-radius: 8px;
    font-size: 14px;
    color: var(--text-muted);
}
.cfp-step .snum {
    width: 24px; height: 24px;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 700;
    color: #fff;
    flex-shrink: 0;
}

/* ───────────────────────────────────────────────────────────
   COMMITTEE
─────────────────────────────────────────────────────────── */
#committee { background: rgba(30,41,59,0.4); }
.committee-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 24px;
}
.cmte-card {
    background: var(--card-bg);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius);
    padding: 24px;
    backdrop-filter: blur(12px);
    transition: transform var(--transition);
}
.cmte-card:hover { transform: translateY(-3px); }
.cmte-role { font-size: 11px; font-weight: 700; color: var(--accent); text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 8px; }
.cmte-name { font-size: 16px; font-weight: 700; color: #fff; margin-bottom: 4px; }
.cmte-inst { font-size: 13px; color: var(--text-muted); }

/* ───────────────────────────────────────────────────────────
   VENUE
─────────────────────────────────────────────────────────── */
.venue-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    align-items: center;
}
.venue-map-placeholder {
    background: var(--card-bg);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius-lg);
    height: 300px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    font-size: 48px;
    color: var(--text-muted);
    backdrop-filter: blur(12px);
}
.venue-map-placeholder span { font-size: 14px; color: var(--text-muted); }
.venue-info h3 {
    font-family: 'Outfit', sans-serif;
    font-size: 1.6rem;
    font-weight: 700;
    color: #fff;
    margin-bottom: 16px;
}
.venue-info p { color: var(--text-muted); font-size: 15px; margin-bottom: 24px; }
.venue-details { display: flex; flex-direction: column; gap: 12px; }
.vd-row {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    font-size: 14px;
    color: var(--text-muted);
}
.vd-icon { font-size: 18px; width: 22px; flex-shrink: 0; }

/* ───────────────────────────────────────────────────────────
   CONTACT
─────────────────────────────────────────────────────────── */
#contact { background: rgba(30,41,59,0.4); }
.contact-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
}
.contact-info h3 {
    font-family: 'Outfit', sans-serif;
    font-size: 1.5rem;
    font-weight: 700;
    color: #fff;
    margin-bottom: 16px;
}
.contact-info p { color: var(--text-muted); font-size: 15px; margin-bottom: 28px; }
.contact-items { display: flex; flex-direction: column; gap: 16px; }
.contact-item {
    display: flex;
    align-items: center;
    gap: 14px;
}
.c-icon {
    width: 42px; height: 42px;
    background: var(--glass);
    border: 1px solid var(--glass-border);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}
.c-text .c-label { font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.08em; }
.c-text .c-val   { font-size: 14px; font-weight: 600; color: #fff; }

.contact-form-card {
    background: var(--card-bg);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius-lg);
    padding: 36px;
    backdrop-filter: blur(12px);
}
.contact-form-card h4 {
    font-family: 'Outfit', sans-serif;
    font-size: 1.1rem;
    font-weight: 700;
    color: #fff;
    margin-bottom: 22px;
}
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.form-grp { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
.form-grp label { font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.06em; }
.form-grp input,
.form-grp textarea {
    padding: 11px 14px;
    background: rgba(15,23,42,0.7);
    border: 1px solid var(--glass-border);
    border-radius: 8px;
    color: var(--text);
    font-size: 14px;
    transition: border-color var(--transition);
    outline: none;
    resize: none;
}
.form-grp input:focus,
.form-grp textarea:focus { border-color: var(--accent); }

/* ───────────────────────────────────────────────────────────
   FOOTER
─────────────────────────────────────────────────────────── */
footer {
    background: var(--primary-light);
    border-top: 1px solid var(--glass-border);
    padding: 60px 24px 30px;
    position: relative;
    z-index: 1;
}
.footer-inner { max-width: 1140px; margin: 0 auto; }
.footer-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: 40px;
    padding-bottom: 40px;
    border-bottom: 1px solid var(--glass-border);
    margin-bottom: 30px;
}
.footer-brand p { font-size: 14px; color: var(--text-muted); margin-top: 14px; line-height: 1.7; }
.footer-col h5 { font-size: 13px; font-weight: 700; color: #fff; margin-bottom: 16px; text-transform: uppercase; letter-spacing: 0.08em; }
.footer-col ul { display: flex; flex-direction: column; gap: 10px; }
.footer-col ul li a { font-size: 14px; color: var(--text-muted); transition: color var(--transition); }
.footer-col ul li a:hover { color: var(--accent); }
.footer-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    font-size: 13px;
    color: var(--text-muted);
}
.footer-bottom a { color: var(--accent); }

/* ───────────────────────────────────────────────────────────
   AUTH MODAL
─────────────────────────────────────────────────────────── */
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.7);
    backdrop-filter: blur(6px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 24px;
    opacity: 0;
    pointer-events: none;
    transition: opacity var(--transition);
}
.modal-overlay.open {
    opacity: 1;
    pointer-events: all;
}
.modal-box {
    background: rgba(15,23,42,0.98);
    border: 1px solid rgba(99,102,241,0.25);
    border-radius: var(--radius-lg);
    width: 100%;
    max-width: 560px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 24px 64px rgba(0,0,0,0.6), 0 0 0 1px rgba(99,102,241,0.1);
    transform: scale(0.96) translateY(12px);
    transition: transform var(--transition);
    scrollbar-width: thin;
    scrollbar-color: var(--glass-border) transparent;
}
.modal-overlay.open .modal-box {
    transform: scale(1) translateY(0);
}

.modal-header {
    padding: 28px 28px 0;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
}
.modal-header h2 {
    font-family: 'Outfit', sans-serif;
    font-size: 1.5rem;
    font-weight: 800;
    color: #fff;
}
.modal-header p { font-size: 13px; color: var(--text-muted); margin-top: 4px; }

.modal-close {
    width: 34px; height: 34px;
    background: var(--glass);
    border: 1px solid var(--glass-border);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    color: var(--text-muted);
    transition: background var(--transition), color var(--transition);
    flex-shrink: 0;
    cursor: pointer;
    line-height: 1;
}
.modal-close:hover { background: rgba(239,68,68,0.15); color: #ef4444; border-color: rgba(239,68,68,0.3); }

/* Tabs */
.modal-tabs {
    display: flex;
    padding: 20px 28px 0;
    gap: 4px;
    border-bottom: 1px solid var(--glass-border);
}
.modal-tab {
    padding: 10px 20px;
    font-size: 14px;
    font-weight: 600;
    color: var(--text-muted);
    background: none;
    border: none;
    border-radius: 8px 8px 0 0;
    cursor: pointer;
    position: relative;
    transition: color var(--transition);
}
.modal-tab.active {
    color: #fff;
}
.modal-tab.active::after {
    content: '';
    position: absolute;
    bottom: -1px; left: 0; right: 0;
    height: 2px;
    background: linear-gradient(90deg, var(--accent), var(--accent-2));
    border-radius: 2px 2px 0 0;
}

/* Auth Message */
.auth-msg {
    margin: 18px 28px 0;
    padding: 12px 16px;
    border-radius: 10px;
    font-size: 14px;
    line-height: 1.6;
}
.auth-msg.success {
    background: rgba(16,185,129,0.12);
    border: 1px solid rgba(16,185,129,0.3);
    color: #6ee7b7;
}
.auth-msg.error {
    background: rgba(239,68,68,0.1);
    border: 1px solid rgba(239,68,68,0.25);
    color: #fca5a5;
}

/* Forms inside modal */
.modal-form { padding: 24px 28px 28px; display: flex; flex-direction: column; gap: 14px; }
.mf-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.mf-grp { display: flex; flex-direction: column; gap: 6px; }
.mf-grp label { font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.06em; }
.mf-grp input,
.mf-grp select {
    padding: 11px 14px;
    background: rgba(15,23,42,0.8);
    border: 1px solid var(--glass-border);
    border-radius: 8px;
    color: var(--text);
    font-size: 14px;
    transition: border-color var(--transition);
    outline: none;
    width: 100%;
}
.mf-grp input:focus,
.mf-grp select:focus { border-color: var(--accent); }
.mf-grp select option { background: #1e293b; }

.mf-submit {
    padding: 13px 24px;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    color: #fff;
    font-size: 15px;
    font-weight: 700;
    border: none;
    border-radius: 10px;
    transition: opacity var(--transition), transform var(--transition);
    margin-top: 6px;
    box-shadow: 0 4px 20px var(--accent-glow);
}
.mf-submit:hover { opacity: 0.88; transform: translateY(-1px); }

.modal-form .switch-hint {
    text-align: center;
    font-size: 13px;
    color: var(--text-muted);
}
.modal-form .switch-hint button {
    background: none;
    border: none;
    color: var(--accent);
    font-weight: 600;
    cursor: pointer;
    font-size: 13px;
}
.modal-form .switch-hint button:hover { text-decoration: underline; }

/* ─── Welcome Banner (logged in) ─── */
.welcome-banner {
    background: linear-gradient(135deg, rgba(99,102,241,0.15), rgba(139,92,246,0.12));
    border: 1px solid rgba(99,102,241,0.25);
    border-radius: var(--radius);
    padding: 20px 28px;
    display: flex;
    align-items: center;
    gap: 18px;
    max-width: 900px;
    margin: 24px auto 0;
    position: relative;
    z-index: 1;
}
.wb-avatar {
    width: 54px; height: 54px;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    font-weight: 700;
    color: #fff;
    flex-shrink: 0;
}
.wb-text { flex: 1; }
.wb-text .wb-greet { font-size: 14px; color: var(--text-muted); }
.wb-text .wb-name  { font-size: 18px; font-weight: 700; color: #fff; }
.wb-text .wb-role  { font-size: 13px; color: var(--accent); margin-top: 2px; }

/* ───────────────────────────────────────────────────────────
   RESPONSIVE
─────────────────────────────────────────────────────────── */
@media (max-width: 900px) {
    .about-grid,
    .venue-grid,
    .contact-grid  { grid-template-columns: 1fr; }
    .footer-grid   { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 680px) {
    :root { --nav-height: 64px; }
    .nav-links { display: none; }
    .nav-auth  { display: none; }
    .hamburger { display: flex; }
    .mf-row    { grid-template-columns: 1fr; }
    .form-row  { grid-template-columns: 1fr; }
    .hero-stats { gap: 24px; }
    .footer-grid { grid-template-columns: 1fr; }
    .footer-bottom { flex-direction: column; text-align: center; }
    .cfp-box { padding: 36px 24px; }
    .welcome-banner { flex-direction: column; text-align: center; }
    .date-item { flex-direction: column; align-items: flex-start; gap: 8px; }
}
</style>
</head>
<body>

<!-- ══════════════════════════════════════════════════════════
     NAVIGATION
══════════════════════════════════════════════════════════ -->
<nav class="navbar">
    <div class="nav-brand">
        <div class="nav-logo-badge">AI</div>
        <div class="nav-brand-text">
            <strong>ICA2S 2026</strong>
            <span>International Conference</span>
        </div>
    </div>

    <ul class="nav-links">
        <li><a href="#home"      class="active">Home</a></li>
        <li><a href="#about">About</a></li>
        <li><a href="#tracks">Tracks</a></li>
        <li><a href="#speakers">Speakers</a></li>
        <li><a href="#dates">Dates</a></li>
        <li><a href="#cfp">Call for Papers</a></li>
        <li><a href="#committee">Committee</a></li>
        <li><a href="#venue">Venue</a></li>
        <li><a href="#contact">Contact</a></li>
    </ul>

    <div class="nav-auth">
        <?php if ($logged_in): ?>
            <div class="user-badge">
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
                <div class="user-info">
                    <div class="name"><?= $user_name ?></div>
                    <div class="role"><?= $user_role ?></div>
                </div>
            </div>
            <a href="?logout=1" class="btn-logout">Logout</a>
        <?php else: ?>
            <button class="btn-login-nav" id="openModalBtn" onclick="openModal('login')">
                <span>🔐</span> Login / Register
            </button>
        <?php endif; ?>
    </div>

    <button class="hamburger" id="hamburger" aria-label="Menu" onclick="toggleMobileNav()">
        <span></span><span></span><span></span>
    </button>
</nav>

<!-- Mobile Nav -->
<div class="mobile-nav" id="mobileNav">
    <a href="#home"      onclick="closeMobileNav()">Home</a>
    <a href="#about"     onclick="closeMobileNav()">About</a>
    <a href="#tracks"    onclick="closeMobileNav()">Tracks</a>
    <a href="#speakers"  onclick="closeMobileNav()">Speakers</a>
    <a href="#dates"     onclick="closeMobileNav()">Important Dates</a>
    <a href="#cfp"       onclick="closeMobileNav()">Call for Papers</a>
    <a href="#committee" onclick="closeMobileNav()">Committee</a>
    <a href="#venue"     onclick="closeMobileNav()">Venue</a>
    <a href="#contact"   onclick="closeMobileNav()">Contact</a>
    <hr style="border-color:var(--glass-border);margin:8px 0;">
    <?php if ($logged_in): ?>
        <a href="?logout=1">🚪 Logout (<?= $user_name ?>)</a>
    <?php else: ?>
        <a href="#" onclick="openModal('login');closeMobileNav();">🔐 Login / Register</a>
    <?php endif; ?>
</div>

<!-- ══════════════════════════════════════════════════════════
     HERO  (#home)
══════════════════════════════════════════════════════════ -->
<section class="hero" id="home">
    <div class="hero-inner">
        <div class="hero-badge">2nd Edition · November 2026</div>
        <h1>International Conference on<br>Advances in AI for Society</h1>
        <p class="hero-sub">Bringing together researchers, innovators and industry leaders to shape the future of Artificial Intelligence for the betterment of society.</p>

        <div class="hero-conf-details">
            <div class="hero-detail-chip"><span class="chip-icon">📅</span> 10–12 November 2026</div>
            <div class="hero-detail-chip"><span class="chip-icon">📍</span> IIT Bombay, Mumbai, India</div>
            <div class="hero-detail-chip"><span class="chip-icon">🏛️</span> Hybrid Mode</div>
        </div>

        <?php if ($logged_in): ?>
            <div class="welcome-banner">
                <div class="wb-avatar"><?= strtoupper(substr($_SESSION['user_name'],0,1)) ?></div>
                <div class="wb-text">
                    <div class="wb-greet">Welcome back,</div>
                    <div class="wb-name"><?= $user_name ?></div>
                    <div class="wb-role"><?= $user_role ?> · <?= $user_email ?></div>
                </div>
            </div>
        <?php endif; ?>

        <div class="hero-ctas">
            <a href="#cfp" class="btn-primary">Submit Your Paper →</a>
            <a href="#about" class="btn-outline">Learn More</a>
        </div>

        <div class="hero-stats">
            <div class="stat-item"><span class="num">6+</span><div class="lbl">Research Tracks</div></div>
            <div class="stat-item"><span class="num">50+</span><div class="lbl">Speakers</div></div>
            <div class="stat-item"><span class="num">500+</span><div class="lbl">Expected Attendees</div></div>
            <div class="stat-item"><span class="num">30+</span><div class="lbl">Countries</div></div>
        </div>
    </div>
</section>

<div class="divider"></div>

<!-- ══════════════════════════════════════════════════════════
     ABOUT  (#about)
══════════════════════════════════════════════════════════ -->
<section class="section" id="about">
    <div class="section-inner">
        <div class="about-grid">
            <div class="about-text">
                <div class="section-label">About the Conference</div>
                <h3>A Global Forum for AI Innovation</h3>
                <p>ICA2S 2026 is the 2nd edition of a premier international forum dedicated to exploring how Artificial Intelligence can drive meaningful societal change. The conference invites original research from academia and industry across all disciplines of AI.</p>
                <p>This year's theme — <strong style="color:#a5b4fc;">"AI for an Inclusive Tomorrow"</strong> — focuses on harnessing AI responsibly to create equitable, sustainable and human-centric solutions.</p>
                <div class="about-highlights">
                    <div class="highlight-item">
                        <div class="hi-icon">📚</div>
                        <div class="hi-text">
                            <div class="title">Peer-Reviewed Proceedings</div>
                            <div class="desc">All accepted papers will be published in Springer / IEEE Xplore indexed proceedings.</div>
                        </div>
                    </div>
                    <div class="highlight-item">
                        <div class="hi-icon">🏆</div>
                        <div class="hi-text">
                            <div class="title">Best Paper Awards</div>
                            <div class="desc">Outstanding contributions recognised with cash prizes and certificates.</div>
                        </div>
                    </div>
                    <div class="highlight-item">
                        <div class="hi-icon">🌐</div>
                        <div class="hi-text">
                            <div class="title">Hybrid Participation</div>
                            <div class="desc">Attend in-person at IIT Bombay or join virtually from anywhere in the world.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="about-card">
                <h4>🗓️ Conference at a Glance</h4>
                <div class="conf-info-list">
                    <div class="ci-item">
                        <span class="ci-key">Conference Name</span>
                        <span class="ci-val">ICA2S 2026</span>
                    </div>
                    <div class="ci-item">
                        <span class="ci-key">Edition</span>
                        <span class="ci-val">2nd International</span>
                    </div>
                    <div class="ci-item">
                        <span class="ci-key">Dates</span>
                        <span class="ci-val accent">10–12 Nov 2026</span>
                    </div>
                    <div class="ci-item">
                        <span class="ci-key">Venue</span>
                        <span class="ci-val">IIT Bombay, India</span>
                    </div>
                    <div class="ci-item">
                        <span class="ci-key">Mode</span>
                        <span class="ci-val">Hybrid (Physical + Online)</span>
                    </div>
                    <div class="ci-item">
                        <span class="ci-key">Paper Submission</span>
                        <span class="ci-val accent">30 June 2026</span>
                    </div>
                    <div class="ci-item">
                        <span class="ci-key">Indexed In</span>
                        <span class="ci-val">Springer / IEEE Xplore</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="divider"></div>

<!-- ══════════════════════════════════════════════════════════
     TRACKS  (#tracks)
══════════════════════════════════════════════════════════ -->
<section class="section" id="tracks">
    <div class="section-inner">
        <div class="section-header">
            <div class="section-label">Research Areas</div>
            <h2>Conference Tracks</h2>
            <p>Submit original research across any of our curated technical tracks reflecting the forefront of AI research.</p>
        </div>
        <div class="tracks-grid">
            <?php
            if ($tracks && $tracks->num_rows > 0) {
                $t_num = 1;
                while ($t = $tracks->fetch_assoc()) {
            ?>
            <div class="track-card">
                <div class="track-num">Track <?php echo str_pad($t_num++, 2, '0', STR_PAD_LEFT); ?></div>
                <h3><?php echo htmlspecialchars($t['track_name']); ?></h3>
                <p><?php echo htmlspecialchars($t['description']); ?></p>
            </div>
            <?php } } else { ?>
            <p style="color:var(--text-muted)">No tracks found in database.</p>
            <?php } ?>
        </div>
    </div>
</section>

<div class="divider"></div>

<!-- ══════════════════════════════════════════════════════════
     SPEAKERS  (#speakers)
══════════════════════════════════════════════════════════ -->
<section class="section" id="speakers">
    <div class="section-inner">
        <div class="section-header">
            <div class="section-label">Keynotes</div>
            <h2>Invited Speakers</h2>
            <p>World-class researchers and thought leaders sharing cutting-edge insights at ICA2S 2026.</p>
        </div>
        <div class="speakers-grid">
            <?php
            if ($speakers && $speakers->num_rows > 0) {
                while ($sp = $speakers->fetch_assoc()) {
                    $initials = strtoupper(substr($sp['name'], 3, 1));
            ?>
            <div class="speaker-card">
                <div class="speaker-avatar"><?php echo $initials; ?></div>
                <h3><?php echo htmlspecialchars($sp['name']); ?></h3>
                <div class="affil"><?php echo htmlspecialchars($sp['affiliation']); ?></div>
                <div class="topic"><?php echo htmlspecialchars($sp['topic']); ?></div>
            </div>
            <?php } } else { ?>
            <p style="color:var(--text-muted)">No speakers found in database.</p>
            <?php } ?>
        </div>
    </div>
</section>

<div class="divider"></div>

<!-- ══════════════════════════════════════════════════════════
     IMPORTANT DATES  (#dates)
══════════════════════════════════════════════════════════ -->
<section class="section" id="dates">
    <div class="section-inner">
        <div class="section-header">
            <div class="section-label">Timeline</div>
            <h2>Important Dates</h2>
            <p>Mark your calendar and stay ahead of all key deadlines.</p>
        </div>
        <div class="dates-list">
            <?php
            if ($imp_dates && $imp_dates->num_rows > 0) {
                while ($d = $imp_dates->fetch_assoc()) {
                    $dt = date("d M Y", strtotime($d['event_date']));
            ?>
            <div class="date-item">
                <span class="date-label"><?php echo htmlspecialchars($d['event_label']); ?></span>
                <span class="date-val"><?php echo $dt; ?></span>
            </div>
            <?php } } else { ?>
            <p style="color:var(--text-muted)">No dates found in database.</p>
            <?php } ?>
        </div>
    </div>
</section>

<div class="divider"></div>

<!-- ══════════════════════════════════════════════════════════
     CALL FOR PAPERS  (#cfp)
══════════════════════════════════════════════════════════ -->
<section class="section" id="cfp">
    <div class="section-inner">
        <div class="cfp-box">
            <div class="section-label">Submissions Open</div>
            <h2>Call for Papers</h2>
            <p style="margin-bottom:28px">We invite original, unpublished research contributions in all areas of Artificial Intelligence and its societal applications. Papers should be formatted according to Springer LNCS / IEEE template.</p>
            <div class="cfp-steps">
                <div class="cfp-step"><div class="snum">1</div> Prepare Manuscript</div>
                <div class="cfp-step"><div class="snum">2</div> Format per Template</div>
                <div class="cfp-step"><div class="snum">3</div> Submit via EasyChair</div>
                <div class="cfp-step"><div class="snum">4</div> Await Review</div>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:14px;justify-content:center;">
                <?php if (!$logged_in): ?>
                <button class="btn-primary" onclick="openModal('register')">Register to Submit →</button>
                <?php else: ?>
                <a href="#" class="btn-primary">Submit via EasyChair →</a>
                <?php endif; ?>
                <a href="#tracks" class="btn-outline">View Tracks</a>
            </div>
        </div>
    </div>
</section>

<div class="divider"></div>

<!-- ══════════════════════════════════════════════════════════
     ORGANIZING COMMITTEE  (#committee)
══════════════════════════════════════════════════════════ -->
<section class="section" id="committee">
    <div class="section-inner">
        <div class="section-header">
            <div class="section-label">Organizing Team</div>
            <h2>Committee Members</h2>
            <p>Distinguished academics and industry professionals steering ICA2S 2026.</p>
        </div>
        <div class="committee-grid">
            <div class="cmte-card">
                <div class="cmte-role">General Chair</div>
                <div class="cmte-name">Prof. Ramesh Babu</div>
                <div class="cmte-inst">IIT Bombay, India</div>
            </div>
            <div class="cmte-card">
                <div class="cmte-role">Program Chair</div>
                <div class="cmte-name">Prof. Kavitha Menon</div>
                <div class="cmte-inst">NIT Trichy, India</div>
            </div>
            <div class="cmte-card">
                <div class="cmte-role">Technical Chair</div>
                <div class="cmte-name">Prof. Anil Gupta</div>
                <div class="cmte-inst">IISC Bangalore, India</div>
            </div>
            <div class="cmte-card">
                <div class="cmte-role">Publication Chair</div>
                <div class="cmte-name">Dr. Lakshmi Prasad</div>
                <div class="cmte-inst">Anna University, India</div>
            </div>
            <div class="cmte-card">
                <div class="cmte-role">Finance Chair</div>
                <div class="cmte-name">Prof. Vijay Singh</div>
                <div class="cmte-inst">BITS Pilani, India</div>
            </div>
            <div class="cmte-card">
                <div class="cmte-role">Industry Liaison</div>
                <div class="cmte-name">Dr. Shalini Rao</div>
                <div class="cmte-inst">Google DeepMind, India</div>
            </div>
            <div class="cmte-card">
                <div class="cmte-role">Publicity Chair</div>
                <div class="cmte-name">Dr. Mohan Kumar</div>
                <div class="cmte-inst">University of Hyderabad, India</div>
            </div>
            <div class="cmte-card">
                <div class="cmte-role">Web & Media Chair</div>
                <div class="cmte-name">Dr. Neha Chandra</div>
                <div class="cmte-inst">IIIT Hyderabad, India</div>
            </div>
        </div>
    </div>
</section>

<div class="divider"></div>

<!-- ══════════════════════════════════════════════════════════
     VENUE  (#venue)
══════════════════════════════════════════════════════════ -->
<section class="section" id="venue">
    <div class="section-inner">
        <div class="section-header">
            <div class="section-label">Location</div>
            <h2>Conference Venue</h2>
        </div>
        <div class="venue-grid">
            <div class="venue-map-placeholder">
                <span>🗺️</span>
                <span>IIT Bombay, Powai, Mumbai</span>
            </div>
            <div class="venue-info">
                <h3>Indian Institute of Technology Bombay</h3>
                <p>One of India's premier technological institutions, IIT Bombay provides a world-class environment for this international gathering of AI researchers and practitioners.</p>
                <div class="venue-details">
                    <div class="vd-row"><span class="vd-icon">📍</span><span>Powai, Mumbai, Maharashtra 400076, India</span></div>
                    <div class="vd-row"><span class="vd-icon">✈️</span><span>45 min from Chhatrapati Shivaji Maharaj International Airport</span></div>
                    <div class="vd-row"><span class="vd-icon">🚇</span><span>Nearest Metro: Powai (Line 6, Aqua Line)</span></div>
                    <div class="vd-row"><span class="vd-icon">🏨</span><span>Partner hotels available at negotiated conference rates</span></div>
                    <div class="vd-row"><span class="vd-icon">🌐</span><span>Virtual attendance available for registered participants</span></div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="divider"></div>

<!-- ══════════════════════════════════════════════════════════
     CONTACT  (#contact)
══════════════════════════════════════════════════════════ -->
<section class="section" id="contact">
    <div class="section-inner">
        <div class="section-header">
            <div class="section-label">Get in Touch</div>
            <h2>Contact Us</h2>
        </div>
        <div class="contact-grid">
            <div class="contact-info">
                <h3>Have a Question?</h3>
                <p>Reach out to our organizing committee for queries about paper submission, registration, sponsorship or general enquiries.</p>
                <div class="contact-items">
                    <div class="contact-item">
                        <div class="c-icon">📧</div>
                        <div class="c-text">
                            <div class="c-label">Email</div>
                            <div class="c-val">info@ica2s2026.org</div>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="c-icon">📞</div>
                        <div class="c-text">
                            <div class="c-label">Phone</div>
                            <div class="c-val">+91 22 2576 7070</div>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="c-icon">📍</div>
                        <div class="c-text">
                            <div class="c-label">Address</div>
                            <div class="c-val">IIT Bombay, Powai, Mumbai – 400076</div>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="c-icon">🕐</div>
                        <div class="c-text">
                            <div class="c-label">Support Hours</div>
                            <div class="c-val">Mon–Fri, 9 AM – 6 PM IST</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="contact-form-card">
                <h4>Send a Message</h4>
                <div class="form-row">
                    <div class="form-grp">
                        <label>First Name</label>
                        <input type="text" id="cf-fname" placeholder="Your first name">
                    </div>
                    <div class="form-grp">
                        <label>Last Name</label>
                        <input type="text" id="cf-lname" placeholder="Your last name">
                    </div>
                </div>
                <div class="form-grp">
                    <label>Email</label>
                    <input type="email" id="cf-email" placeholder="your@email.com">
                </div>
                <div class="form-grp">
                    <label>Subject</label>
                    <input type="text" id="cf-subject" placeholder="How can we help?">
                </div>
                <div class="form-grp">
                    <label>Message</label>
                    <textarea id="cf-message" rows="4" placeholder="Your message..."></textarea>
                </div>
                <button class="btn-primary" style="width:100%;margin-top:6px;" onclick="submitContact()">Send Message →</button>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     FOOTER
══════════════════════════════════════════════════════════ -->
<footer>
    <div class="footer-inner">
        <div class="footer-grid">
            <div class="footer-brand">
                <div class="nav-brand">
                    <div class="nav-logo-badge">AI</div>
                    <div class="nav-brand-text">
                        <strong>ICA2S 2026</strong>
                        <span>International Conference</span>
                    </div>
                </div>
                <p>2nd International Conference on Advances in Artificial Intelligence for Society. Bringing researchers and innovators together to shape an AI-powered future.</p>
            </div>
            <div class="footer-col">
                <h5>Quick Links</h5>
                <ul>
                    <li><a href="#about">About</a></li>
                    <li><a href="#tracks">Tracks</a></li>
                    <li><a href="#speakers">Speakers</a></li>
                    <li><a href="#committee">Committee</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h5>Submissions</h5>
                <ul>
                    <li><a href="#cfp">Call for Papers</a></li>
                    <li><a href="#dates">Important Dates</a></li>
                    <li><a href="#">Paper Template</a></li>
                    <li><a href="#">EasyChair</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h5>Information</h5>
                <ul>
                    <li><a href="#venue">Venue</a></li>
                    <li><a href="#">Registration</a></li>
                    <li><a href="#contact">Contact</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© 2026 ICA2S. All rights reserved.</span>
            <span>Designed for <a href="#">IIT Bombay</a> · Assignment 10</span>
        </div>
    </div>
</footer>

<!-- ══════════════════════════════════════════════════════════
     AUTH MODAL
══════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="authModal" role="dialog" aria-modal="true" aria-label="Login or Register">
    <div class="modal-box" id="modalBox">

        <div class="modal-header">
            <div>
                <h2 id="modalTitle">Welcome Back</h2>
                <p id="modalSubtitle">Sign in to your ICA2S account</p>
            </div>
            <button class="modal-close" onclick="closeModal()" aria-label="Close modal">✕</button>
        </div>

        <div class="modal-tabs">
            <button class="modal-tab" id="tabLogin"    onclick="switchTab('login')">Login</button>
            <button class="modal-tab" id="tabRegister" onclick="switchTab('register')">Register</button>
        </div>

        <?php if (!empty($auth_message)): ?>
        <div class="auth-msg <?= $auth_type ?>" id="authMsg">
            <?= $auth_message ?>
        </div>
        <?php else: ?>
        <div class="auth-msg" id="authMsg" style="display:none;"></div>
        <?php endif; ?>

        <!-- ── LOGIN FORM ── -->
        <div id="loginForm">
            <form class="modal-form" method="POST" action="<?= $_SERVER['PHP_SELF'] ?>">
                <input type="hidden" name="action" value="login">
                <div class="mf-grp">
                    <label for="l_email">Email Address</label>
                    <input type="email" name="email" id="l_email" placeholder="you@example.com" required
                           value="<?= isset($_POST['action']) && $_POST['action']==='login' ? htmlspecialchars($_POST['email'] ?? '') : '' ?>">
                </div>
                <div class="mf-grp">
                    <label for="l_pass">Password</label>
                    <input type="password" name="password" id="l_pass" placeholder="••••••••" required>
                </div>
                <button type="submit" class="mf-submit" id="loginSubmit">Sign In →</button>
                <p class="switch-hint">
                    Don't have an account?
                    <button type="button" onclick="switchTab('register')">Create one</button>
                </p>
            </form>
        </div>

        <!-- ── REGISTER FORM ── -->
        <div id="registerForm" style="display:none;">
            <form class="modal-form" method="POST" action="<?= $_SERVER['PHP_SELF'] ?>">
                <input type="hidden" name="action" value="register">

                <div class="mf-row">
                    <div class="mf-grp">
                        <label for="r_fname">First Name *</label>
                        <input type="text" name="first_name" id="r_fname" placeholder="John" required
                               value="<?= isset($_POST['action']) && $_POST['action']==='register' ? htmlspecialchars($_POST['first_name'] ?? '') : '' ?>">
                    </div>
                    <div class="mf-grp">
                        <label for="r_lname">Last Name *</label>
                        <input type="text" name="last_name" id="r_lname" placeholder="Doe" required
                               value="<?= isset($_POST['action']) && $_POST['action']==='register' ? htmlspecialchars($_POST['last_name'] ?? '') : '' ?>">
                    </div>
                </div>

                <div class="mf-grp">
                    <label for="r_email">Email (Login ID) *</label>
                    <input type="email" name="email" id="r_email" placeholder="you@example.com" required
                           value="<?= isset($_POST['action']) && $_POST['action']==='register' ? htmlspecialchars($_POST['email'] ?? '') : '' ?>">
                </div>

                <div class="mf-row">
                    <div class="mf-grp">
                        <label for="r_pass">Password *</label>
                        <input type="password" name="password" id="r_pass" placeholder="Min 6 characters" required>
                    </div>
                    <div class="mf-grp">
                        <label for="r_cpass">Confirm Password *</label>
                        <input type="password" name="confirm_password" id="r_cpass" placeholder="Repeat password" required>
                    </div>
                </div>

                <div class="mf-row">
                    <div class="mf-grp">
                        <label for="r_contact">Contact Number *</label>
                        <input type="tel" name="contact" id="r_contact" placeholder="10-digit mobile" required
                               pattern="[0-9]{10}"
                               value="<?= isset($_POST['action']) && $_POST['action']==='register' ? htmlspecialchars($_POST['contact'] ?? '') : '' ?>">
                    </div>
                    <div class="mf-grp">
                        <label for="r_gender">Gender *</label>
                        <select name="gender" id="r_gender" required>
                            <option value="">Select Gender</option>
                            <option value="Male"   <?= (isset($_POST['gender']) && $_POST['gender']==='Male')   ? 'selected':'' ?>>Male</option>
                            <option value="Female" <?= (isset($_POST['gender']) && $_POST['gender']==='Female') ? 'selected':'' ?>>Female</option>
                            <option value="Other"  <?= (isset($_POST['gender']) && $_POST['gender']==='Other')  ? 'selected':'' ?>>Other</option>
                        </select>
                    </div>
                </div>

                <div class="mf-row">
                    <div class="mf-grp">
                        <label for="r_edu">Education Qualification *</label>
                        <select name="education" id="r_edu" required>
                            <option value="">Select Qualification</option>
                            <option value="B.Tech / B.E."   <?= (isset($_POST['education']) && $_POST['education']==='B.Tech / B.E.')  ? 'selected':'' ?>>B.Tech / B.E.</option>
                            <option value="M.Tech / M.E."   <?= (isset($_POST['education']) && $_POST['education']==='M.Tech / M.E.')  ? 'selected':'' ?>>M.Tech / M.E.</option>
                            <option value="MCA"             <?= (isset($_POST['education']) && $_POST['education']==='MCA')            ? 'selected':'' ?>>MCA</option>
                            <option value="M.Sc"            <?= (isset($_POST['education']) && $_POST['education']==='M.Sc')           ? 'selected':'' ?>>M.Sc</option>
                            <option value="MBA"             <?= (isset($_POST['education']) && $_POST['education']==='MBA')            ? 'selected':'' ?>>MBA</option>
                            <option value="Ph.D"            <?= (isset($_POST['education']) && $_POST['education']==='Ph.D')           ? 'selected':'' ?>>Ph.D</option>
                            <option value="Post-Doc"        <?= (isset($_POST['education']) && $_POST['education']==='Post-Doc')       ? 'selected':'' ?>>Post-Doc</option>
                            <option value="Other"           <?= (isset($_POST['education']) && $_POST['education']==='Other')          ? 'selected':'' ?>>Other</option>
                        </select>
                    </div>
                    <div class="mf-grp">
                        <label for="r_role">Role *</label>
                        <select name="role" id="r_role" required>
                            <option value="">Select Role</option>
                            <option value="Student" <?= (isset($_POST['role']) && $_POST['role']==='Student') ? 'selected':'' ?>>Student</option>
                            <option value="Faculty" <?= (isset($_POST['role']) && $_POST['role']==='Faculty') ? 'selected':'' ?>>Faculty</option>
                        </select>
                    </div>
                </div>

                <div class="mf-row">
                    <div class="mf-grp">
                        <label for="r_state">State *</label>
                        <select name="state" id="r_state" required>
                            <option value="">Select State</option>
                            <?php
                            $states = ["Andhra Pradesh","Arunachal Pradesh","Assam","Bihar","Chhattisgarh",
                                "Goa","Gujarat","Haryana","Himachal Pradesh","Jharkhand","Karnataka",
                                "Kerala","Madhya Pradesh","Maharashtra","Manipur","Meghalaya","Mizoram",
                                "Nagaland","Odisha","Punjab","Rajasthan","Sikkim","Tamil Nadu","Telangana",
                                "Tripura","Uttar Pradesh","Uttarakhand","West Bengal",
                                "Delhi (NCT)","Jammu & Kashmir","Ladakh","Puducherry","Other"];
                            foreach ($states as $s) {
                                $sel = (isset($_POST['state']) && $_POST['state'] === $s) ? 'selected' : '';
                                echo "<option value=\"".htmlspecialchars($s)."\" $sel>".htmlspecialchars($s)."</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mf-grp">
                        <label for="r_city">City / Place *</label>
                        <input type="text" name="city" id="r_city" placeholder="Your city" required
                               value="<?= isset($_POST['action']) && $_POST['action']==='register' ? htmlspecialchars($_POST['city'] ?? '') : '' ?>">
                    </div>
                </div>

                <button type="submit" class="mf-submit" id="registerSubmit">Create Account →</button>
                <p class="switch-hint">
                    Already registered?
                    <button type="button" onclick="switchTab('login')">Log in here</button>
                </p>
            </form>
        </div>

    </div><!-- /modal-box -->
</div><!-- /modal-overlay -->

<!-- ══════════════════════════════════════════════════════════
     JAVASCRIPT
══════════════════════════════════════════════════════════ -->
<script>
// ── Modal ──────────────────────────────────────────────────
const modalOverlay = document.getElementById('authModal');

function openModal(tab) {
    modalOverlay.classList.add('open');
    document.body.style.overflow = 'hidden';
    switchTab(tab || 'login');
}
function closeModal() {
    modalOverlay.classList.remove('open');
    document.body.style.overflow = '';
}
// Close on overlay click
modalOverlay.addEventListener('click', function(e) {
    if (e.target === modalOverlay) closeModal();
});
// Close on Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});

// ── Tab Switching ──────────────────────────────────────────
function switchTab(tab) {
    const loginForm    = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    const tabLogin     = document.getElementById('tabLogin');
    const tabRegister  = document.getElementById('tabRegister');
    const modalTitle   = document.getElementById('modalTitle');
    const modalSub     = document.getElementById('modalSubtitle');

    if (tab === 'login') {
        loginForm.style.display    = 'block';
        registerForm.style.display = 'none';
        tabLogin.classList.add('active');
        tabRegister.classList.remove('active');
        modalTitle.textContent = 'Welcome Back';
        modalSub.textContent   = 'Sign in to your ICA2S account';
    } else {
        loginForm.style.display    = 'none';
        registerForm.style.display = 'block';
        tabRegister.classList.add('active');
        tabLogin.classList.remove('active');
        modalTitle.textContent = 'Create Account';
        modalSub.textContent   = 'Join the ICA2S 2026 community';
    }
    clearAuthMsg();
}

function clearAuthMsg() {
    const msg = document.getElementById('authMsg');
    if (msg) { msg.style.display = 'none'; msg.innerHTML = ''; }
}

// ── Auto-open modal if there's a PHP message ──────────────
<?php if ($open_modal): ?>
openModal('<?= $active_tab ?>');
document.getElementById('modalBox').scrollTop = 0;
<?php endif; ?>

// ── Mobile Nav ─────────────────────────────────────────────
function toggleMobileNav() {
    const nav = document.getElementById('mobileNav');
    nav.classList.toggle('open');
}
function closeMobileNav() {
    document.getElementById('mobileNav').classList.remove('open');
}

// ── Contact Form (front-end only demo) ────────────────────
function submitContact() {
    const fname   = document.getElementById('cf-fname').value.trim();
    const email   = document.getElementById('cf-email').value.trim();
    const message = document.getElementById('cf-message').value.trim();
    if (!fname || !email || !message) {
        alert('Please fill in Name, Email and Message before sending.');
        return;
    }
    alert('Thank you, ' + fname + '! Your message has been received. We will get back to you shortly.');
    document.getElementById('cf-fname').value    = '';
    document.getElementById('cf-lname').value    = '';
    document.getElementById('cf-email').value    = '';
    document.getElementById('cf-subject').value  = '';
    document.getElementById('cf-message').value  = '';
}

// ── Navbar active link on scroll ──────────────────────────
const sections = document.querySelectorAll('section[id]');
const navLinks  = document.querySelectorAll('.nav-links a');
window.addEventListener('scroll', () => {
    let current = '';
    sections.forEach(sec => {
        if (window.scrollY >= sec.offsetTop - 120) current = sec.getAttribute('id');
    });
    navLinks.forEach(a => {
        a.classList.remove('active');
        if (a.getAttribute('href') === '#' + current) a.classList.add('active');
    });
});
</script>

</body>
</html>
