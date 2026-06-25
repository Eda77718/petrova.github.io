<?php
require_once __DIR__ . '/../../app/security.php';
petrova_require_admin();
if (!isset($page_title)) $page_title = 'Admin';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Petrova | <?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary:#2ecc71; --dark:#1e272e; --sidebar-w:260px; --bg:#f8f9fa; --text-main:#2d3436; }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Plus Jakarta Sans',sans-serif; }
        body { background:var(--bg); color:var(--text-main); display:flex; min-height:100vh; }
        .sidebar { width:var(--sidebar-w); background:var(--dark); color:#fff; padding:2rem 0; display:flex; flex-direction:column; position:fixed; height:100vh; }
        .logo { padding:0 2rem 3rem; display:flex; align-items:center; gap:0.8rem; font-size:1.5rem; font-weight:800; }
        .logo i { color:var(--primary); }
        .menu { list-style:none; flex:1; }
        .menu-item { display:flex; align-items:center; gap:1rem; padding:1rem 2rem; color:rgba(255,255,255,0.6); text-decoration:none; font-weight:600; transition:0.3s; border-left:4px solid transparent; }
        .menu-item:hover, .menu-item.active { background:rgba(255,255,255,0.05); color:#fff; border-left-color:var(--primary); }
        .exit-form { margin:0; }
        .exit-btn { width:calc(100% - 4rem); margin:2rem; padding:1rem; border:0; background:rgba(255,255,255,0.05); border-radius:15px; text-align:center; color:#ff7675; text-decoration:none; font-weight:700; font-size:0.85rem; display:block; cursor:pointer; }
        .main { margin-left:var(--sidebar-w); flex:1; display:flex; flex-direction:column; }
        .top-bar { height:80px; background:#fff; padding:0 3rem; display:flex; align-items:center; justify-content:space-between; box-shadow:0 2px 15px rgba(0,0,0,0.03); }
        .content { padding:1.6rem 1.8rem; width:100%; max-width:calc(100vw - var(--sidebar-w)); }
        .content > * + * { margin-top:1rem; }
        .card { background:#fff; border:1px solid #eee; border-radius:16px; padding:1rem; width:100%; max-width:100%; overflow:hidden; }
        .toolbar { display:flex; gap:0.6rem; margin-bottom:0.8rem; flex-wrap:wrap; }
        .input, .select { padding:0.6rem 0.8rem; border:1px solid #ddd; border-radius:8px; }
        .input { flex:1; }
        .btn { border:none; background:#2ecc71; color:#fff; padding:0.6rem 0.9rem; border-radius:8px; cursor:pointer; font-weight:700; }
        table { width:100%; border-collapse:collapse; }
        th, td { text-align:left; padding:0.7rem; border-bottom:1px solid #f0f0f0; font-size:0.92rem; }
        .table-wrap { width:100%; overflow-x:auto; }
        @media (max-width: 1280px) {
            .top-bar { padding:0 1.4rem; }
            .content { padding:1.2rem; }
        }
        @media (max-width: 900px) {
            body { display:block; }
            .sidebar { width:100%; height:auto; position:static; padding:1rem 0; }
            .logo { padding:0 1rem 1rem; }
            .menu { display:flex; gap:0.3rem; overflow-x:auto; padding:0 0.6rem 0.6rem; }
            .menu-item { border-left:0; border-bottom:3px solid transparent; padding:0.75rem 0.9rem; white-space:nowrap; }
            .menu-item:hover, .menu-item.active { border-left-color:transparent; border-bottom-color:var(--primary); }
            .exit-btn { width:auto; display:inline-block; margin:0.35rem 0 0 0.8rem; padding:0.75rem; }
            .main { margin-left:0; }
            .top-bar { height:auto; min-height:64px; padding:0.9rem 1rem; }
            .content { max-width:100%; padding:1rem; }
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="main">
    <header class="top-bar">
        <div style="font-weight:700; font-size:1.1rem;"><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></div>
        <div style="display:flex; align-items:center; gap:1.5rem;"><div style="width:45px; height:45px; background:#eee; border-radius:12px;"></div></div>
    </header>
    <section class="content">
