<footer class="site-footer">
  &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars(SITE_NAME); ?>. All rights reserved.
</footer>

<script>
(function () {
  var links = document.querySelectorAll('.nav-links a[data-target]');
  var sections = document.querySelectorAll('section[id]');
  if (!links.length || !sections.length) return;

  links.forEach(function (link) {
    link.addEventListener('click', function () {
      var navLinks = document.querySelector('.nav-links');
      if (navLinks) navLinks.classList.remove('open');
    });
  });

  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        links.forEach(function (link) {
          link.classList.toggle('active', link.dataset.target === entry.target.id);
        });
      }
    });
  }, { rootMargin: '-45% 0px -50% 0px', threshold: 0 });

  sections.forEach(function (sec) { observer.observe(sec); });
})();
</script>

</body>
</html>