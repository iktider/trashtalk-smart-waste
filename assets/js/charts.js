// assets/js/charts.js | OWNER: Member 3
// Draws every <div data-chart="..."> on admin/analytics.php with plain JavaScript (HTML bars and an SVG column chart).
// The numbers come from api/chart_data.php as {labels: [...], values: [...]}. No libraries.
(function () {
  'use strict';
  var SVG = 'http://www.w3.org/2000/svg';
  var GREEN = '#0f6b47';

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }
  function svg(tag, attrs, text) {
    var n = document.createElementNS(SVG, tag);
    Object.keys(attrs).forEach(function (k) { n.setAttribute(k, attrs[k]); });
    if (text !== undefined) n.textContent = text;
    return n;
  }
  function num(v) { return v.toLocaleString('en-US', { maximumFractionDigits: 1 }); }
  function unitOf(v, unit) { return v === 1 ? unit.replace(/s$/, '') : unit; }

  /* horizontal bars: name, bar, number */
  function bars(box, data, unit) {
    var max = Math.max.apply(null, data.values.concat([0])) || 1;
    var list = el('ul', 'bars');
    data.labels.forEach(function (label, i) {
      var v = data.values[i];
      var row = el('li');
      row.title = label + ': ' + num(v) + ' ' + unitOf(v, unit);
      var track = el('span', 'bar-track');
      var fill = el('span', 'bar-fill');
      fill.style.width = (v / max * 100) + '%';
      fill.style.background = data.colors ? data.colors[i] : GREEN;
      track.appendChild(fill);
      row.appendChild(el('span', 'bar-name', label));
      row.appendChild(track);
      row.appendChild(el('span', 'bar-value', num(v)));
      list.appendChild(row);
    });
    box.appendChild(list);
  }

  /* round axis top: 1, 2, 5, 10, 20, 50 ... with whole-number steps */
  function niceStep(max) {
    var raw = Math.max(1, max / 4), pow = Math.pow(10, Math.floor(Math.log10(raw)));
    var m = [1, 2, 5, 10].filter(function (x) { return x * pow >= raw; })[0];
    return m * pow;
  }

  /* columns over time; redrawn when the width changes so the text never gets stretched */
  function columns(box, data, unit) {
    var plot = el('div', 'columns'), tip = el('div', 'chart-tip');
    tip.hidden = true;
    plot.appendChild(tip);
    box.appendChild(plot);

    function draw() {
      var old = plot.querySelector('svg');
      if (old) old.remove();
      var W = Math.max(280, plot.clientWidth), H = 260, left = 34, bottom = 26, top = 18;
      var max = Math.max.apply(null, data.values.concat([0]));
      var step = niceStep(max), yMax = Math.max(step, Math.ceil(max / step) * step);
      var slot = (W - left) / data.values.length, w = Math.min(24, slot * 0.6);
      var y = function (v) { return top + (H - top - bottom) * (1 - v / yMax); };
      var s = svg('svg', { width: W, height: H, viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': 'Reports per month for the last 12 months' });
      for (var g = 0; g <= yMax; g += step) {
        s.appendChild(svg('line', { x1: left, x2: W, y1: y(g), y2: y(g), stroke: g === 0 ? '#9aaa9f' : '#e3e9e2' }));
        s.appendChild(svg('text', { x: left - 8, y: y(g) + 4, 'text-anchor': 'end', 'class': 'axis' }, num(g)));
      }
      data.values.forEach(function (v, i) {
        var cx = left + slot * (i + 0.5), h = y(0) - y(v), r = Math.min(4, h);
        if (v > 0) {
          s.appendChild(svg('path', { fill: GREEN, d: 'M' + (cx - w / 2) + ' ' + y(0) + 'v' + (-(h - r)) + 'q0 ' + -r + ' ' + r + ' ' + -r +
            'h' + (w - 2 * r) + 'q' + r + ' 0 ' + r + ' ' + r + 'v' + (h - r) + 'z' }));
          if (v === max || i === data.values.length - 1) s.appendChild(svg('text', { x: cx, y: y(v) - 6, 'text-anchor': 'middle', 'class': 'cap' }, num(v)));
        }
        if (slot > 44 || i % 2 === 1) s.appendChild(svg('text', { x: cx, y: H - 8, 'text-anchor': 'middle', 'class': 'axis' }, data.labels[i].split(' ')[0]));
        var hit = svg('rect', { x: left + slot * i, y: 0, width: slot, height: H, fill: 'transparent' });
        hit.addEventListener('mouseenter', function () {
          tip.textContent = data.labels[i] + ': ' + num(v) + ' ' + unitOf(v, unit);
          tip.hidden = false;
          tip.style.left = Math.min(W - 70, Math.max(70, cx)) + 'px';
          tip.style.top = Math.max(0, y(v) - 40) + 'px';
        });
        hit.addEventListener('mouseleave', function () { tip.hidden = true; });
        s.appendChild(hit);
      });
      plot.appendChild(s);
    }
    draw();
    var timer;
    window.addEventListener('resize', function () { clearTimeout(timer); timer = setTimeout(draw, 120); });
  }

  document.querySelectorAll('[data-chart]').forEach(function (box) {
    var name = box.getAttribute('data-chart'), unit = box.getAttribute('data-unit') || '';
    fetch(window.TRASHTALK.baseUrl + '/api/chart_data.php?chart=' + encodeURIComponent(name), { credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(function (data) {
        if (name === 'avg_time' && data.average !== null) {
          document.getElementById('avg-time').textContent = num(data.average) + ' ' + unitOf(data.average, 'hours');
        }
        var empty = name === 'avg_time' ? !data.labels.length : !data.values.some(function (v) { return v > 0; });
        if (empty) { box.appendChild(el('p', 'empty-state', 'No data yet.')); return; }
        (box.getAttribute('data-kind') === 'columns' ? columns : bars)(box, data, unit);
      })
      .catch(function () { box.appendChild(el('p', 'empty-state', 'The chart could not be loaded. Refresh the page.')); });
  });
})();
