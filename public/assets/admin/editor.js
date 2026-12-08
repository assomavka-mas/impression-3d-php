// Éditeur d'articles de l'administration : mise en forme simple, photos, galeries, vidéos YouTube, boutons.
// Le HTML produit est de toute façon nettoyé côté serveur (src/content.php, sanitize_html).
// document.execCommand est ancien mais pris en charge par tous les navigateurs : il suffit à un éditeur aussi simple.
(function () {
    'use strict';

    var form = document.getElementById('post-form');
    var editor = form && form.querySelector('.editor');
    if (!editor) return;

    var area = editor.querySelector('.editor-area');
    var source = editor.querySelector('.editor-source');
    var fileInput = editor.querySelector('.editor-file');
    var status = editor.querySelector('.editor-status');
    var blockSelect = editor.querySelector('[data-block]');
    var imageDialog = document.getElementById('image-dialog');
    var pickerDialog = document.getElementById('picker-dialog');
    var ctaDialog = document.getElementById('cta-dialog');
    var sourceMode = false;
    var dirty = false;
    var savedRange = null;

    document.execCommand('defaultParagraphSeparator', false, 'p');
    if (!area.innerHTML.trim()) area.innerHTML = '<p><br></p>';

    function esc(text) {
        return String(text).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }
    function say(message, isError) {
        status.textContent = message;
        status.classList.toggle('is-error', !!isError);
    }
    function changed() {
        dirty = true;
        saveDraft();
    }

    // --- Position du curseur, mémorisée quand on clique dans la barre d'outils ------------
    function rememberSelection() {
        var sel = window.getSelection();
        if (sel.rangeCount && area.contains(sel.getRangeAt(0).commonAncestorContainer)) {
            savedRange = sel.getRangeAt(0).cloneRange();
        }
    }
    function restoreSelection() {
        var sel = window.getSelection();
        if (document.activeElement === area && sel.rangeCount && area.contains(sel.getRangeAt(0).commonAncestorContainer)) return;
        area.focus();
        if (savedRange) {
            sel.removeAllRanges();
            sel.addRange(savedRange);
        }
    }
    area.addEventListener('keyup', rememberSelection);
    area.addEventListener('mouseup', rememberSelection);
    document.addEventListener('selectionchange', function () {
        rememberSelection();
        updateBlockSelect();
    });

    function updateBlockSelect() {
        if (sourceMode) return;
        var sel = window.getSelection();
        if (!sel.rangeCount || !area.contains(sel.anchorNode)) return;
        var node = sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentNode;
        var block = node.closest('h2, h3, blockquote, p, li');
        var tag = block && area.contains(block) ? block.tagName.toLowerCase() : 'p';
        blockSelect.value = ['h2', 'h3', 'blockquote'].indexOf(tag) >= 0 ? tag : 'p';
    }

    function placeCaret(node) {
        var range = document.createRange();
        range.selectNodeContents(node);
        range.collapse(true);
        var sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(range);
        savedRange = range.cloneRange();
    }

    /**
     * Insère un bloc (photo, galerie, vidéo, bouton) APRÈS le paragraphe ou le titre où se trouve le curseur,
     * jamais à l'intérieur d'un titre. Un paragraphe vide est remplacé. Renvoie le premier élément inséré.
     */
    function insertBlock(html) {
        restoreSelection();
        var anchor = null;
        if (savedRange && area.contains(savedRange.startContainer)) {
            anchor = savedRange.startContainer;
            while (anchor && anchor.parentNode !== area) anchor = anchor.parentNode;
        }
        var tpl = document.createElement('template');
        tpl.innerHTML = html + '<p><br></p>';
        var first = tpl.content.firstElementChild;
        var after = tpl.content.lastElementChild;
        if (anchor && anchor.nodeType === 1 && anchor.tagName === 'P' && !anchor.textContent.trim() && !anchor.querySelector('img')) {
            area.replaceChild(tpl.content, anchor);
        } else if (anchor) {
            area.insertBefore(tpl.content, anchor.nextSibling);
        } else {
            area.appendChild(tpl.content);
        }
        // Pas de paragraphe vide en double après le bloc.
        if (after.nextElementSibling && after.nextElementSibling.tagName === 'P' && !after.nextElementSibling.textContent.trim()) {
            after.remove();
            after = first.nextElementSibling || first;
        }
        if (after.tagName === 'P') placeCaret(after);
        changed();
        return first;
    }

    // --- Barre d'outils --------------------------------------------------------------------
    var toolbar = editor.querySelector('.editor-toolbar');
    toolbar.addEventListener('mousedown', function (event) {
        if (event.target.closest('button')) event.preventDefault(); // garder la sélection dans le texte
    });

    blockSelect.addEventListener('change', function () {
        restoreSelection();
        document.execCommand('formatBlock', false, '<' + blockSelect.value + '>');
        changed();
    });

    toolbar.addEventListener('click', function (event) {
        var button = event.target.closest('button');
        if (!button) return;
        var cmd = button.getAttribute('data-cmd');
        var action = button.getAttribute('data-action');

        if (action === 'source') return toggleSource(button);
        if (sourceMode) return;
        rememberSelection();

        if (cmd) {
            restoreSelection();
            document.execCommand(cmd, false, null);
            changed();
        } else if (action === 'link') {
            addLink();
        } else if (action === 'image') {
            pickImages(false).then(function (images) {
                if (!images.length) return;
                var figure = insertBlock(figureHtml(images[0]));
                editImage(figure.querySelector('img'));
            });
        } else if (action === 'gallery') {
            pickImages(true).then(function (images) {
                if (!images.length) return;
                insertBlock('<div class="post-gallery">' + images.map(figureHtml).join('') + '</div>');
                say(images.length + ' photo(s) ajoutée(s). Cliquez sur une photo pour ajouter une légende.');
            });
        } else if (action === 'video') {
            addVideo();
        } else if (action === 'cta') {
            addButton();
        }
    });

    function addLink() {
        restoreSelection();
        var sel = window.getSelection();
        if (!sel.rangeCount || sel.isCollapsed) {
            alert('Sélectionnez d’abord le texte qui doit devenir un lien.');
            return;
        }
        var url = prompt('Adresse du lien :\n(ex. https://www.youtube.com/… ou /contact/ pour une page du site)', 'https://');
        if (!url || url === 'https://') return;
        url = cleanUrl(url);
        if (!url) return;
        restoreSelection();
        document.execCommand('createLink', false, url);
        changed();
    }

    function cleanUrl(url) {
        url = url.trim();
        if (/^www\./i.test(url)) url = 'https://' + url;
        if (/^[^\s@/]+@[^\s@]+\.[a-z]+$/i.test(url)) url = 'mailto:' + url;
        if (!/^(https?:\/\/[^\s]+|mailto:[^\s]+|tel:[+\d\s]+|\/[^\s]*)$/i.test(url)) {
            alert('Adresse non valide : elle doit commencer par https://, / (page du site) ou être une adresse e-mail.');
            return null;
        }
        return url;
    }

    function youtubeId(text) {
        text = (text || '').trim();
        if (/^[\w-]{11}$/.test(text)) return text;
        var m = text.match(/(?:youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([\w-]{11})/);
        return m ? m[1] : null;
    }

    function addVideo() {
        var url = prompt('Collez l’adresse de la vidéo YouTube :\n(ex. https://www.youtube.com/watch?v=… ou https://youtu.be/…)');
        if (!url) return;
        var id = youtubeId(url);
        if (!id) {
            alert('Ce n’est pas une adresse de vidéo YouTube reconnue.');
            return;
        }
        insertBlock('<figure class="video-ph" data-video="' + id + '" contenteditable="false">'
            + '<img src="https://i.ytimg.com/vi/' + id + '/hqdefault.jpg" alt=""><figcaption>Vidéo YouTube</figcaption></figure>');
    }

    // --- Bouton (appel à l'action) ------------------------------------------------------------
    // Un seul champ « Lien » : adresse collée (partenaire…) ou page du site choisie d'un clic.
    var ctaForm = ctaDialog.querySelector('form');
    var ctaEditing = null; // bouton existant en cours de modification
    ctaDialog.querySelector('[data-cta-presets]').addEventListener('click', function (event) {
        var chip = event.target.closest('[data-url]');
        if (!chip) return;
        ctaForm.elements.url.value = chip.getAttribute('data-url');
    });
    function openButtonDialog(link) {
        ctaForm.reset();
        ctaEditing = link || null;
        if (link) {
            ctaForm.elements.text.value = link.textContent.trim();
            ctaForm.elements.url.value = link.getAttribute('href');
        }
        ctaDialog.querySelector('[data-cta-submit]').textContent = link ? 'Valider' : 'Insérer';
        ctaDialog.querySelector('[data-cta-remove]').hidden = !link;
        ctaDialog.returnValue = '';
        ctaDialog.showModal();
    }
    function addButton() {
        openButtonDialog(null);
    }
    // Clic sur un bouton déjà inséré : le modifier.
    area.addEventListener('click', function (event) {
        var link = event.target.closest('a.btn');
        if (link && area.contains(link) && !sourceMode) {
            event.preventDefault();
            openButtonDialog(link);
        }
    });
    ctaDialog.addEventListener('close', function () {
        var link = ctaEditing;
        ctaEditing = null;
        if (ctaDialog.returnValue === 'remove' && link) {
            (link.closest('.cta') || link).remove();
            changed();
            return;
        }
        if (ctaDialog.returnValue !== 'ok') return;
        var url = cleanUrl(ctaForm.elements.url.value || '');
        var text = ctaForm.elements.text.value.trim();
        if (!url || !text) return;
        if (link) {
            link.setAttribute('href', url);
            link.textContent = text;
            changed();
        } else {
            insertBlock('<p class="cta"><a class="btn" href="' + esc(url) + '">' + esc(text) + '</a></p>');
        }
    });

    // --- Photos : envoi ou choix parmi les photos déjà envoyées --------------------------------
    function figureHtml(img) {
        return '<figure class="pic"><img src="' + esc(img.src) + '" alt="" width="' + img.width + '" height="' + img.height + '"></figure>';
    }

    function uploadFiles(files) {
        var list = Array.prototype.slice.call(files);
        var done = [];
        var chain = Promise.resolve();
        list.forEach(function (file, i) {
            chain = chain.then(function () {
                say('Envoi de la photo ' + (i + 1) + ' / ' + list.length + '…');
                var data = new FormData();
                data.append('image', file);
                data.append('_csrf', editor.getAttribute('data-csrf'));
                return fetch(editor.getAttribute('data-upload-url'), { method: 'POST', body: data, credentials: 'same-origin' })
                    .then(function (response) {
                        return response.json().catch(function () { return { error: 'réponse inattendue du serveur (' + response.status + ').' }; });
                    })
                    .then(function (img) {
                        if (img.error) throw new Error(file.name + ' : ' + img.error);
                        done.push(img);
                    });
            });
        });
        return chain.then(function () {
            say(done.length > 1 ? done.length + ' photos envoyées.' : 'Photo envoyée.');
            return done;
        }, function (error) {
            say('Photo non envoyée : ' + error.message, true);
            return done;
        });
    }

    var grid = pickerDialog.querySelector('.picker-grid');
    var insertButton = pickerDialog.querySelector('[data-picker=insert]');
    var pickerResolve = null;
    var pickerMulti = false;

    function pickImages(multi) {
        pickerMulti = multi;
        pickerDialog.querySelector('#picker-title').textContent = multi ? 'Choisir des photos pour la galerie' : 'Choisir une photo';
        Array.prototype.forEach.call(pickerDialog.querySelectorAll('[data-multi-hint]'), function (el) { el.hidden = !multi; });
        insertButton.disabled = true;
        grid.innerHTML = '<li class="hint">Chargement…</li>';
        pickerDialog.showModal();
        fetch('/admin/medias/', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                grid.innerHTML = data.items.length ? '' : '<li class="hint">Aucune photo envoyée pour l’instant.</li>';
                data.items.forEach(function (item) {
                    var li = document.createElement('li');
                    li.innerHTML = '<button type="button"><img src="' + esc(item.thumb) + '" alt="" loading="lazy"></button>';
                    li.firstChild.addEventListener('click', function () {
                        if (!pickerMulti) return finishPick([item]);
                        li.classList.toggle('is-selected');
                        insertButton.disabled = !grid.querySelector('.is-selected');
                    });
                    li.item = item;
                    grid.appendChild(li);
                });
            })
            .catch(function () { grid.innerHTML = '<li class="hint">Liste des photos indisponible.</li>'; });
        return new Promise(function (resolve) { pickerResolve = resolve; });
    }

    window.adminPickImages = pickImages; // utilisé par la fiche produit (photos de la création)

    function finishPick(images) {
        var resolve = pickerResolve;
        pickerResolve = null;
        if (pickerDialog.open) pickerDialog.close();
        if (resolve) resolve(images);
    }

    pickerDialog.addEventListener('click', function (event) {
        var action = event.target.getAttribute('data-picker');
        if (action === 'close') finishPick([]);
        if (action === 'insert') {
            finishPick(Array.prototype.map.call(grid.querySelectorAll('.is-selected'), function (li) { return li.item; }));
        }
        if (action === 'upload') {
            fileInput.multiple = pickerMulti;
            fileInput.click();
        }
    });
    pickerDialog.addEventListener('cancel', function () { finishPick([]); });

    fileInput.addEventListener('change', function () {
        var files = fileInput.files;
        if (!files.length) return;
        var resolve = pickerResolve;
        pickerResolve = null;
        pickerDialog.close();
        uploadFiles(files).then(function (images) {
            fileInput.value = '';
            if (resolve) resolve(images);
        });
    });

    // --- Fenêtre « Photo » : description, légende, crédit, position --------------------------
    var current = null;
    var imageForm = imageDialog.querySelector('form');

    area.addEventListener('click', function (event) {
        var img = event.target.closest('img');
        if (img && area.contains(img) && !img.closest('.video-ph') && !sourceMode) editImage(img);
    });

    function editImage(img) {
        var figure = img.closest('figure');
        if (!figure || !area.contains(figure)) {
            figure = document.createElement('figure');
            figure.className = 'pic';
            img.parentNode.insertBefore(figure, img);
            figure.appendChild(img);
        }
        var split = figure.closest('.split');
        var inGallery = !!figure.closest('.post-gallery');
        var caption = figure.querySelector('figcaption');
        var credit = caption && caption.querySelector('small');
        current = { img: img, figure: figure };

        imageForm.elements.alt.value = img.getAttribute('alt') || '';
        imageForm.elements.credit.value = credit ? credit.textContent.replace(/^(Photo\s*:\s*|©\s*)/, '') : '';
        var captionText = '';
        if (caption) {
            var copy = caption.cloneNode(true);
            var small = copy.querySelector('small');
            if (small) small.remove();
            captionText = copy.textContent.trim();
        }
        imageForm.elements.caption.value = captionText;
        var layout = split ? (split.classList.contains('split-right') ? 'right' : 'left') : 'full';
        imageForm.querySelector('[name=layout][value=' + layout + ']').checked = true;
        imageForm.querySelector('[data-layout-choice]').hidden = inGallery;
        imageForm.querySelector('[data-gallery-only]').hidden = !inGallery;
        imageDialog.querySelector('.modal-preview').src = img.src;
        imageDialog.returnValue = '';
        imageDialog.showModal();
    }

    imageDialog.addEventListener('close', function () {
        if (!current) return;
        var img = current.img, figure = current.figure;
        var choice = imageDialog.returnValue;
        current = null;
        if (choice === 'ok') {
            img.setAttribute('alt', imageForm.elements.alt.value.trim());
            setCaption(figure, imageForm.elements.caption.value.trim(), imageForm.elements.credit.value.trim());
            if (!figure.closest('.post-gallery')) {
                setLayout(figure, imageForm.querySelector('[name=layout]:checked').value);
            }
            changed();
        } else if (choice === 'delete') {
            removeFigure(figure);
            changed();
        } else if (choice === 'add') {
            var gallery = figure.closest('.post-gallery');
            pickImages(true).then(function (images) {
                images.forEach(function (image) { gallery.insertAdjacentHTML('beforeend', figureHtml(image)); });
                if (images.length) changed();
            });
        }
    });

    function setCaption(figure, caption, credit) {
        var old = figure.querySelector('figcaption');
        if (old) old.remove();
        if (!caption && !credit) return;
        var fc = document.createElement('figcaption');
        if (caption) fc.appendChild(document.createTextNode(caption));
        if (credit) {
            if (caption) fc.appendChild(document.createTextNode(' '));
            var small = document.createElement('small');
            small.textContent = 'Photo : ' + credit;
            fc.appendChild(small);
        }
        figure.appendChild(fc);
    }

    /** Photo seule sur toute la largeur, ou à gauche / à droite d'une colonne de texte. */
    function setLayout(figure, layout) {
        var split = figure.closest('.split');
        var figDiv = split ? figure.parentNode : null;
        var textDiv = split ? Array.prototype.filter.call(split.children, function (d) { return d !== figDiv; })[0] : null;

        if (layout === 'full') {
            if (!split) return;
            split.parentNode.insertBefore(figure, split);
            var ref = split;
            while (textDiv && textDiv.firstChild) split.parentNode.insertBefore(textDiv.firstChild, ref);
            split.remove();
            return;
        }
        if (!split) {
            split = document.createElement('div');
            figDiv = document.createElement('div');
            textDiv = document.createElement('div');
            figure.parentNode.insertBefore(split, figure);
            figDiv.appendChild(figure);
            // Le paragraphe qui suit la photo passe dans la colonne de texte.
            var next = split.nextElementSibling;
            if (next && next.tagName === 'P' && next.textContent.trim()) {
                textDiv.appendChild(next);
            } else {
                textDiv.innerHTML = '<p>Votre texte ici…</p>';
            }
        }
        split.className = layout === 'right' ? 'split split-right' : 'split';
        split.innerHTML = '';
        if (layout === 'right') {
            split.appendChild(textDiv);
            split.appendChild(figDiv);
        } else {
            split.appendChild(figDiv);
            split.appendChild(textDiv);
        }
    }

    function removeFigure(figure) {
        var gallery = figure.closest('.post-gallery');
        var split = figure.closest('.split');
        if (gallery) {
            figure.remove();
            if (!gallery.querySelector('figure')) gallery.remove();
        } else if (split) {
            setLayout(figure, 'full');
            figure.remove();
        } else {
            figure.remove();
        }
    }

    // --- Collage : texte simple uniquement (évite les styles venus de Word ou d'une page web) ---
    area.addEventListener('paste', function (event) {
        var text = (event.clipboardData || window.clipboardData).getData('text/plain');
        if (!text) return;
        event.preventDefault();
        var html = text.replace(/\r\n?/g, '\n').split(/\n{2,}/).map(function (para) {
            return '<p>' + esc(para).replace(/\n/g, '<br>') + '</p>';
        }).join('');
        document.execCommand('insertHTML', false, html);
        changed();
    });

    area.addEventListener('input', changed);
    form.addEventListener('input', function (event) {
        if (event.target !== area) changed();
    });
    form.addEventListener('change', function (event) {
        if (event.target.type === 'radio' || event.target.type === 'checkbox') changed();
    });

    // --- Code HTML ----------------------------------------------------------------------------
    function toggleSource(button) {
        sourceMode = !sourceMode;
        if (sourceMode) {
            source.value = area.innerHTML;
            area.hidden = true;
            source.hidden = false;
            source.focus();
        } else {
            area.innerHTML = source.value;
            source.hidden = true;
            area.hidden = false;
        }
        button.classList.toggle('is-active', sourceMode);
        editor.classList.toggle('is-source', sourceMode);
    }

    // --- Enregistrement et aperçu -------------------------------------------------------------
    form.addEventListener('submit', function (event) {
        if (!sourceMode) source.value = area.innerHTML;
        var submitter = event.submitter;
        // L'aperçu s'ouvre dans un nouvel onglet : l'article n'est pas enregistré pour autant.
        if (!(submitter && submitter.hasAttribute('formaction'))) dirty = false;
    });

    window.addEventListener('beforeunload', function (event) {
        if (dirty) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    // --- Copie de secours sur l'appareil : tous les champs (si la connexion ou la session est perdue) ---
    var key = form.getAttribute('data-draft-key');
    var draftTimer = null;
    var skip = ['_csrf', 'id', 'image', 'remove_image', 'body', 'images[]'];
    function storage() {
        try { return window.localStorage; } catch (e) { return null; }
    }
    function currentDraft() {
        var fields = {};
        Array.prototype.forEach.call(form.elements, function (el) {
            if (!el.name || skip.indexOf(el.name) >= 0) return;
            if (el.type === 'radio') {
                if (el.checked) fields[el.name] = el.value;
            } else if (el.type === 'checkbox') {
                fields[el.name] = fields[el.name] || [];
                if (el.checked) fields[el.name].push(el.value);
            } else {
                fields[el.name] = el.value;
            }
        });
        return { fields: fields, body: sourceMode ? source.value : area.innerHTML, time: Date.now() };
    }
    function applyDraft(draft) {
        Object.keys(draft.fields || {}).forEach(function (name) {
            var els = form.querySelectorAll('[name="' + name + '"]');
            Array.prototype.forEach.call(els, function (el) {
                if (el.type === 'radio') el.checked = el.value === draft.fields[name];
                else if (el.type === 'checkbox') el.checked = [].concat(draft.fields[name]).indexOf(el.value) >= 0;
                else el.value = draft.fields[name];
            });
        });
        if (draft.fields && draft.fields.slug) {
            var slugField = form.querySelector('[data-slug]');
            if (slugField) slugField.removeAttribute('data-auto');
        }
        area.innerHTML = draft.body;
    }
    function saveDraft() {
        clearTimeout(draftTimer);
        draftTimer = setTimeout(function () {
            var s = storage();
            if (s) try { s.setItem(key, JSON.stringify(currentDraft())); } catch (e) { /* stockage plein */ }
        }, 800);
    }

    (function checkDraft() {
        var s = storage();
        if (!s) return;
        if (form.getAttribute('data-saved')) {
            // Enregistré avec succès : la copie de secours n'est plus utile.
            s.removeItem(key);
            s.removeItem('ta-article-nouveau');
            // Retirer ?enregistre=1 de l'adresse : un rechargement ultérieur ne doit pas effacer la copie de secours.
            if (window.history.replaceState) window.history.replaceState(null, '', window.location.pathname);
            return;
        }
        var draft;
        try { draft = JSON.parse(s.getItem(key) || 'null'); } catch (e) { draft = null; }
        if (!draft || !draft.fields) return;
        var now = currentDraft();
        if (draft.body === now.body && JSON.stringify(draft.fields) === JSON.stringify(now.fields)) return;
        var box = document.getElementById('draft-restore');
        box.hidden = false;
        box.addEventListener('click', function (event) {
            var choice = event.target.getAttribute('data-draft');
            if (!choice) return;
            if (choice === 'restore') {
                applyDraft(draft);
                dirty = true;
            } else {
                s.removeItem(key);
            }
            box.hidden = true;
        });
    })();

    // --- Adresse de la page générée à partir du titre (nouvel article) --------------------------
    var slug = form.querySelector('[data-slug]');
    var titleInput = form.querySelector('[data-title]') || form.elements.h1;
    function slugify(text) {
        return text.normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[’']/g, '').replace(/œ/gi, 'oe')
            .toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80);
    }
    if (slug && slug.getAttribute('data-auto')) {
        titleInput.addEventListener('input', function () {
            if (slug.getAttribute('data-auto')) slug.value = slugify(titleInput.value);
        });
        slug.addEventListener('input', function () { slug.removeAttribute('data-auto'); });
    }

    // --- Compteurs de caractères (titre et description Google, résumé) --------------------------
    Array.prototype.forEach.call(form.querySelectorAll('[data-count]'), function (field) {
        var max = parseInt(field.getAttribute('data-count'), 10);
        var counter = document.createElement('small');
        counter.className = 'counter';
        field.insertAdjacentElement('afterend', counter);
        function update() {
            var n = field.value.length;
            counter.textContent = n + ' / ' + max + ' caractères conseillés';
            counter.classList.toggle('is-over', n > max);
        }
        field.addEventListener('input', update);
        update();
    });
})();
