<?php /** @var string $slug @var array $post @var bool $featured */ ?>
<article class="post-card<?= !empty($featured) ? ' post-card--featured' : '' ?>">
    <a href="/<?= e($slug) ?>/" class="post-card-link">
        <img src="<?= e(asset($post['image'])) ?>" alt="" loading="lazy" decoding="async">
        <div class="post-card-body">
            <time datetime="<?= e($post['date']) ?>"><?= e(date_fr($post['date'])) ?></time>
            <h3><?= e($post['h1']) ?></h3>
            <p><?= e($post['excerpt']) ?></p>
        </div>
    </a>
</article>
