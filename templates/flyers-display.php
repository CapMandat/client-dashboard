<?php
/**
 * Flyers Display Template
 * Use shortcode: [flyers_display limit="6" columns="3"]
 */

if (!defined('ABSPATH')) {
    exit;
}

$limit = isset($atts['limit']) ? intval($atts['limit']) : 6;
$columns = isset($atts['columns']) ? intval($atts['columns']) : 3;

$args = array(
    'post_type' => 'cd_flyer',
    'posts_per_page' => $limit,
    'post_status' => 'publish',
    'orderby' => 'date',
    'order' => 'DESC'
);

$flyers = new WP_Query($args);
?>

<div class="cd-flyers-display cd-flyers-cols-<?php echo esc_attr($columns); ?>">
    <?php if ($flyers->have_posts()) : ?>
        <div class="cd-flyers-display-grid">
            <?php while ($flyers->have_posts()) : $flyers->the_post(); 
                $attachment_id = get_post_meta(get_the_ID(), '_flyer_attachment_id', true);
                $file_type = get_post_meta(get_the_ID(), '_flyer_file_type', true);
                $file_url = wp_get_attachment_url($attachment_id);
                $is_pdf = strpos($file_type, 'pdf') !== false;
                $preview_url = '';
                
                if (!$is_pdf && $attachment_id) {
                    $preview_url = wp_get_attachment_image_url($attachment_id, 'medium_large');
                }
            ?>
                <div class="cd-flyer-display-card">
                    <div class="cd-flyer-display-preview">
                        <?php if ($is_pdf) : ?>
                            <div class="cd-flyer-pdf-icon">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <polyline points="14,2 14,8 20,8"/>
                                </svg>
                                <span>PDF</span>
                            </div>
                        <?php elseif ($preview_url) : ?>
                            <img src="<?php echo esc_url($preview_url); ?>" alt="<?php echo esc_attr(get_the_title()); ?>">
                        <?php endif; ?>
                    </div>
                    <div class="cd-flyer-display-info">
                        <h4 class="cd-flyer-display-title"><?php the_title(); ?></h4>
                        <span class="cd-flyer-display-date"><?php echo get_the_date('d/m/Y'); ?></span>
                    </div>
                    <a href="<?php echo esc_url($file_url); ?>" class="cd-flyer-download-btn" download target="_blank">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7,10 12,15 17,10"/>
                            <line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                        Télécharger
                    </a>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else : ?>
        <div class="cd-flyers-empty">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14,2 14,8 20,8"/>
            </svg>
            <p>Aucun flyer disponible pour le moment.</p>
        </div>
    <?php endif; ?>
    <?php wp_reset_postdata(); ?>
</div>
