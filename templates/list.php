<h3 class="wppr__title">Отзывы</h3>

<div class="wppr__reviews-list">
    <?php if (empty($reviews)) : ?>
        <p class="wppr__no-reviews">Пока нет отзывов.</p>
    <?php else : ?>
        <?php foreach ($reviews as $review) : ?>
            <div class="wppr__review wppr__review--item">
                <strong class="wppr__review-name"><?= esc_html($review['name']); ?></strong>
                <span class="wppr__review-rating">(<?= (int) $review['rating']; ?>/5)</span>
                <p class="wppr__review-text"><?= wp_kses_post($review['text']); ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
