(() => {
    const scene = document.getElementById('scene');
    const builder = document.getElementById('builder');
    if (!scene || !builder) return;

    const steps = [
        { title: 'Pilih rasa andalanmu!', tip: 'Pilih es potong sebagai kanvas kreasi.' },
        { title: 'Tabur toppingnya!', tip: 'Tambahkan minimal satu topping untuk bonus rasa.' },
        { title: 'Lukis saus sesukamu!', tip: 'Pilih saus, lalu goreskan 3 garis untuk skor penuh.' },
        { title: 'Sentuhan terakhir!', tip: 'Pilih pendamping kalau mau, lalu nilai kreasi buatanmu.' },
    ];
    let toppingCount = 0;
    let sauceStrokes = 0;
    let hasSauce = false;
    let hasSide = false;
    let drawing = false;

    const hud = document.createElement('div');
    hud.className = 'game-hud';
    hud.id = 'gameHud';
    hud.innerHTML = `
        <div class="game-mascot" aria-hidden="true">👩🏻‍🍳</div>
        <div class="game-coach"><strong id="gameTitle"></strong><span id="gameTip"></span></div>
        <div class="game-status"><span>Skor dapur<strong><span id="gameScore">0</span> / 100</strong></span><span id="gameProgress">Langkah 1 dari 4</span></div>`;

    const progress = document.createElement('ol');
    progress.className = 'game-steps';
    progress.setAttribute('aria-label', 'Tahapan meracik es potong');
    progress.innerHTML = steps.map((step, index) =>
        `<li data-number="${index + 1}" data-step="${index}">${step.title.replace(/[!]/g, '')}</li>`
    ).join('');
    scene.before(hud, progress);

    const title = document.getElementById('gameTitle');
    const tip = document.getElementById('gameTip');
    const score = document.getElementById('gameScore');
    const progressLabel = document.getElementById('gameProgress');
    const stepItems = [...progress.querySelectorAll('[data-step]')];

    function setStep(index) {
        const step = Math.max(0, Math.min(index, steps.length - 1));
        title.textContent = steps[step].title;
        tip.textContent = steps[step].tip;
        progressLabel.textContent = `Langkah ${step + 1} dari ${steps.length}`;
        stepItems.forEach((item, stepIndex) => {
            item.classList.toggle('active', stepIndex === step);
            item.classList.toggle('done', stepIndex < step);
        });
    }

    function updateScore() {
        const hasBase = document.getElementById('block').classList.contains('show');
        const points = hasBase ? Math.min(100, 45
            + Math.min(toppingCount, 3) * 10
            + Math.min(sauceStrokes, 3) * 5
            + (hasSauce ? 5 : 0)
            + (hasSide ? 10 : 0)) : 0;
        score.textContent = String(points);
    }

    function resetGame() {
        toppingCount = 0;
        sauceStrokes = 0;
        hasSauce = false;
        hasSide = false;
        drawing = false;
        document.querySelector('.game-rating')?.remove();
        updateScore();
        setStep(0);
    }

    new MutationObserver(() => {
        if (!document.getElementById('block').classList.contains('show')) resetGame();
    }).observe(document.getElementById('block'), { attributes: true, attributeFilter: ['class'] });

    document.getElementById('products').addEventListener('click', event => {
        if (!event.target.closest('.option:not(:disabled)')) return;
        resetGame();
        setStep(1);
        tip.textContent = 'Mantap! Sekarang pilih topping favoritmu.';
    });

    document.getElementById('toppings').addEventListener('click', event => {
        if (!event.target.closest('.option:not(:disabled)')) return;
        toppingCount = Math.min(toppingCount + 1, 3);
        updateScore();
        setStep(2);
        tip.textContent = `${toppingCount} topping ditambahkan. Lanjut lukis saus!`;
    });

    document.getElementById('sauces').addEventListener('click', event => {
        if (!event.target.closest('.option:not(:disabled)')) return;
        hasSauce = true;
        updateScore();
        setStep(2);
        tip.textContent = 'Saus siap! Goreskan pola di atas es potong.';
    });

    document.getElementById('sides').addEventListener('click', event => {
        if (!event.target.closest('.option:not(:disabled)')) return;
        hasSide = true;
        updateScore();
        setStep(3);
        tip.textContent = 'Cantik! Kreasi siap dinilai.';
    });

    const canvas = document.getElementById('sauce');
    canvas.addEventListener('sauce-art-stroke', () => {
        if (!document.getElementById('block').classList.contains('show')) return;
        drawing = true;
        sauceStrokes = Math.min(sauceStrokes + 1, 3);
        updateScore();
        setStep(2);
        tip.textContent = `Goresan saus ${sauceStrokes}/3. Buat pola sebanyak yang kamu suka!`;
    });
    window.addEventListener('pointerup', () => { drawing = false; });
    document.getElementById('finish').addEventListener('click', () => {
        if (!document.getElementById('block').classList.contains('show')) return;
        setStep(3);
        const points = Number(score.textContent);
        const rank = points >= 85 ? 'Koki Bintang!' : points >= 65 ? 'Koki Hebat!' : 'Koki Pemula!';
        const rating = document.createElement('div');
        rating.className = 'game-rating';
        rating.setAttribute('role', 'status');
        rating.innerHTML = `<strong>${rank} · ${points}/100 ⭐</strong><span>${toppingCount} topping · ${sauceStrokes} goresan saus · ${hasSide ? 'pakai' : 'tanpa'} pendamping</span>`;
        document.getElementById('receipt').prepend(rating);
    });

    document.getElementById('undo').addEventListener('click', () => {
        if (!document.getElementById('block').classList.contains('show')) resetGame();
    });

    setStep(0);
})();
