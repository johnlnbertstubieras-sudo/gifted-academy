document.addEventListener('DOMContentLoaded', function () {
  var navBar = document.querySelector('.nav-bar') || document.querySelector('.site-header');
  if (!navBar) return;

  function updateNavState() {
    if (window.scrollY > 40) {
      navBar.classList.add('scrolled');
    } else {
      navBar.classList.remove('scrolled');
    }
  }

  updateNavState();
  window.addEventListener('scroll', updateNavState);
});