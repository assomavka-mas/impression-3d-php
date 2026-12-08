// Fiche produit de l'administration : photos de la création (ajout, ordre, retrait).
(function () {
    'use strict';
    var list = document.getElementById('product-images');
    var add = document.getElementById('add-images');
    if (!list || !add) return;

    function item(src) {
        var li = document.createElement('li');
        li.innerHTML = '<img alt=""><input type="hidden" name="images[]">'
            + '<span class="image-tools"><button type="button" data-move="-1" title="Avant">←</button>'
            + '<button type="button" data-move="1" title="Après">→</button>'
            + '<button type="button" data-remove title="Retirer" class="danger">✕</button></span>';
        li.querySelector('img').src = src;
        li.querySelector('input').value = src;
        return li;
    }

    add.addEventListener('click', function () {
        if (!window.adminPickImages) return;
        window.adminPickImages(true).then(function (images) {
            images.forEach(function (img) { list.appendChild(item(img.src)); });
            if (images.length) list.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    list.addEventListener('click', function (event) {
        var button = event.target.closest('button');
        if (!button) return;
        var li = button.closest('li');
        if (button.hasAttribute('data-remove')) {
            li.remove();
        } else {
            var step = parseInt(button.getAttribute('data-move'), 10);
            if (step < 0 && li.previousElementSibling) list.insertBefore(li, li.previousElementSibling);
            if (step > 0 && li.nextElementSibling) list.insertBefore(li.nextElementSibling, li);
        }
        list.dispatchEvent(new Event('input', { bubbles: true }));
    });
})();
