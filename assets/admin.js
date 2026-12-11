/**
 * Bangla Web Fonts settings page: live preview of the chosen body and heading fonts.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('bwf-form');
        if (!form) {
            return;
        }

        var radios = form.querySelectorAll('input[name$="[body_font]"]');
        var headingSelect = document.getElementById('bwf-heading-font');
        var textInput = document.getElementById('bwf-sample-text');
        var sizeInput = document.getElementById('bwf-sample-size');
        var sizeValue = document.getElementById('bwf-size-value');
        var stage = form.querySelector('.bwf-preview-stage');
        var heading = document.getElementById('bwf-preview-heading');
        var body = document.getElementById('bwf-preview-body');
        var bold = document.getElementById('bwf-preview-bold');
        var caption = document.getElementById('bwf-preview-caption');
        var cardSamples = form.querySelectorAll('.bwf-font-sample');
        var banglaSize = document.getElementById('bwf-bangla-size');
        var banglaSizeValue = document.getElementById('bwf-bangla-size-value');
        var banglaSizeReset = document.getElementById('bwf-bangla-size-reset');
        var fontData = window.bwfFontFaces || {};
        var canResize = typeof window.FontFace === 'function' && document.fonts && typeof document.fonts.add === 'function';
        var addedFamilies = {};

        /**
         * Font-family for the preview with the Bangla text size applied, using the same faces as the site.
         * Returns the plain font stack when the browser can't create fonts from script.
         */
        function previewStack(slug, plainStack) {
            var data = fontData[slug];
            var size = banglaSize ? parseInt(banglaSize.value, 10) || 100 : 100;
            if (!data || !canResize || size === 100) {
                return plainStack;
            }
            var family = 'BWF Preview ' + slug + ' ' + size;
            if (!addedFamilies[family]) {
                data.faces.forEach(function (face) {
                    var src = face.src.map(function (item) {
                        return 'url("' + item.url + '") format("' + item.format + '")';
                    }).join(', ');
                    try {
                        var fontFace = new FontFace(family, src, {
                            weight: face.weight,
                            unicodeRange: face.unicode_range,
                            display: 'swap',
                            sizeAdjust: (face.adjust ? size : 100) + '%'
                        });
                        document.fonts.add(fontFace);
                        fontFace.load().catch(function () {});
                    } catch (e) { /* unsupported descriptor: plain font is used */ }
                });
                addedFamilies[family] = true;
            }
            return "'" + family + "', " + data.fallback;
        }
        var defaultSample = cardSamples.length ? cardSamples[0].textContent : '';

        function checkedRadio() {
            for (var i = 0; i < radios.length; i++) {
                if (radios[i].checked) {
                    return radios[i];
                }
            }
            return null;
        }

        function update() {
            var radio = checkedRadio();
            var bodySlug = radio ? radio.value : '';
            var bodyFont = radio ? radio.getAttribute('data-font') : '';
            var bodyName = radio ? radio.getAttribute('data-name') : '';

            var option = headingSelect ? headingSelect.options[headingSelect.selectedIndex] : null;
            var headingFont = option ? option.getAttribute('data-font') : '';
            var headingSlug = option ? option.value : '';
            var headingName;
            if (headingFont === '') {            // same as body
                headingFont = bodyFont;
                headingSlug = bodySlug;
                headingName = bodyName;
            } else if (headingFont === 'none') { // theme font
                headingFont = '';
                headingName = 'Theme font';
            } else {
                headingName = option.textContent.replace(/\s*\(.*\)\s*$/, '');
            }

            // '' = theme font: the preview falls back to the admin's default font.
            var bodyStack = bodyFont ? previewStack(bodySlug, bodyFont) : '';
            body.style.fontFamily = bodyStack;
            bold.style.fontFamily = bodyStack;
            heading.style.fontFamily = headingFont ? previewStack(headingSlug, headingFont) : '';

            caption.textContent = 'Heading: ' + headingName + '  ·  Body: ' + bodyName +
                ((bodyFont === '' || headingFont === '') ? '  (theme font is shown here in the default admin font)' : '');

            for (var i = 0; i < radios.length; i++) {
                var card = radios[i].closest('.bwf-font-card');
                if (card) {
                    card.classList.toggle('is-selected', radios[i].checked);
                }
            }
        }

        function updateText() {
            var text = textInput.value.trim() || textInput.placeholder;
            body.textContent = text;
            bold.firstChild ? (bold.firstChild.textContent = text) : (bold.textContent = text);
            var cardText = textInput.value.trim() || defaultSample;
            for (var i = 0; i < cardSamples.length; i++) {
                cardSamples[i].textContent = cardText;
            }
        }

        function updateSize() {
            var size = parseInt(sizeInput.value, 10) || 20;
            stage.style.setProperty('--bwf-preview-size', size + 'px');
            sizeValue.textContent = size + 'px';
        }

        for (var i = 0; i < radios.length; i++) {
            radios[i].addEventListener('change', update);
        }
        if (headingSelect) {
            headingSelect.addEventListener('change', update);
        }
        textInput.addEventListener('input', updateText);
        if (banglaSize) {
            banglaSize.addEventListener('input', function () {
                banglaSizeValue.textContent = banglaSize.value + '%';
                update();
            });
            banglaSizeReset.addEventListener('click', function () {
                banglaSize.value = 100;
                banglaSizeValue.textContent = '100%';
                update();
            });
        }
        sizeInput.addEventListener('input', updateSize);

        // Style filters: show only the cards of one category.
        var filters = form.querySelectorAll('.bwf-filter');
        var cards = form.querySelectorAll('.bwf-font-card');
        function applyFilter(filter) {
            for (var i = 0; i < filters.length; i++) {
                var active = filters[i].getAttribute('data-filter') === filter;
                filters[i].classList.toggle('is-active', active);
                filters[i].setAttribute('aria-pressed', active ? 'true' : 'false');
            }
            for (var j = 0; j < cards.length; j++) {
                var category = cards[j].getAttribute('data-category');
                cards[j].hidden = !(filter === 'all' || category === filter);
            }
        }
        for (var f = 0; f < filters.length; f++) {
            filters[f].addEventListener('click', function () {
                applyFilter(this.getAttribute('data-filter'));
            });
        }

        update();
        updateSize();
    });
})();
