(() => {
    const lists = [
        ['#products', 'ice-pop'],
        ['#toppings', 'topping'],
        ['#sauces', 'sauce'],
        ['#sides', 'side'],
    ];

    function artFor(name, category) {
        const label = name.toLowerCase();
        if (category === 'topping') {
            if (/kacang|almond|peanut|nut/.test(label)) return 'nut';
            if (/oreo|cookie|biskuit|choco.?chip/.test(label)) return 'cookie';
            if (/keju|cheese/.test(label)) return 'cheese';
            return 'sprinkle';
        }
        if (category === 'side') {
            if (/wafer/.test(label)) return 'wafer';
            if (/cone|kerucut/.test(label)) return 'cone';
            if (/roti|bread/.test(label)) return 'bread';
            return 'cookie';
        }
        return category;
    }

    function enhanceOptions() {
        lists.forEach(([selector, category]) => {
            document.querySelectorAll(`${selector} .option`).forEach(option => {
                const swatch = option.querySelector('.swatch');
                const name = option.querySelector('b')?.textContent?.trim();
                if (!swatch || !name) return;
                swatch.dataset.art = artFor(name, category);
                swatch.setAttribute('aria-hidden', 'true');
                option.classList.add('ingredient-option', `ingredient-${category}`);
                option.querySelectorAll('img').forEach(image => {
                    if (image.dataset.fallbackBound) return;
                    image.dataset.fallbackBound = 'true';
                    image.addEventListener('error', () => image.remove(), { once: true });
                });
            });
        });
    }

    function enhanceDecorations() {
        document.querySelectorAll('#sprinkles [data-remove]').forEach(item => {
            const rawName = item.title.replace(/^Hapus\s+/i, '');
            const name = rawName.toLowerCase();
            const kind = /kacang|almond|peanut|nut/.test(name) ? 'nut'
                : /oreo|cookie|biskuit|choco.?chip/.test(name) ? 'cookie'
                    : /keju|cheese/.test(name) ? 'cheese' : 'sprinkle';
            item.dataset.art = kind;
            item.style.setProperty('--ingredient-color', colorFor('#toppings', rawName));
            item.setAttribute('aria-label', `Hapus topping ${rawName}`);
        });

        document.querySelectorAll('#sprinkles .cluster:not([data-remove])').forEach(item => {
            if (item.classList.contains('sauce-art') || item.classList.contains('side-art')) return;
            if (item.textContent.trim() === '〰') {
                item.classList.add('sauce-art');
            } else {
                item.classList.add('side-art');
                const name = item.getAttribute('aria-label') || item.textContent.trim();
                item.dataset.art = artFor(name, 'side');
                item.style.setProperty('--ingredient-color', colorFor('#sides', name));
                item.textContent = '';
            }
        });
        layoutDecorations();
    }

    function layoutDecorations() {
        const paper = document.getElementById('paper');
        const block = document.getElementById('block');
        if (!paper || !block || !block.classList.contains('show')) return;

        const paperBounds = paper.getBoundingClientRect();
        const blockBounds = block.getBoundingClientRect();
        const left = (blockBounds.left - paperBounds.left) / paperBounds.width * 100;
        const top = (blockBounds.top - paperBounds.top) / paperBounds.height * 100;
        const width = blockBounds.width / paperBounds.width * 100;
        const height = blockBounds.height / paperBounds.height * 100;
        const saucePositions = [[0.24, -0.15], [0.5, -0.15], [0.76, -0.15]];
        const sides = [...document.querySelectorAll('#sprinkles .side-art')];
        const toppings = [...document.querySelectorAll('#sprinkles [data-remove]')];
        const sauces = [...document.querySelectorAll('#sprinkles .sauce-art')];

        function position(item, x, y) {
            item.style.left = `${x}%`;
            item.style.top = `${y}%`;
            item.style.transform = 'translate(-50%, -50%)';
        }

        const toppingRows = toppings.length > 2 ? 2 : 1;
        const firstRowCount = toppingRows === 1 ? toppings.length : Math.ceil(toppings.length / 2);
        toppings.forEach((item, index) => {
            const row = index < firstRowCount ? 0 : 1;
            const rowStart = row === 0 ? 0 : firstRowCount;
            const countInRow = row === 0 ? firstRowCount : toppings.length - firstRowCount;
            const x = (index - rowStart + 1) / (countInRow + 1);
            const y = toppingRows === 1 ? 0.32 : row === 0 ? 0.26 : 0.74;
            position(item, left + width * x, top + height * y);
        });
        sauces.forEach((item, index) => {
            const [x, y] = saucePositions[index % saucePositions.length];
            position(item, left + width * x, top + height * y);
        });
        sides.forEach((item, index) => {
            const x = 0.18 + (index % 3) * 0.32;
            const y = top + height + (100 - top - height) * 0.58;
            position(item, left + width * x, y);
        });
    }

    function colorFor(selector, name) {
        const option = [...document.querySelectorAll(`${selector} .option`)]
            .find(item => item.querySelector('b')?.textContent?.trim() === name);
        return option?.style.getPropertyValue('--swatch') || '#d6a86a';
    }

    lists.forEach(([selector]) => {
        const list = document.querySelector(selector);
        if (!list) return;
        new MutationObserver(enhanceOptions).observe(list, { childList: true, subtree: true });
    });

    const decorations = document.getElementById('sprinkles');
    if (decorations) {
        new MutationObserver(enhanceDecorations).observe(decorations, { childList: true, subtree: true });
    }
    enhanceOptions();
    enhanceDecorations();
})();
