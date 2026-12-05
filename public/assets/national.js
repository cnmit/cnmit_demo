(() => {
  'use strict';
  const details = document.querySelector('.ns-switcher');
  const search = document.getElementById('ns-station-search');
  if (!details || !search) return;
  const links = Array.from(details.querySelectorAll('.ns-station-link'));
  const groups = Array.from(details.querySelectorAll('.ns-station-group'));
  search.addEventListener('input', () => {
    const term = search.value.trim().toLowerCase();
    links.forEach(link => { link.hidden = !link.dataset.search.toLowerCase().includes(term); });
    groups.forEach(group => { group.hidden = !Array.from(group.querySelectorAll('.ns-station-link')).some(link => !link.hidden); });
  });
  document.addEventListener('click', event => {
    if (details.open && !details.contains(event.target)) details.open = false;
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && details.open) {
      details.open = false;
      details.querySelector('summary').focus();
    }
  });
})();
