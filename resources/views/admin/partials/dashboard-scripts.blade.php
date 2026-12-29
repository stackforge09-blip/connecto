<script>
    (() => {
        const canvas = document.querySelector('[data-dashboard-area]');
        const context = canvas?.getContext('2d');

        if (context) {
            const values = canvas.dataset.dashboardArea.split(',').map(Number);
            const ceiling = Number(canvas.dataset.ceiling);

            const draw = () => {
                const { width, height } = canvas.getBoundingClientRect();
                if (!width || !height) return;

                const pixelRatio = window.devicePixelRatio || 1;
                canvas.width = Math.round(width * pixelRatio);
                canvas.height = Math.round(height * pixelRatio);
                context.scale(pixelRatio, pixelRatio);

                const base = height - 2;
                const points = values.map((value, index) => ({
                    x: width * (index + .5) / values.length,
                    y: base - value * (base - 2) / ceiling,
                }));
                const trend = new Path2D();
                trend.moveTo(points[0].x, points[0].y);

                for (let index = 1; index < points.length; index++) {
                    const previous = points[index - 1];
                    const point = points[index];
                    const middle = (previous.x + point.x) / 2;
                    trend.bezierCurveTo(middle, previous.y, middle, point.y, point.x, point.y);
                }

                const area = new Path2D(trend);
                area.lineTo(points.at(-1).x, base);
                area.lineTo(points[0].x, base);
                area.closePath();
                const gradient = context.createLinearGradient(0, 0, 0, base);
                gradient.addColorStop(0, 'rgba(22, 72, 192, .28)');
                gradient.addColorStop(1, 'rgba(22, 72, 192, .025)');
                context.fillStyle = gradient;
                context.fill(area);

                context.lineWidth = 2.5;
                context.strokeStyle = '#1648c0';
                context.stroke(trend);
                context.fillStyle = '#1648c0';
                for (const point of points) {
                    context.beginPath();
                    context.arc(point.x, point.y, 3.5, 0, 2 * Math.PI);
                    context.fill();
                }
            };

            draw();
            if (typeof ResizeObserver === 'function') {
                new ResizeObserver(draw).observe(canvas);
            } else {
                window.addEventListener('resize', draw);
            }
        }

        const search = document.getElementById('dashboardSearch');
        const tables = document.querySelectorAll('[data-dashboard-table]');
        const searchStatus = document.getElementById('dashboardSearchStatus');

        search.addEventListener('input', () => {
            const terms = search.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
            let matches = 0;

            for (const table of tables) {
                const rows = table.querySelectorAll('[data-dashboard-record]');
                if (!rows.length) continue;

                let visible = 0;
                for (const row of rows) {
                    const text = row.dataset.dashboardRecord.toLocaleLowerCase();
                    row.hidden = !terms.every(term => text.includes(term));
                    visible += Number(!row.hidden);
                }
                table.querySelector('[data-dashboard-no-matches]').hidden = !terms.length || visible > 0;
                matches += visible;
            }

            searchStatus.textContent = terms.length ? `${matches} matching records` : '';
        });

        const status = document.querySelector('[data-dashboard-health]');
        fetch(status.dataset.dashboardHealth, { cache: 'no-store' })
            .then(response => response.json())
            .then(({ status: health, checks }) => {
                const operational = health === 'ok' && checks?.database && checks?.cache;
                status.dataset.state = operational ? 'ok' : 'degraded';
                status.textContent = operational ? 'System operational' : 'System degraded';
            })
            .catch(() => {
                status.textContent = 'Status unavailable';
            });
    })();
</script>
