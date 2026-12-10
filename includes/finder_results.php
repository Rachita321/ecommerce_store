<?php if ($searched): ?>
<section class="finder-results">
    <div class="results-container">
        
        <div class="results-heading">
            <span>YOUR GLOWCARE PICKS</span>
            <h2>Products For Your Skin</h2>
            <p>Based on the preferences you selected.</p>
        </div>

        <!-- EXACT MATCHES -->
        <?php if (!empty($exactRecommendations)): ?>
            <div class="finder-result-status exact-result">
                <div class="status-icon"><i class="bi bi-check-circle"></i></div>
                <div>
                    <h3>Exact Matches Found</h3>
                    <p>These products match all of your selected requirements.</p>
                </div>
            </div>

            <div class="finder-product-grid">
                <?php foreach ($exactRecommendations as $product): ?>
                    <?php 
                    // Image logic
                    $image = trim((string)($product['image'] ?? ''));
                    $imagePath = ($image === '') ? 'images/no-image.png' : str_replace('\\', '/', $image);
                    if (strpos($imagePath, 'images/') !== 0 && strpos($imagePath, 'uploads/') !== 0 && strpos($imagePath, 'http') !== 0) {
                        $imagePath = 'images/' . ltrim($imagePath, '/');
                    }
                    ?>
                    <article class="finder-product-card">
                        <a href="product_details.php?id=<?= (int)$product['id'] ?>" class="product-image">
                            <img src="<?= e($imagePath) ?>" alt="<?= e($product['name']) ?>" onerror="this.src='images/no-image.png';">
                            <span class="match-badge">100% Match</span>
                            <?php if ((int)$product['stock'] <= 5): ?>
                                <span class="stock-badge">Only <?= (int)$product['stock'] ?> left</span>
                            <?php endif; ?>
                        </a>
                        <div class="product-info">
                            <span class="product-category"><?= e($product['category']) ?></span>
                            <h3><a href="product_details.php?id=<?= (int)$product['id'] ?>"><?= e($product['name']) ?></a></h3>
                            <div class="product-price">NPR <?= number_format((float)$product['price'], 2) ?></div>
                            <a href="product_details.php?id=<?= (int)$product['id'] ?>" class="view-product-btn">View Product <i class="bi bi-arrow-right"></i></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <!-- NO EXACT MATCHES -->
            <div class="no-results">
                <div class="no-results-icon"><i class="bi bi-search"></i></div>
                <h3>No exact match found</h3>
                <p>We couldn't find a product that matches all of your selected requirements.</p>
            </div>

            <!-- RELATED PRODUCTS -->
            <?php if (!empty($relatedRecommendations)): ?>
                <div class="related-heading">
                    <span>YOU MAY ALSO LIKE</span>
                    <h2>Related Products</h2>
                    <p>These products match some of your selected skincare requirements.</p>
                </div>

                <div class="finder-product-grid">
                    <?php foreach ($relatedRecommendations as $product): ?>
                        <?php 
                        $image = trim((string)($product['image'] ?? ''));
                        $imagePath = ($image === '') ? 'images/no-image.png' : str_replace('\\', '/', $image);
                        if (strpos($imagePath, 'images/') !== 0 && strpos($imagePath, 'uploads/') !== 0 && strpos($imagePath, 'http') !== 0) {
                            $imagePath = 'images/' . ltrim($imagePath, '/');
                        }
                        $score = (int)($product['_score'] ?? 0);
                        $maxScore = (int)($product['_maxScore'] ?? 0);
                        ?>
                        <article class="finder-product-card">
                            <a href="product_details.php?id=<?= (int)$product['id'] ?>" class="product-image">
                                <img src="<?= e($imagePath) ?>" alt="<?= e($product['name']) ?>" onerror="this.src='images/no-image.png';">
                                <span class="match-badge"><?= $score ?>/<?= $maxScore ?> Match</span>
                                <?php if ((int)$product['stock'] <= 5): ?>
                                    <span class="stock-badge">Only <?= (int)$product['stock'] ?> left</span>
                                <?php endif; ?>
                            </a>
                            <div class="product-info">
                                <span class="product-category"><?= e($product['category']) ?></span>
                                <h3><a href="product_details.php?id=<?= (int)$product['id'] ?>"><?= e($product['name']) ?></a></h3>
                                <div class="product-price">NPR <?= number_format((float)$product['price'], 2) ?></div>
                                <?php if (!empty($product['_reasons'])): ?>
                                    <div class="related-reasons">
                                        <small>Matches: <?= e(implode(', ', $product['_reasons'])) ?></small>
                                    </div>
                                <?php endif; ?>
                                <a href="product_details.php?id=<?= (int)$product['id'] ?>" class="view-product-btn">View Product <i class="bi bi-arrow-right"></i></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-related-results">
                    <i class="bi bi-info-circle"></i>
                    <h3>No closely related products found</h3>
                    <p>Try changing one of your selections to discover more GlowCare products.</p>
                    <a href="products.php" class="browse-btn">Browse All Products</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>