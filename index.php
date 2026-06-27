<?php
session_start();
require_once './config/db.php';

$wishlistIds = [];
$userId = $_SESSION['user_id'] ?? null;
if ($userId) {
    $stmtWish = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
    $stmtWish->execute([$userId]);
    $wishlistIds = $stmtWish->fetchAll(PDO::FETCH_COLUMN);
}

if (!isset($_SESSION['counted_visit'])) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $visitor_country = 'Unknown';
    if ($ip !== '127.0.0.1' && $ip !== '::1') {
        $ctx = stream_context_create(['http' => ['timeout' => 2]]);
        $api_res = @file_get_contents("http://ip-api.com/json/{$ip}", false, $ctx);
        if ($api_res) {
            $details = json_decode($api_res);
            if ($details && $details->status == 'success') {
                $visitor_country = $details->countryCode;
            }
        }
    }
    $stmt = $pdo->prepare("INSERT INTO site_analytics (visit_date, visit_time, country_code, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->execute([date('Y-m-d'), date('H:i:s'), $visitor_country, $ip]);
    $_SESSION['counted_visit'] = true;
}

$stmtMainAd = $pdo->prepare("SELECT * FROM advertisements WHERE ad_type = 'main_banner' AND is_active = 1");
$stmtMainAd->execute();
$mainAds = $stmtMainAd->fetchAll(PDO::FETCH_ASSOC);

$stmtAdCats = $pdo->prepare("SELECT DISTINCT c.* FROM categories c JOIN advertisements a ON c.id = a.category_id WHERE c.parent_id IS NULL AND a.ad_type = 'category_banner' AND a.is_active = 1");
$stmtAdCats->execute();
$adCategories = $stmtAdCats->fetchAll(PDO::FETCH_ASSOC);

$adCatIds = array_column($adCategories, 'id');
$needed = 5 - count($adCategories);
$randCategories = [];

if ($needed > 0) {
    if (!empty($adCatIds)) {
        $placeholders = implode(',', array_fill(0, count($adCatIds), '?'));
        $sql = "SELECT * FROM categories WHERE parent_id IS NULL AND id NOT IN ($placeholders) ORDER BY RAND() LIMIT $needed";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($adCatIds);
    } else {
        $sql = "SELECT * FROM categories WHERE parent_id IS NULL ORDER BY RAND() LIMIT $needed";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
    }
    $randCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$categories = array_merge($adCategories, $randCategories);

$stmtBrands = $pdo->prepare("SELECT * FROM brands ORDER BY id DESC LIMIT 4");
$stmtBrands->execute();
$brandsList = $stmtBrands->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />

  <title>ديار ستور | أدوات منزلية وديكورات فاخرة - Diyar Store</title>
  <meta name="description" content="ديار ستور وجهتك الأولى لأرقى الأدوات المنزلية والديكورات الفاخرة. تسوق أحدث التشكيلات بجودة عالية وأسعار مميزة. Diyar Store - Premium home tools and decor." />
  <meta name="keywords" content="ديار ستور, أدوات منزلية, ديكورات, دياز, متجر أدوات, diyar store, home tools, home decor, housewares, Egypt, مصر" />
  <meta name="author" content="Diyar Store" />
  <meta name="robots" content="index, follow" />
  <link rel="canonical" href="https://diyar-store.com/" />

  <meta property="og:type" content="website" />
  <meta property="og:url" content="https://diyar-store.com/" />
  <meta property="og:title" content="ديار ستور | أدوات منزلية وديكورات فاخرة" />
  <meta property="og:description" content="اكتشف تشكيلة ديار ستور من الأدوات المنزلية والديكورات الفاخرة. جودة عالية، أسعار منافسة، وشحن سريع." />
  <meta property="og:image" content="https://diyar-store.com/assets/images/og-image.jpg" />
  <meta property="og:image:width" content="1200" />
  <meta property="og:image:height" content="630" />
  <meta property="og:site_name" content="Diyar Store" />
  <meta property="og:locale" content="ar_EG" />
  <meta property="og:locale:alternate" content="en_US" />

  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:url" content="https://diyar-store.com/" />
  <meta name="twitter:title" content="ديار ستور | أدوات منزلية وديكورات فاخرة" />
  <meta name="twitter:description" content="اكتشف تشكيلة ديار ستور من الأدوات المنزلية والديكورات الفاخرة. جودة عالية، أسعار منافسة، وشحن سريع." />
  <meta name="twitter:image" content="https://diyar-store.com/assets/images/og-image.jpg" />

  <meta name="theme-color" content="#5a4031" />
  <meta name="msapplication-TileColor" content="#5a4031" />
  <meta name="application-name" content="Diyar Store" />
  <meta name="apple-mobile-web-app-title" content="ديار ستور" />
  <meta name="apple-mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-status-bar-style" content="default" />
  <meta name="format-detection" content="telephone=yes" />
  <meta name="geo.region" content="EG" />
  <meta name="geo.placename" content="Egypt" />
  <meta name="language" content="Arabic" />
  <meta name="revisit-after" content="7 days" />
  <meta name="rating" content="general" />

  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "Store",
    "name": "ديار ستور",
    "alternateName": "Diyar Store",
    "url": "https://diyar-store.com",
    "logo": "https://diyar-store.com/assets/images/logo.png",
    "image": "https://diyar-store.com/assets/images/og-image.jpg",
    "description": "ديار ستور وجهتك الأولى لأرقى الأدوات المنزلية والديكورات الفاخرة بجودة عالية وأسعار مميزة.",
    "telephone": "+201123284332",
    "priceRange": "$$",
    "currenciesAccepted": "EGP",
    "paymentAccepted": "Cash, Credit Card",
    "areaServed": "EG",
    "address": {
      "@type": "PostalAddress",
      "addressCountry": "EG"
    },
    "sameAs": [
      "https://www.facebook.com/share/18xQNjLpPb/",
      "https://www.instagram.com/memoz_home",
      "https://wa.me/201123284332"
    ]
  }
  </script>

  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css" />
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { cairo: ['Cairo', 'sans-serif'] },
          colors: {
            brand: { brown: '#5a4031', beige: '#c29c7d', light: '#faf8f5', border: '#eae3de' }
          }
        }
      }
    }
  </script>
  <style>
    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body { font-family: 'Cairo', sans-serif; background: #faf8f5; color: #5a4031; }
    .scrollbar-hide::-webkit-scrollbar { display: none; }
    .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
    .owl-theme .owl-dots { text-align: center; margin-top: 20px !important; }
    .owl-theme .owl-dots .owl-dot.active span, .owl-theme .owl-dots .owl-dot:hover span { background: #5a4031 !important; transform: scale(1.3); }
    .owl-theme .owl-dots .owl-dot span { background: #eae3de !important; width: 8px; height: 8px; transition: all 0.3s ease; }
    .products-slider .owl-stage { display: flex; align-items: stretch; }
    .products-slider .owl-item { display: flex; }
    .products-slider .owl-item > div { width: 100%; }
    .filter-btn.active { background: #5a4031; color: #ffffff; border-color: transparent; }
    .product-card { transition: opacity 0.3s ease, transform 0.3s ease; height: 100%; }
  </style>
</head>
<body class="text-brand-brown antialiased">
  <div id="mobileMenuBackdrop" class="fixed inset-0 z-40 hidden bg-brand-brown/40 backdrop-blur-sm"></div>

  <?php include './includes/aside.php'; ?>
  <?php include './includes/header.php'; ?>

  <main id="main-content" class="bg-white">
    
    <section id="offers" class="bg-brand-light/30 pt-6 pb-12">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="owl-carousel owl-theme hero-slider w-full rounded-3xl overflow-hidden border border-brand-border shadow-sm">
          <?php if(count($mainAds) > 0): ?>
            <?php foreach($mainAds as $ad): ?>
              <a href="<?= !empty($ad['redirect_url']) ? htmlspecialchars($ad['redirect_url']) : '#' ?>" class="block w-full h-[200px] sm:h-[350px] lg:h-[500px]">
                <img src="./admin/<?= ltrim($ad['image_url'], '/') ?>" alt="إعلان" class="w-full h-full object-cover">
              </a>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="w-full h-[200px] sm:h-[350px] lg:h-[500px] bg-brand-brown p-6 sm:p-8 text-white flex flex-col justify-center items-center text-center">
              <div class="max-w-2xl z-10">
                <h4 class="text-2xl font-black leading-tight sm:text-4xl lg:text-5xl">اكتشف تشكيلة الموسم</h4>
                <p class="mt-3 sm:mt-4 text-sm sm:text-base leading-relaxed text-brand-light/80">أرقى الأدوات المنزلية بتصاميم عصرية تناسب ذوقك وتضيف الدفء لمنزلك.</p>
                <div class="mt-6 sm:mt-8">
                  <a href="https://diyar-store.com/pages/products.php" class="border border-brand-beige bg-brand-beige px-8 py-2.5 sm:px-10 sm:py-3 text-sm font-bold text-white rounded-full transition-colors hover:bg-transparent hover:text-brand-beige">تسوق الآن</a>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <?php foreach($categories as $category): ?>
      <?php
        $stmtCatAds = $pdo->prepare("SELECT * FROM advertisements WHERE category_id = :cat_id AND ad_type = 'category_banner' AND is_active = 1");
        $stmtCatAds->execute(['cat_id' => $category['id']]);
        $catAds = $stmtCatAds->fetchAll(PDO::FETCH_ASSOC);

        $stmtMainProducts = $pdo->prepare("
            SELECT p.*, pi.image_url
            FROM products p
            JOIN product_images pi ON p.id = pi.product_id AND pi.is_main = 1
            WHERE (p.category_id = :cat_id OR p.category_id IN (SELECT id FROM categories WHERE parent_id = :cat_id))
            AND pi.image_url IS NOT NULL AND TRIM(pi.image_url) != ''
            ORDER BY p.id DESC
        ");
        $stmtMainProducts->execute(['cat_id' => $category['id']]);
        $rawMainProducts = $stmtMainProducts->fetchAll(PDO::FETCH_ASSOC);

        $mainProducts = [];
        foreach($rawMainProducts as $p) {
            if(file_exists('./admin/' . ltrim($p['image_url'], '/'))) {
                $mainProducts[] = $p;
            }
            if(count($mainProducts) == 12) break;
        }

        $hasContent = count($mainProducts) > 0;
      ?>

      <?php if($hasContent): ?>
        <section id="category-<?= $category['id'] ?>" class="py-14 sm:py-16 border-b border-brand-border">
          <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            
            <div class="mb-8 sm:mb-10 flex flex-col gap-4 sm:gap-6 md:flex-row md:items-end md:justify-between border-b border-brand-border pb-4 sm:pb-6">
              <div>
                <h2 class="text-2xl sm:text-3xl font-black text-brand-brown">
                  <a href="./pages/products.php?category=<?= $category['id'] ?>" class="hover:text-brand-beige transition-colors">
                    <?= htmlspecialchars($category['name']) ?>
                  </a>
                </h2>
              </div>
              <div class="flex flex-wrap gap-2 filter-btns" data-category="<?= $category['id'] ?>">
                <button class="filter-btn active bg-brand-brown px-4 sm:px-5 py-2 text-xs sm:text-sm font-bold text-white border border-brand-brown rounded-full transition-colors" data-filter="all">الكل</button>
                <button class="filter-btn border border-brand-border px-4 sm:px-5 py-2 text-xs sm:text-sm font-bold text-brand-brown rounded-full transition-colors hover:border-brand-beige hover:text-brand-beige" data-filter="bestsellers">الأكثر مبيعاً</button>
                <button class="filter-btn border border-brand-border px-4 sm:px-5 py-2 text-xs sm:text-sm font-bold text-brand-brown rounded-full transition-colors hover:border-brand-beige hover:text-brand-beige" data-filter="new">وصل حديثاً</button>
                <button class="filter-btn border border-brand-border px-4 sm:px-5 py-2 text-xs sm:text-sm font-bold text-brand-brown rounded-full transition-colors hover:border-brand-beige hover:text-brand-beige" data-filter="sale">تخفيضات</button>
              </div>
            </div>

            <?php if(count($catAds) > 0): ?>
              <div class="mb-8 sm:mb-10">
                <div class="owl-carousel owl-theme category-slider border border-brand-border rounded-2xl overflow-hidden shadow-sm">
                  <?php foreach($catAds as $catAd): ?>
                    <?php
                      $desktopImg = !empty($catAd['image_url']) ? './admin/' . ltrim($catAd['image_url'], '/') : '';
                      $mobileImg  = !empty($catAd['mobile_image_url']) ? './admin/' . ltrim($catAd['mobile_image_url'], '/') : $desktopImg;
                    ?>
                    <a href="<?= !empty($catAd['redirect_url']) ? htmlspecialchars($catAd['redirect_url']) : '#' ?>" class="block w-full">
                      <div class="hidden sm:block h-[180px] lg:h-[250px] w-full bg-center bg-cover bg-no-repeat" style="background-image: url('<?= $desktopImg ?>');"></div>
                      <div class="block sm:hidden h-[120px] w-full bg-center bg-cover bg-no-repeat" style="background-image: url('<?= $mobileImg ?>');"></div>
                    </a>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <div class="products-slider-wrapper" data-category="<?= $category['id'] ?>">
              <div class="owl-carousel owl-theme products-slider" id="slider-<?= $category['id'] ?>">
                <?php foreach($mainProducts as $product): ?>
                  <?php
                    $isNew = isset($product['created_at']) && (strtotime($product['created_at']) > strtotime('-30 days'));
                    $isSale = !empty($product['sale_price']);
                    $isFavorited = in_array($product['id'], $wishlistIds);
                  ?>
                  <div class="product-card" data-new="<?= $isNew ? '1' : '0' ?>" data-sale="<?= $isSale ? '1' : '0' ?>" data-rating="<?= floatval($product['rating']) ?>">
                    <?php include './includes/product-card.php'; ?>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="no-results hidden mt-8 text-center py-10 text-brand-brown/50 font-bold">
                لا توجد منتجات مطابقة لهذا الفلتر.
              </div>
            </div>
            
          </div>
        </section>
      <?php endif; ?>
    <?php endforeach; ?>

    <section id="brands" class="bg-brand-light/30 py-16 sm:py-20">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-10 sm:mb-12 text-center">
          <h3 class="text-2xl sm:text-3xl font-black text-brand-brown">علامات تجارية نثق بها</h3>
          <p class="text-brand-brown/60 text-sm font-semibold mt-2">شركاؤنا في تقديم الجودة الفائقة لمنزلك</p>
        </div>
        <div class="grid gap-4 sm:gap-6 grid-cols-2 lg:grid-cols-4">
          <?php if(count($brandsList) > 0): ?>
            <?php foreach($brandsList as $brand): ?>
              <div class="flex h-[100px] sm:h-[120px] items-center justify-center rounded-2xl border border-brand-border bg-white p-4 sm:p-6 text-lg sm:text-xl font-black text-brand-brown transition-colors hover:border-brand-beige shadow-sm">
                <?php if(!empty($brand['logo']) && strpos($brand['logo'], 'default-logo') === false): ?>
                  <img src="./admin/<?= ltrim(htmlspecialchars($brand['logo']), '/') ?>" alt="<?= htmlspecialchars($brand['name']) ?>" class="max-h-12 sm:max-h-16 w-auto object-contain grayscale hover:grayscale-0 transition-all duration-500">
                <?php else: ?>
                  <?= htmlspecialchars($brand['name']) ?>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </section>

  </main>

  <?php include './includes/footer.php'; ?>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>
  <script>
    $(document).ready(function(){
      $(".hero-slider").owlCarousel({
        rtl: true, 
        items: 1, 
        loop: true, 
        autoplay: true, 
        autoplayTimeout: 5000, 
        autoplayHoverPause: true, 
        dots: true, 
        nav: false
      });

      $(".category-slider").owlCarousel({
        rtl: true, 
        items: 1, 
        loop: true, 
        autoplay: true, 
        autoplayTimeout: 4000, 
        autoplayHoverPause: true, 
        dots: false, 
        nav: false
      });

      var sliderConfig = {
        rtl: true, 
        loop: false, 
        nav: false, 
        dots: false, 
        margin: 16,
        responsive: {
          0:    { items: 2, margin: 10 },
          640:  { items: 3, margin: 16 },
          1024: { items: 4, margin: 24 }
        }
      };

      $(".products-slider").owlCarousel(sliderConfig);

      $(document).on('click', '.filter-btn', function(){
        var $btn      = $(this);
        var $group    = $btn.closest('.filter-btns');
        var catId     = $group.data('category');
        var filter    = $btn.data('filter');
        var $wrapper  = $('.products-slider-wrapper[data-category="' + catId + '"]');
        var $slider   = $wrapper.find('.products-slider');
        var $noResult = $wrapper.find('.no-results');

        $group.find('.filter-btn')
          .removeClass('active bg-brand-brown text-white border-brand-brown')
          .addClass('border-brand-border text-brand-brown');

        $btn.addClass('active bg-brand-brown text-white border-brand-brown')
            .removeClass('border-brand-border text-brand-brown');

        $slider.trigger('destroy.owl.carousel').removeClass('owl-carousel owl-loaded owl-drag');
        $slider.find('.owl-stage-outer').children().unwrap();
        $slider.removeData();

        var $cards = $slider.find('.product-card');
        var visibleCount = 0;

        $cards.each(function(){
          var $card      = $(this);
          var isNew      = $card.data('new') == '1';
          var isSale     = $card.data('sale') == '1';
          var rating     = parseFloat($card.data('rating')) || 0;
          var show       = false;

          if      (filter === 'all')         show = true;
          else if (filter === 'new')         show = isNew;
          else if (filter === 'sale')        show = isSale;
          else if (filter === 'bestsellers') show = rating >= 4.5;

          if(show){
            $card.show();
            visibleCount++;
          } else {
            $card.hide();
          }
        });

        if(visibleCount === 0){
          $noResult.removeClass('hidden');
          $slider.hide();
        } else {
          $noResult.addClass('hidden');
          $slider.show();
          $slider.addClass('owl-carousel').owlCarousel(sliderConfig);
        }
      });
    });
  </script>
  <script src="./assets/script/app.js"></script>
</body>
</html>