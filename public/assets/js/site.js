// Menu mobile : ouverture/fermeture du menu principal.
(function () {
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.getElementById('menu-principal');
    if (!toggle || !nav) return;

    function setOpen(open) {
        nav.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    toggle.addEventListener('click', function () {
        setOpen(toggle.getAttribute('aria-expanded') !== 'true');
    });

    // Fermer après un clic sur un lien (utile pour l'ancre #services) ou avec Échap.
    nav.addEventListener('click', function (event) {
        if (event.target.closest('a')) setOpen(false);
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') setOpen(false);
    });
})();

// Formulaire de devis : en cas d'erreur, placer le focus sur le message pour le signaler immédiatement.
(function () {
    var alert = document.getElementById('form-alert');
    if (alert) alert.focus();
})();

// Galerie de l'atelier et galeries des articles : agrandir une photo (flèches pour naviguer, Échap pour fermer).
(function () {
    var items = Array.prototype.map.call(document.querySelectorAll('.gallery-link'), function (link) {
        return { el: link, src: link.getAttribute('href'), caption: link.dataset.caption || '' };
    });
    Array.prototype.forEach.call(document.querySelectorAll('.post-gallery img'), function (img) {
        var caption = img.closest('figure') && img.closest('figure').querySelector('figcaption');
        items.push({ el: img, src: img.getAttribute('src'), caption: caption ? caption.textContent : (img.alt || '') });
    });
    if (!items.length || typeof HTMLDialogElement !== 'function') return;

    var box = document.createElement('dialog');
    box.className = 'lightbox';
    box.setAttribute('aria-label', 'Photo agrandie');
    box.innerHTML = '<img src="" alt=""><p class="lightbox-caption"></p>'
        + '<button type="button" class="lightbox-prev" aria-label="Photo précédente">‹</button>'
        + '<button type="button" class="lightbox-next" aria-label="Photo suivante">›</button>'
        + '<button type="button" class="lightbox-close" aria-label="Fermer">×</button>';
    document.body.appendChild(box);
    var img = box.querySelector('img');
    var caption = box.querySelector('.lightbox-caption');
    var index = 0;

    function show(i) {
        index = (i + items.length) % items.length;
        img.src = items[index].el.getAttribute('href') || items[index].src;
        img.alt = items[index].caption;
        caption.textContent = items[index].caption;
    }
    items.forEach(function (item, i) {
        item.el.addEventListener('click', function (event) {
            event.preventDefault();
            show(i);
            box.showModal();
        });
    });
    box.querySelector('.lightbox-prev').addEventListener('click', function () { show(index - 1); });
    box.querySelector('.lightbox-next').addEventListener('click', function () { show(index + 1); });
    box.querySelector('.lightbox-close').addEventListener('click', function () { box.close(); });
    box.addEventListener('click', function (event) { if (event.target === box) box.close(); });
    box.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowLeft') show(index - 1);
        if (event.key === 'ArrowRight') show(index + 1);
    });
})();

// Fiche produit : les miniatures changent la grande photo.
(function () {
    var main = document.querySelector('.product-main');
    if (!main) return;
    var big = main.querySelector('img');
    Array.prototype.forEach.call(document.querySelectorAll('.product-thumbs button'), function (button) {
        button.addEventListener('click', function () {
            var src = button.getAttribute('data-src');
            big.src = src;
            main.setAttribute('href', src);
            Array.prototype.forEach.call(document.querySelectorAll('.product-thumbs button'), function (b) { b.removeAttribute('aria-current'); });
            button.setAttribute('aria-current', 'true');
        });
    });
})();
