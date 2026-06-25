<?php
$page_meta_title = 'Bakım Rehberi | Petrova';
$page_meta_description = 'Can dostlar için temel bakım rehberlerini Petrova üzerinde okuyun.';
include '../layouts/header.php'; 
include '../app/data/data_care.php';

// Get active category from URL, default to 'köpek'
$active_guide = isset($_GET['type']) ? $_GET['type'] : 'köpek';
$guide = isset($care_guides[$active_guide]) ? $care_guides[$active_guide] : $care_guides['köpek'];
?>

<style>
    .care-dashboard {
        display: flex;
        min-height: calc(100vh - 80px);
        background: #f0f2f5;
    }

    /* Sidebar Navigation */
    .care-sidebar {
        width: 240px;
        background: white;
        padding: 1.5rem 0.8rem;
        box-shadow: 2px 0 10px rgba(0,0,0,0.05);
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        position: sticky;
        top: 80px;
        height: calc(100vh - 80px);
    }

    .sidebar-item {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        padding: 0.8rem 1.2rem;
        border-radius: 12px;
        text-decoration: none;
        color: var(--dark);
        font-weight: 700;
        transition: var(--transition);
        font-size: 0.9rem;
    }

    .sidebar-item i {
        font-size: 1.2rem;
        color: var(--gray);
    }

    .sidebar-item:hover {
        background: var(--light);
    }

    .sidebar-item.active {
        background: var(--primary);
        color: white;
    }

    .sidebar-item.active i {
        color: white;
    }

    /* Main Content Area */
    .care-content {
        flex: 1;
        padding: 2.5rem 4%;
        overflow-y: auto;
    }

    .guide-hero {
        background: white;
        padding: 2rem;
        border-radius: 25px;
        margin-bottom: 2rem;
        box-shadow: var(--shadow);
        display: flex;
        align-items: center;
        gap: 1.5rem;
    }

    .guide-icon-circle {
        width: 70px;
        height: 70px;
        background: var(--primary);
        border-radius: 50%;
        display: flex;
        justify-content: center;
        align-items: center;
        color: white;
        font-size: 2rem;
    }

    .guide-info h1 {
        font-size: 1.8rem;
        margin-bottom: 0.3rem;
    }

    .guide-info p {
        color: var(--gray);
        font-size: 0.95rem;
    }

    /* Grid Layout for Sections */
    .guide-sections-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        gap: 2rem;
    }

    .guide-section-card {
        background: white;
        padding: 1.8rem;
        border-radius: 20px;
        box-shadow: var(--shadow);
        transition: var(--transition);
        border-left: 4px solid var(--primary);
    }

    .guide-section-card:hover {
        transform: translateY(-5px);
    }

    .guide-section-card h3 {
        color: var(--primary);
        font-size: 1.1rem;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }

    .guide-section-card p {
        color: #444;
        line-height: 1.6;
        font-size: 0.9rem;
    }

    .pro-tip {
        margin-top: 2rem;
        background: var(--dark);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        display: flex;
        align-items: center;
        gap: 1.2rem;
        font-size: 0.9rem;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .care-dashboard {
            flex-direction: column;
        }
        .care-sidebar {
            width: 100%;
            height: auto;
            flex-direction: row;
            overflow-x: auto;
            position: relative;
            top: 0;
            padding: 1rem;
        }
        .sidebar-item {
            padding: 0.8rem 1.2rem;
            white-space: nowrap;
        }
    }
</style>

<div class="care-dashboard">
    <!-- Sidebar -->
    <aside class="care-sidebar">
        <?php foreach ($care_guides as $key => $g): ?>
        <a href="?type=<?php echo $key; ?>" class="sidebar-item <?php echo $active_guide == $key ? 'active' : ''; ?>">
            <i class="fas <?php echo $g['icon']; ?>"></i>
            <span><?php echo $g['title']; ?></span>
        </a>
        <?php endforeach; ?>
    </aside>

    <!-- Content -->
    <main class="care-content">
        <div class="guide-hero">
            <div class="guide-icon-circle">
                <i class="fas <?php echo $guide['icon']; ?>"></i>
            </div>
            <div class="guide-info">
                <h1><?php echo $guide['title']; ?></h1>
                <p>Dostunuzun mutluluğu ve sağlığı için hazırladığımız kapsamlı rehber.</p>
            </div>
        </div>

        <div class="guide-sections-grid">
            <?php foreach ($guide['sections'] as $section): ?>
            <div class="guide-section-card">
                <h3><i class="fas fa-star"></i> <?php echo $section['title']; ?></h3>
                <p><?php echo $section['content']; ?></p>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="pro-tip">
            <i class="fas fa-user-md fa-2x" style="color: var(--secondary);"></i>
            <div>
                <strong>Uzman Tavsiyesi</strong>
                <p>Buradaki bilgiler genel bilgilendirme amaçlıdır. Her hayvanın ihtiyacı farklı olabilir, bu yüzden mutlaka düzenli veteriner hekim kontrolü öneriyoruz.</p>
            </div>
        </div>
    </main>
</div>

<?php include '../layouts/footer.php'; ?>
