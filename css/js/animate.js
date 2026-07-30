document.addEventListener('DOMContentLoaded', function () {
  // Selectors that get an automatic fade + pan-up reveal, so you don't
  // have to hand-edit every page's markup. Add/remove selectors here
  // as needed for future sections.
  var autoRevealSelectors = [
    '.hero-card',
    '.section-head',
    '.step',
    '.form-shell',
    '.enrollment-ready-banner',
    '.card',
    '.confirm > *'
  ];

  var targets = [];
  autoRevealSelectors.forEach(function (sel) {
    document.querySelectorAll(sel).forEach(function (el) {
      if (!el.classList.contains('reveal')) {
        el.classList.add('reveal');
        targets.push(el);
      }
    });
  });

  // Stagger delay within each parent so groups (like .steps > .step)
  // cascade in rather than popping together.
  var groups = {};
  targets.forEach(function (el) {
    var parentKey = el.parentElement;
    if (!groups.has) groups[el.parentElement ? Array.prototype.indexOf.call(document.querySelectorAll('*'), el.parentElement) : 'root'] = groups[el.parentElement] || [];
  });

  // Simpler: stagger by index among siblings sharing the same parent.
  var parentIndexMap = new Map();
  targets.forEach(function (el) {
    var parent = el.parentElement;
    if (!parentIndexMap.has(parent)) parentIndexMap.set(parent, 0);
    var idx = parentIndexMap.get(parent);
    el.style.setProperty('--reveal-delay', Math.min(idx * 90, 360) + 'ms');
    parentIndexMap.set(parent, idx + 1);
  });

  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        entry.target.classList.add('reveal-visible');
        observer.unobserve(entry.target);
      }
    });
  }, {
    threshold: 0.15,
    rootMargin: '0px 0px -40px 0px'
  });

  targets.forEach(function (el) { observer.observe(el); });
});