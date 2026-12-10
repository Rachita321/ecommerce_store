<?php

session_start();

require 'php/db.php';

/* =========================================================
   HELPER
========================================================= */

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* =========================================================
   GET FINDER VALUES
========================================================= */

$isAjax = isset($_GET['ajax']) && $_GET['ajax'] === '1';

$searched = isset($_GET['find_products']) || $isAjax;

$skinType    = isset($_GET['skin_type']) ? trim($_GET['skin_type']) : '';
$concern     = isset($_GET['concern']) ? trim($_GET['concern']) : '';
$productType = isset($_GET['product_type']) ? trim($_GET['product_type']) : '';
$budget      = isset($_GET['budget']) ? trim($_GET['budget']) : '';

$exactRecommendations = [];
$relatedRecommendations = [];

/* =========================================================
   VALID VALUES (Security & Validation)
========================================================= */

$validSkinTypes = ['dry', 'oily', 'combination', 'sensitive', 'normal'];
$validConcerns = ['acne', 'dryness', 'dark-spots', 'dullness', 'aging', 'sun-damage', 'sensitivity'];
$validProductTypes = ['facewash', 'serum', 'moisturizer', 'sunscreen', 'oil'];
$validBudgets = ['under-500', '500-1000', '1000-2000', '2000-plus'];

if (!in_array($skinType, $validSkinTypes, true)) $skinType = '';
if (!in_array($concern, $validConcerns, true)) $concern = '';
if (!in_array($productType, $validProductTypes, true)) $productType = '';
if (!in_array($budget, $validBudgets, true)) $budget = '';

/* =========================================================
   KEYWORD DICTIONARIES
========================================================= */

$productTypeKeywords = [
    'facewash' => ['face wash', 'facewash', 'cleanser', 'cleansing'],
    'serum' => ['serum'],
    'moisturizer' => ['moisturizer', 'moisturiser', 'moisturizing', 'cream'],
    'sunscreen' => ['sunscreen', 'sun screen', 'spf'],
    'oil' => ['facial oil', 'face oil', 'skin oil']
];

$skinTypeKeywords = [
    'dry' => ['dry skin', 'dryness', 'dehydrated', 'hydrating', 'hydration', 'nourishing', 'hyaluronic'],
    'oily' => ['oily skin', 'oil control', 'excess oil', 'sebum', 'non-comedogenic', 'salicylic acid'],
    'combination' => ['combination skin', 'balanced skin', 'balancing'],
    'sensitive' => ['sensitive skin', 'gentle', 'soothing', 'calming', 'fragrance-free', 'hypoallergenic'],
    'normal' => ['normal skin', 'balanced', 'gentle']
];

$concernKeywords = [
    'acne' => ['acne', 'blemish', 'breakout', 'pimple', 'salicylic acid', 'tea tree'],
    'dryness' => ['dryness', 'dry skin', 'dehydrated', 'hydrating', 'ceramide'],
    'dark-spots' => ['dark spot', 'hyperpigmentation', 'pigmentation', 'uneven skin tone', 'brightening', 'vitamin c', 'niacinamide'],
    'dullness' => ['dull skin', 'dullness', 'brightening', 'glow', 'radiance', 'exfoliating'],
    'aging' => ['aging', 'anti-aging', 'fine line', 'wrinkle', 'firming', 'retinol', 'collagen'],
    'sun-damage' => ['sun damage', 'uv damage', 'spf', 'sunscreen', 'sun protection', 'after sun'],
    'sensitivity' => ['sensitive skin', 'gentle', 'calming', 'soothing', 'irritation', 'fragrance-free']
];

/* =========================================================
   HELPER FUNCTIONS
========================================================= */

function hasKeywordMatch($text, $keywords) {
    foreach ($keywords as $keyword) {
        if ($keyword !== '' && strpos($text, strtolower($keyword)) !== false) {
            return true;
        }
    }
    return false;
}

function matchesBudget($price, $budget) {
    $price = (float)$price;
    switch ($budget) {
        case 'under-500': return $price < 500;
        case '500-1000': return $price >= 500 && $price <= 1000;
        case '1000-2000': return $price > 1000 && $price <= 2000;
        case '2000-plus': return $price > 2000;
        default: return true;
    }
}

/* =========================================================
   FIND PRODUCTS ENGINE
========================================================= */

if ($searched) {
    $sql = "SELECT * FROM products WHERE status = 'Active' AND stock > 0";
    $result = mysqli_query($conn, $sql);

    if ($result) {
        while ($product = mysqli_fetch_assoc($result)) {
            $price = (float)($product['price'] ?? 0);
            
            // Combine all searchable text for this product
            $searchText = strtolower(implode(' ', [
                $product['name'] ?? '',
                $product['category'] ?? '',
                $product['description'] ?? '',
                $product['benefits'] ?? '',
                $product['ingredients'] ?? '',
                $product['how_to_use'] ?? ''
            ]));

            $score = 0;
            $maxScore = 0;
            $reasons = [];

            // 1. Check Product Type
            if ($productType !== '') {
                $maxScore += 2; // Type is highly important
                if (hasKeywordMatch($searchText, $productTypeKeywords[$productType])) {
                    $score += 2;
                    $reasons[] = 'Product Type';
                }
            }

            // 2. Check Skin Type
            if ($skinType !== '') {
                $maxScore += 2;
                if (hasKeywordMatch($searchText, $skinTypeKeywords[$skinType])) {
                    $score += 2;
                    $reasons[] = 'Skin Type';
                }
            }

            // 3. Check Concern
            if ($concern !== '') {
                $maxScore += 2;
                if (hasKeywordMatch($searchText, $concernKeywords[$concern])) {
                    $score += 2;
                    $reasons[] = 'Skin Concern';
                }
            }

            // 4. Check Budget
            if ($budget !== '') {
                $maxScore += 1; // Budget is a lighter weight
                if (matchesBudget($price, $budget)) {
                    $score += 1;
                    $reasons[] = 'Budget';
                }
            }

            $product['_score'] = $score;
            $product['_maxScore'] = $maxScore;
            $product['_reasons'] = $reasons;

            // Categorize products
            if ($maxScore > 0 && $score === $maxScore) {
                // 100% Exact Match
                $exactRecommendations[] = $product;
            } elseif ($score >= ($maxScore / 2) && $score > 0) {
                // At least 50% match = Related
                $relatedRecommendations[] = $product;
            }
        }
        mysqli_free_result($result);
    }

    // Sort Exact Matches by Score then Featured
    usort($exactRecommendations, function ($a, $b) {
        if ($a['_score'] !== $b['_score']) return $b['_score'] <=> $a['_score'];
        $featA = ($a['featured'] ?? '') === 'Yes' ? 1 : 0;
        $featB = ($b['featured'] ?? '') === 'Yes' ? 1 : 0;
        return $featB <=> $featA;
    });

    // Sort Related Matches by Score
    usort($relatedRecommendations, function ($a, $b) {
        if ($a['_score'] !== $b['_score']) return $b['_score'] <=> $a['_score'];
        return strtotime($b['created_at'] ?? 'now') <=> strtotime($a['created_at'] ?? 'now');
    });

    // Limit results
    $exactRecommendations = array_slice($exactRecommendations, 0, 12);
    $relatedRecommendations = array_slice($relatedRecommendations, 0, 8);
}

// If AJAX request, only return the results HTML block
if ($isAjax) {
    ob_start();
    include 'includes/finder_results.php'; // We will extract this into a partial file below
    $html = ob_get_clean();
    echo $html;
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skincare Finder | GlowCare</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/skincare-finder.css">
    <link rel="stylesheet" href="css/footer.css">
</head>
<body>

<?php include 'includes/header.php'; ?>

<section class="finder-hero">
    <div class="finder-hero-content">
        <div class="finder-icon"><i class="bi bi-stars"></i></div>
        <span class="finder-label">GLOWCARE SKINCARE FINDER</span>
        <h1>Find Products Made<br><span>For Your Skin</span></h1>
        <p>Tell us a little about your skin and your skincare goals. We'll help you discover products from GlowCare that match your needs.</p>
    </div>
</section>

<section class="finder-section">
    <div class="finder-container">
        <form method="GET" action="skincare_finder.php" class="finder-form" id="skincareForm">
            <input type="hidden" name="find_products" value="1">

            <!-- SKIN TYPE -->
            <div class="finder-question">
                <div class="question-number">01</div>
                <div class="question-content">
                    <h2><i class="bi bi-droplet"></i> What is your skin type?</h2>
                    <p>Choose the option that best describes your skin.</p>
                    
                    <div class="option-grid">
                        <?php
                        $skins = [
                            'dry' => ['bi-moisture', 'Dry', 'Tight or flaky skin'],
                            'oily' => ['bi-droplet-half', 'Oily', 'Shiny or greasy skin'],
                            'combination' => ['bi-circle-half', 'Combination', 'Oily and dry areas'],
                            'sensitive' => ['bi-heart', 'Sensitive', 'Easily irritated skin'],
                            'normal' => ['bi-emoji-smile', 'Normal', 'Balanced skin']
                        ];
                        foreach ($skins as $val => $data):
                        ?>
                        <label class="finder-option">
                            <input type="radio" name="skin_type" value="<?= $val ?>" <?= $skinType === $val ? 'checked' : '' ?>>
                            <span class="option-card">
                                <i class="bi <?= $data[0] ?>"></i>
                                <strong><?= $data[1] ?></strong>
                                <small><?= $data[2] ?></small>
                            </span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- CONCERN -->
            <div class="finder-question">
                <div class="question-number">02</div>
                <div class="question-content">
                    <h2><i class="bi bi-stars"></i> What is your main skin concern?</h2>
                    <p>Select the concern you want to focus on.</p>
                    
                    <div class="option-grid">
                        <?php
                        $concerns = [
                            'acne' => ['bi-circle', 'Acne', 'Breakouts & blemishes'],
                            'dryness' => ['bi-droplet', 'Dryness', 'Need more hydration'],
                            'dark-spots' => ['bi-brightness-high', 'Dark Spots', 'Uneven skin tone'],
                            'dullness' => ['bi-sun', 'Dullness', 'Lack of brightness'],
                            'aging' => ['bi-clock-history', 'Aging', 'Fine lines & firmness'],
                            'sun-damage' => ['bi-sun-fill', 'Sun Damage', 'Protection & recovery'],
                            'sensitivity' => ['bi-heart', 'Sensitivity', 'Calm & gentle care']
                        ];
                        foreach ($concerns as $val => $data):
                        ?>
                        <label class="finder-option">
                            <input type="radio" name="concern" value="<?= $val ?>" <?= $concern === $val ? 'checked' : '' ?>>
                            <span class="option-card">
                                <i class="bi <?= $data[0] ?>"></i>
                                <strong><?= $data[1] ?></strong>
                                <small><?= $data[2] ?></small>
                            </span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- PRODUCT TYPE -->
            <div class="finder-question">
                <div class="question-number">03</div>
                <div class="question-content">
                    <h2><i class="bi bi-bag-heart"></i> What kind of product are you looking for?</h2>
                    <p>Pick the product category you want.</p>
                    
                    <div class="select-wrapper">
                        <select name="product_type" class="finder-select">
                            <option value="">Any skincare product</option>
                            <option value="facewash" <?= $productType === 'facewash' ? 'selected' : '' ?>>Face Wash / Cleanser</option>
                            <option value="serum" <?= $productType === 'serum' ? 'selected' : '' ?>>Serum</option>
                            <option value="moisturizer" <?= $productType === 'moisturizer' ? 'selected' : '' ?>>Moisturizer</option>
                            <option value="sunscreen" <?= $productType === 'sunscreen' ? 'selected' : '' ?>>Sunscreen</option>
                            <option value="oil" <?= $productType === 'oil' ? 'selected' : '' ?>>Facial / Skin Oil</option>
                        </select>
                        <i class="bi bi-chevron-down"></i>
                    </div>
                </div>
            </div>

            <!-- BUDGET -->
            <div class="finder-question">
                <div class="question-number">04</div>
                <div class="question-content">
                    <h2><i class="bi bi-wallet2"></i> What is your budget?</h2>
                    <p>Choose a price range that works for you.</p>
                    
                    <div class="budget-grid">
                        <?php
                        $budgets = [
                            'under-500' => 'Under NPR 500',
                            '500-1000' => 'NPR 500 - 1,000',
                            '1000-2000' => 'NPR 1,000 - 2,000',
                            '2000-plus' => 'NPR 2,000+'
                        ];
                        foreach ($budgets as $val => $label):
                        ?>
                        <label class="budget-option">
                            <input type="radio" name="budget" value="<?= $val ?>" <?= $budget === $val ? 'checked' : '' ?>>
                            <span><?= $label ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="finder-submit">
                <button type="submit" class="find-btn">
                    <i class="bi bi-stars"></i> Find My Products <i class="bi bi-arrow-right"></i>
                </button>
            </div>
        </form>
    </div>
</section>

<!-- RESULTS AREA -->
<div id="resultsContainer" class="<?= $searched ? 'show-results' : 'hide-results' ?>">
    <?php 
    if ($searched) {
        include 'includes/finder_results.php'; 
    }
    ?>
</div>

<?php include 'includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('skincareForm');
    const resultsContainer = document.getElementById('resultsContainer');
    const radios = form.querySelectorAll('input[type="radio"]');
    const selects = form.querySelectorAll('select');

    // Live AJAX filtering
    function fetchResults() {
        const formData = new FormData(form);
        formData.append('ajax', '1');
        
        const searchParams = new URLSearchParams(formData).toString();
        
        // Add loading state
        resultsContainer.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-success" role="status"></div><p class="mt-3">Finding your perfect products...</p></div>';
        resultsContainer.classList.remove('hide-results');
        resultsContainer.classList.add('show-results');

        fetch('skincare_finder.php?' + searchParams)
            .then(response => response.text())
            .then(html => {
                resultsContainer.innerHTML = html;
                // Scroll smoothly to results
                resultsContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
            })
            .catch(error => {
                console.error('Error:', error);
                resultsContainer.innerHTML = '<div class="alert alert-danger">Something went wrong. Please try again.</div>';
            });
    }

    // Trigger on radio change
    radios.forEach(radio => {
        radio.addEventListener('change', fetchResults);
    });

    // Trigger on select change
    selects.forEach(select => {
        select.addEventListener('change', fetchResults);
    });

    // Standard form submission (fallback if JS is disabled)
    form.addEventListener('submit', function(e) {
        // Let it submit normally if they hit the button
    });
});
</script>

</body>
</html>