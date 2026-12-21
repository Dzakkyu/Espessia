(() => {
    const canvas = document.getElementById('sauce');
    const block = document.getElementById('block');
    if (!canvas || !block) return;

    const context = canvas.getContext('2d');
    const strokes = [];
    let activeStroke = null;
    let previousSize = { width: canvas.width, height: canvas.height };

    function canvasPoint(event) {
        const bounds = canvas.getBoundingClientRect();
        return {
            x: (event.clientX - bounds.left) / bounds.width,
            y: (event.clientY - bounds.top) / bounds.height,
        };
    }

    function pointOnIce(point) {
        const canvasBounds = canvas.getBoundingClientRect();
        const iceBounds = block.getBoundingClientRect();
        const x = canvasBounds.left + point.x * canvasBounds.width;
        const y = canvasBounds.top + point.y * canvasBounds.height;
        return block.classList.contains('show')
            && x >= iceBounds.left && x <= iceBounds.right
            && y >= iceBounds.top && y <= iceBounds.bottom;
    }

    function currentSauceColor() {
        const sauce = [...document.querySelectorAll('#sprinkles .sauce-art')].pop();
        return sauce ? getComputedStyle(sauce).color : '#4a2511';
    }

    function clipToIce() {
        const canvasBounds = canvas.getBoundingClientRect();
        const iceBounds = block.getBoundingClientRect();
        const scaleX = canvas.width / canvasBounds.width;
        const scaleY = canvas.height / canvasBounds.height;
        const left = (iceBounds.left - canvasBounds.left) * scaleX;
        const top = (iceBounds.top - canvasBounds.top) * scaleY;
        const width = iceBounds.width * scaleX;
        const height = iceBounds.height * scaleY;
        context.beginPath();
        context.rect(left, top, width, height);
        context.clip();
    }

    function drawDab(point, sauceColor) {
        const x = point.x * canvas.width;
        const y = point.y * canvas.height;
        const radius = Math.max(5, Math.min(block.clientWidth * 0.05, 10));
        context.save();
        clipToIce();
        context.shadowColor = '#4a251144';
        context.shadowBlur = 4;
        context.shadowOffsetY = 2;
        context.fillStyle = sauceColor;
        context.beginPath();
        context.ellipse(x, y, radius, radius * 0.78, -0.18, 0, Math.PI * 2);
        context.fill();
        context.shadowColor = 'transparent';
        context.fillStyle = '#ffffff88';
        context.beginPath();
        context.ellipse(x - radius * 0.25, y - radius * 0.26, radius * 0.32, radius * 0.14, -0.2, 0, Math.PI * 2);
        context.fill();
        context.restore();
    }

    function drawSegment(from, to, sauceColor) {
        const startX = from.x * canvas.width;
        const startY = from.y * canvas.height;
        const endX = to.x * canvas.width;
        const endY = to.y * canvas.height;
        const width = Math.max(10, Math.min(block.clientWidth * 0.075, 18));

        context.save();
        clipToIce();
        context.lineCap = 'round';
        context.lineJoin = 'round';
        context.shadowColor = '#4a251144';
        context.shadowBlur = 4;
        context.shadowOffsetY = 2;
        context.beginPath();
        context.moveTo(startX, startY);
        context.lineTo(endX, endY);
        context.strokeStyle = sauceColor;
        context.lineWidth = width;
        context.stroke();

        context.shadowColor = 'transparent';
        context.beginPath();
        context.moveTo(startX - 1, startY - 1.5);
        context.lineTo(endX - 1, endY - 1.5);
        context.strokeStyle = '#ffffff88';
        context.lineWidth = Math.max(1.5, width * 0.18);
        context.stroke();
        context.restore();
    }

    function paintStroke(points) {
        if (!points.points.length) return;
        const sauceColor = points.color;
        const path = points.points;
        if (path.length === 1) {
            drawDab(path[0], sauceColor);
            return;
        }
        for (let index = 1; index < path.length; index += 1) {
            drawSegment(path[index - 1], path[index], sauceColor);
        }
    }

    canvas.addEventListener('pointerdown', event => {
        event.preventDefault();
        event.stopImmediatePropagation();
        if (event.button !== 0 || !pointOnIce(canvasPoint(event))) return;

        activeStroke = { points: [canvasPoint(event)], color: currentSauceColor() };
        strokes.push(activeStroke);
        canvas.setPointerCapture(event.pointerId);
        paintStroke(activeStroke);
        canvas.dispatchEvent(new Event('sauce-art-stroke'));
    }, true);

    canvas.addEventListener('pointermove', event => {
        if (!activeStroke) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        const point = canvasPoint(event);
        const previous = activeStroke.points[activeStroke.points.length - 1];
        if (!pointOnIce(point)) {
            activeStroke = null;
            return;
        }
        if (Math.hypot(point.x - previous.x, point.y - previous.y) < 0.002) return;
        activeStroke.points.push(point);
        drawSegment(previous, point, activeStroke.color);
    }, true);

    function endStroke() {
        activeStroke = null;
    }
    canvas.addEventListener('pointerup', endStroke, true);
    canvas.addEventListener('pointercancel', endStroke, true);

    new ResizeObserver(() => {
        requestAnimationFrame(() => {
            if (canvas.width === previousSize.width && canvas.height === previousSize.height) return;
            previousSize = { width: canvas.width, height: canvas.height };
            context.clearRect(0, 0, canvas.width, canvas.height);
            strokes.forEach(paintStroke);
        });
    }).observe(canvas);
})();
