<?php
$page_meta_title = 'Irk Ansiklopedisi | Petrova';
$page_meta_description = 'Köpek ve kedi ırklarını Petrova ırk ansiklopedisinde inceleyin.';
include 'layouts/header.php'; 
include 'app/breeds_data.php';

$active_cat = isset($_GET['type']) ? $_GET['type'] : 'dog';
?>

<style>
    .breeds-container { max-width: 1200px; margin: 0 auto; padding: 2.5rem 5% 5rem; }
    
    .category-tabs { display: flex; justify-content: center; gap: 1rem; margin-bottom: 4rem; flex-wrap: wrap; }
    .tab-item { 
        background: white; padding: 1rem 2.5rem; border-radius: 50px; text-decoration: none; 
        color: #555; font-weight: 700; font-size: 1rem; box-shadow: 0 10px 25px rgba(0,0,0,0.05); 
        border: 2px solid transparent; transition: 0.3s; display: flex; align-items: center; 
    }
    .tab-item i { margin-right: 0.8rem; font-size: 1.2rem; }
    .tab-item:hover { transform: translateY(-3px); border-color: #2ecc71; }
    .tab-item.active { background: #2ecc71; color: white; border-color: #2ecc71; }

    .sub-cat-title { font-size: 1.8rem; font-weight: 800; color: #2d3436; margin: 4rem 0 2rem; display: flex; align-items: center; gap: 1rem; }
    .sub-cat-title::after { content: ''; flex: 1; height: 2px; background: #eee; }

    .breed-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 2rem; }
    .breed-card { background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid #eee; transition: 0.3s; height: 100%; display: flex; flex-direction: column; }
    .breed-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
    .breed-img { width: 100%; height: 220px; object-fit: cover; }
    
    .breed-content { padding: 1.5rem; flex-grow: 1; }
    .breed-name { font-size: 1.3rem; font-weight: 800; margin-bottom: 0.6rem; color: #2d3436; }
    .breed-desc { font-size: 0.9rem; color: #636e72; line-height: 1.6; margin-bottom: 1.5rem; height: 4.5rem; overflow: hidden; }
    
    .stat-row { margin-bottom: 0.8rem; }
    .stat-label { display: flex; justify-content: space-between; font-size: 0.75rem; font-weight: 800; color: #2d3436; margin-bottom: 0.3rem; text-transform: uppercase; opacity: 0.7; }
    .stat-bar { height: 6px; background: #f0f2f5; border-radius: 10px; }
    .stat-fill { height: 100%; background: #2ecc71; border-radius: 10px; }

    @media (max-width: 768px) {
        .breeds-container { padding-top: 2rem; }
        .tab-item { padding: 0.8rem 1.5rem; font-size: 0.9rem; }
    }
</style>

<div class="breeds-container">
    <div class="category-tabs">
        <a href="?type=dog" class="tab-item <?php echo $active_cat == 'dog' ? 'active' : ''; ?>"><i class="fas fa-dog"></i> Köpek Irkları</a>
        <a href="?type=cat" class="tab-item <?php echo $active_cat == 'cat' ? 'active' : ''; ?>"><i class="fas fa-cat"></i> Kedi Irkları</a>
    </div>

    <?php if (isset($breeds_data[$active_cat])): ?>
        <?php foreach ($breeds_data[$active_cat] as $sub_title => $breeds): ?>
            <h2 class="sub-cat-title"><?php echo $sub_title; ?></h2>
            <div class="breed-grid">
                <?php foreach ($breeds as $breed): ?>
                    <div class="breed-card">
                        <img src="<?php echo htmlspecialchars($breed['img'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($breed['name'], ENT_QUOTES, 'UTF-8'); ?>" class="breed-img" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars(petrova_asset('img/no-image.png'), ENT_QUOTES, 'UTF-8'); ?>';">
                        <div class="breed-content">
                            <h3 class="breed-name"><?php echo $breed['name']; ?></h3>
                            <p class="breed-desc"><?php echo $breed['desc']; ?></p>
                            
                            <div class="breed-stats">
                                <?php foreach ($breed['stats'] as $label => $val): ?>
                                    <div class="stat-row">
                                        <div class="stat-label"><span><?php echo $label; ?></span><span><?php echo $val; ?>/5</span></div>
                                        <div class="stat-bar"><div class="stat-fill" style="width: <?php echo ($val * 20); ?>%;"></div></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'layouts/footer.php'; ?>
