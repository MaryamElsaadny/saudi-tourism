</main>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-brand">
                <a href="<?php echo $base; ?>/index.php" class="footer-logo">
                    <i class="fas fa-palm-tree"></i>
                    <span>Smart<span class="logo-highlight">Tourism</span>KSA</span>
                </a>
                <p><?php echo t('footer_desc'); ?></p>
            </div>
            <div class="footer-links">
                <h4><?php echo t('footer_quick_links'); ?></h4>
                <ul>
                    <li><a href="<?php echo $base; ?>/index.php"><?php echo t('nav_home'); ?></a></li>
                    <li><a href="<?php echo $base; ?>/about.php"><?php echo t('nav_about'); ?></a></li>
                    <li><a href="<?php echo $base; ?>/places.php"><?php echo t('nav_places'); ?></a></li>
                    <li><a href="<?php echo $base; ?>/trips.php">Trips</a></li>
                    <li><a href="<?php echo $base; ?>/events.php"><?php echo t('nav_events'); ?></a></li>
                    <li><a href="<?php echo $base; ?>/gallery.php"><?php echo t('nav_gallery'); ?></a></li>
                </ul>
            </div>
            <div class="footer-links">
                <h4><?php echo t('footer_categories'); ?></h4>
                <ul>
                    <li><a href="<?php echo $base; ?>/places.php?cat=entertainment"><?php echo t('cat_entertainment_lbl'); ?></a></li>
                    <li><a href="<?php echo $base; ?>/places.php?cat=natural"><?php echo t('cat_natural_lbl'); ?></a></li>
                    <li><a href="<?php echo $base; ?>/places.php?cat=heritage"><?php echo t('cat_heritage_lbl'); ?></a></li>
                    <li><a href="<?php echo $base; ?>/places.php?cat=marine"><?php echo t('cat_marine_lbl'); ?></a></li>
                    <li><a href="<?php echo $base; ?>/places.php?cat=shopping"><?php echo t('cat_shopping_lbl'); ?></a></li>
                    <li><a href="<?php echo $base; ?>/places.php?cat=religious"><?php echo t('cat_religious_lbl'); ?></a></li>
                    <li><a href="<?php echo $base; ?>/places.php?cat=adventure"><?php echo t('cat_adventure_lbl'); ?></a></li>
                </ul>
            </div>
            <div class="footer-links">
                <h4><?php echo t('footer_contact'); ?></h4>
                <ul>
                    <li><i class="fas fa-envelope"></i> <?php echo t('contact_email'); ?></li>
                    <li><i class="fas fa-phone"></i> <?php echo t('contact_phone'); ?></li>
                    <li><i class="fas fa-map-marker-alt"></i> <?php echo t('contact_address'); ?></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p><?php echo t('footer_copyright'); ?></p>
        </div>
    </div>
</footer>

<script src="<?php echo $base; ?>/assets/js/main.js"></script>
</body>

</html>