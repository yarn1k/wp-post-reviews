<div class="wppr">
    <div id="wppr-message" class="wppr__message" style="display:none;"></div>

    <form id="wppr-form" class="wppr__form">
        <input type="hidden" name="post_id" value="<?php echo (int) get_the_ID(); ?>">

        <p class="wppr__form-field">
            <label>
                Имя<br>
                <input type="text" name="name" required class="wppr__input">
            </label>
        </p>

        <p class="wppr__form-field">
            <label>
                Отзыв<br>
                <textarea name="text" required class="wppr__textarea"></textarea>
            </label>
        </p>

        <p class="wppr__form-field">
            <label>
                Оценка<br>
                <select name="rating" class="wppr__select">
                    <?php for ($i = 1; $i <= 5; $i++) : ?>
                        <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>
            </label>
        </p>

        <button type="submit" class="wppr__submit">Отправить</button>
    </form>
</div>
