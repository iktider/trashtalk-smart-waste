// assets/js/landing.js  -  LANDING PAGE BEHAVIOUR (owner: Member 1). Plain JavaScript only.
(function () {
  'use strict';
  document.documentElement.classList.add('lp-js');

  // ---- mobile menu ----
  var burger = document.getElementById('lpBurger');
  var nav = document.getElementById('lpNav');
  if (burger && nav) {
    burger.addEventListener('click', function () {
      var open = nav.classList.toggle('lp-open');
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    nav.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () {
        nav.classList.remove('lp-open');
        burger.setAttribute('aria-expanded', 'false');
      });
    });
  }

  // ---- FAQ accordion ----
  document.querySelectorAll('.lp-faq-q').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var answer = btn.nextElementSibling;
      var isOpen = btn.getAttribute('aria-expanded') === 'true';
      document.querySelectorAll('.lp-faq-q').forEach(function (other) {
        other.setAttribute('aria-expanded', 'false');
        other.nextElementSibling.style.maxHeight = null;
      });
      if (!isOpen) {
        btn.setAttribute('aria-expanded', 'true');
        answer.style.maxHeight = answer.scrollHeight + 'px';
      }
    });
  });

  // ---- count-up numbers ----
  function countUp(el) {
    var target = parseInt(el.getAttribute('data-count'), 10) || 0;
    if (target === 0) { el.textContent = '0'; return; }
    var steps = 40, i = 0;
    var timer = setInterval(function () {
      i++;
      el.textContent = Math.round(target * i / steps).toLocaleString();
      if (i >= steps) clearInterval(timer);
    }, 30);
  }

  // ---- reveal on scroll + start counters when visible ----
  var reveals = document.querySelectorAll('.lp-reveal');
  var counters = document.querySelectorAll('[data-count]');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        en.target.classList.add('lp-in');
        if (en.target.hasAttribute('data-count')) countUp(en.target);
        io.unobserve(en.target);
      });
    }, { threshold: 0.15 });
    reveals.forEach(function (el) { io.observe(el); });
    counters.forEach(function (el) { io.observe(el); });
  } else {
    reveals.forEach(function (el) { el.classList.add('lp-in'); });
    counters.forEach(countUp);
  }
})();
