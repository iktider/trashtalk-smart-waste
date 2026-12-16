// OWNER: Member 3
(function () {
    "use strict";

    function clearAndDrawEmpty(canvas, message) {
        if (!canvas) return;
        const ctx = canvas.getContext("2d");
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = "#64748b";
        ctx.font = "13px system-ui, -apple-system, sans-serif";
        ctx.textAlign = "center";
        ctx.fillText(message || "No data available", canvas.width / 2, canvas.height / 2);
    }

    function drawBarChart(canvas, items, labelKey, valueKey, barColor) {
        if (!canvas) return;
        if (!Array.isArray(items) || items.length === 0) {
            clearAndDrawEmpty(canvas, "No chart records yet");
            return;
        }

        const ctx = canvas.getContext("2d");
        const w = canvas.width;
        const h = canvas.height;
        ctx.clearRect(0, 0, w, h);

        const padLeft = 42;
        const padRight = 18;
        const padTop = 24;
        const padBottom = 56;
        const plotW = w - padLeft - padRight;
        const plotH = h - padTop - padBottom;

        const values = items.map((row) => Number(row[valueKey] || 0));
        const maxVal = Math.max(1, ...values);

        // Horizontal grid & Y axis ticks
        ctx.strokeStyle = "#e2e8f0";
        ctx.fillStyle = "#64748b";
        ctx.font = "11px system-ui, -apple-system, sans-serif";
        ctx.textAlign = "right";

        const ticks = 4;
        for (let i = 0; i <= ticks; i++) {
            const ratio = i / ticks;
            const y = padTop + plotH - ratio * plotH;
            const tickVal = Math.round(maxVal * ratio);

            ctx.beginPath();
            ctx.moveTo(padLeft, y);
            ctx.lineTo(w - padRight, y);
            ctx.stroke();

            ctx.fillText(String(tickVal), padLeft - 8, y + 4);
        }

        // Bars
        const count = items.length;
        const slotW = plotW / count;
        const barW = Math.min(48, Math.max(18, slotW * 0.56));

        items.forEach((row, idx) => {
            const val = Number(row[valueKey] || 0);
            const barH = (val / maxVal) * plotH;
            const x = padLeft + idx * slotW + (slotW - barW) / 2;
            const y = padTop + plotH - barH;

            ctx.fillStyle = barColor || "#0f766e";
            ctx.fillRect(x, y, barW, barH);

            // Value label above bar
            ctx.fillStyle = "#0f172a";
            ctx.font = "bold 11px system-ui, -apple-system, sans-serif";
            ctx.textAlign = "center";
            ctx.fillText(String(val), x + barW / 2, y - 5);

            // Category label below axis
            const rawLabel = String(row[labelKey] || "");
            const shortLabel = rawLabel.length > 11 ? rawLabel.slice(0, 10) + "…" : rawLabel;
            ctx.fillStyle = "#334155";
            ctx.font = "11px system-ui, -apple-system, sans-serif";
            ctx.fillText(shortLabel, x + barW / 2, padTop + plotH + 16);
        });
    }

    function drawLineChart(canvas, items, labelKey, valueKey, strokeColor) {
        if (!canvas) return;
        if (!Array.isArray(items) || items.length === 0) {
            clearAndDrawEmpty(canvas, "No trend data in the last 7 days");
            return;
        }

        const ctx = canvas.getContext("2d");
        const w = canvas.width;
        const h = canvas.height;
        ctx.clearRect(0, 0, w, h);

        const padLeft = 44;
        const padRight = 24;
        const padTop = 26;
        const padBottom = 46;
        const plotW = w - padLeft - padRight;
        const plotH = h - padTop - padBottom;

        const values = items.map((row) => Number(row[valueKey] || 0));
        const maxVal = Math.max(1, ...values);

        ctx.strokeStyle = "#e2e8f0";
        ctx.fillStyle = "#64748b";
        ctx.font = "11px system-ui, -apple-system, sans-serif";
        ctx.textAlign = "right";

        const ticks = 4;
        for (let i = 0; i <= ticks; i++) {
            const ratio = i / ticks;
            const y = padTop + plotH - ratio * plotH;
            ctx.beginPath();
            ctx.moveTo(padLeft, y);
            ctx.lineTo(w - padRight, y);
            ctx.stroke();
            ctx.fillText(String(Math.round(maxVal * ratio)), padLeft - 8, y + 4);
        }

        const points = items.map((row, idx) => {
            const val = Number(row[valueKey] || 0);
            const x = items.length === 1
                ? padLeft + plotW / 2
                : padLeft + (idx / (items.length - 1)) * plotW;
            const y = padTop + plotH - (val / maxVal) * plotH;
            return { x, y, val, label: String(row[labelKey] || "") };
        });

        // Line path
        ctx.strokeStyle = strokeColor || "#1d4ed8";
        ctx.lineWidth = 2.5;
        ctx.beginPath();
        points.forEach((pt, idx) => {
            if (idx === 0) ctx.moveTo(pt.x, pt.y);
            else ctx.lineTo(pt.x, pt.y);
        });
        ctx.stroke();

        // Dots & labels
        points.forEach((pt) => {
            ctx.fillStyle = strokeColor || "#1d4ed8";
            ctx.beginPath();
            ctx.arc(pt.x, pt.y, 4, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = "#0f172a";
            ctx.font = "bold 11px system-ui, -apple-system, sans-serif";
            ctx.textAlign = "center";
            ctx.fillText(String(pt.val), pt.x, pt.y - 9);

            ctx.fillStyle = "#334155";
            ctx.font = "11px system-ui, -apple-system, sans-serif";
            ctx.fillText(pt.label.slice(5), pt.x, padTop + plotH + 18);
        });
    }

    async function initAnalytics() {
        const areaCanvas = document.getElementById("chart-by-area");
        const typeCanvas = document.getElementById("chart-by-type");
        const statusCanvas = document.getElementById("chart-by-status");
        const collectorCanvas = document.getElementById("chart-by-collector");
        const trendCanvas = document.getElementById("chart-daily-trend");
        const fallbackEl = document.getElementById("analytics-fallback-msg");

        try {
            const res = await fetch("../api/chart_data.php", { credentials: "same-origin" });
            if (!res.ok) throw new Error("HTTP " + res.status);
            const data = await res.json();
            if (!data.ok) throw new Error(data.error || "Invalid response");

            const ptsEl = document.getElementById("kpi-points");
            const fbEl = document.getElementById("kpi-feedback");
            if (ptsEl && data.engagement) {
                ptsEl.textContent = String(data.engagement.total_points_awarded ?? 0);
            }
            if (fbEl && data.engagement) {
                fbEl.textContent = String(data.engagement.total_feedback ?? 0);
            }

            drawBarChart(areaCanvas, data.by_area, "label", "total", "#0f766e");
            drawBarChart(typeCanvas, data.by_type, "label", "total", "#0284c7");
            drawBarChart(statusCanvas, data.by_status, "status", "total", "#4f46e5");
            drawBarChart(collectorCanvas, data.by_collector, "label", "completed_count", "#15803d");
            drawLineChart(trendCanvas, data.daily_trend, "day_date", "total", "#b45309");
        } catch (err) {
            if (fallbackEl) {
                fallbackEl.style.display = "block";
                fallbackEl.textContent = "Unable to load analytics charts right now.";
            }
            [areaCanvas, typeCanvas, statusCanvas, collectorCanvas, trendCanvas].forEach((c) => {
                clearAndDrawEmpty(c, "Chart unavailable");
            });
        }
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initAnalytics);
    } else {
        initAnalytics();
    }
})();
