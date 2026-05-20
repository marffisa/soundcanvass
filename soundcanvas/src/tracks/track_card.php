<?php
// src/tracks/track_card.php — используется в dashboard и profile
// Переменная $track должна быть определена до include
// Переменная $readonly = true скрывает кнопки редактирования

$readonly = $readonly ?? false;
$color    = htmlspecialchars($track['mood_color'] ?? '#e5e0d8');
$title    = htmlspecialchars($track['title']);
$artist   = htmlspecialchars($track['artist']);
$cover    = htmlspecialchars($track['cover_url'] ?? '');
$review   = htmlspecialchars($track['review_text'] ?? '');
$images   = $track['images'] ?? [];
$trackId  = (int)$track['id'];
?>
<article
    class="track-card"
    data-id="<?= $trackId ?>"
    data-color="<?= $color ?>"
    style="--card-color: <?= $color ?>;"
>
    <!-- Полоса настроения сверху -->
    <div class="card-mood-bar"></div>

    <div class="card-inner">
        <!-- Обложка -->
        <div class="card-cover-wrap">
            <?php if ($cover): ?>
                <img
                    src="<?= $cover ?>"
                    alt="<?= $title ?>"
                    class="card-cover"
                    loading="lazy"
                >
            <?php else: ?>
                <div class="card-cover card-cover--empty">
                    <span>♫</span>
                </div>
            <?php endif; ?>

            <?php if (!empty($track['preview_url'])): ?>
                <button
                    class="preview-btn"
                    data-preview="<?= htmlspecialchars($track['preview_url']) ?>"
                    title="Прослушать 30 сек"
                >▶</button>
            <?php endif; ?>
        </div>

        <!-- Мета -->
        <div class="card-meta">
            <div class="card-title"><?= $title ?></div>
            <div class="card-artist">— <?= $artist ?></div>
            <?php if ($track['genre'] ?? ''): ?>
                <div class="card-genre"><?= htmlspecialchars($track['genre']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Рецензия -->
        <?php if ($review): ?>
            <div class="card-review">
                <span class="review-marker">❝</span>
                <?= nl2br($review) ?>
            </div>
        <?php endif; ?>

        <!-- Коллаж изображений -->
        <?php if (!empty($images)): ?>
            <div class="card-collage">
                <?php foreach (array_slice($images, 0, 5) as $idx => $imgPath): ?>
                    <div
                        class="collage-item"
                        style="--rot: <?= (($idx % 2 === 0 ? 1 : -1) * (rand(2, 7))) ?>deg;
                               --tx:  <?= rand(-8, 8) ?>px;
                               --ty:  <?= rand(-4, 4) ?>px;
                               z-index: <?= $idx + 1 ?>;"
                    >
                        <img src="<?= htmlspecialchars($imgPath) ?>" alt="ассоциация">
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Действия -->
        <?php if (!$readonly): ?>
            <div class="card-actions">
                <a href="/edit_track.php?id=<?= $trackId ?>" class="card-btn card-btn--edit">
                    ✎ редактировать
                </a>
                <button
                    class="card-btn card-btn--delete"
                    data-delete="<?= $trackId ?>"
                    data-title="<?= $title ?>"
                >
                    ✕ удалить
                </button>
            </div>
        <?php endif; ?>
    </div>
</article>
