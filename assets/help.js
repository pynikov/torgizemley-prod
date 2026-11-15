(() => {
  'use strict';
  const index = document.getElementById('help-index');
  if (index && window.matchMedia('(max-width: 900px)').matches) index.open = false;
  const form = document.getElementById('help-search');
  const query = document.getElementById('help-query');
  const results = document.getElementById('help-search-results');
  const status = document.getElementById('help-search-status');
  const list = document.getElementById('help-result-list');
  const normalize = (text) => text.toLocaleLowerCase('ru').replace(/ё/g, 'е');
  const sections = Array.from(document.querySelectorAll('[data-help-section]')).map((section) => ({
    id: section.id,
    title: section.querySelector('h1,h2').textContent,
    text: normalize(section.textContent),
  }));
  const search = () => {
    const words = normalize(query.value.trim()).split(/\s+/).filter(Boolean);
    list.replaceChildren();
    results.hidden = words.length === 0;
    if (!words.length) return;
    const found = sections.filter((section) => words.every((word) => section.text.includes(word)));
    status.textContent = found.length ? `Найдено разделов: ${found.length}` : 'Совпадений нет. Попробуйте другое слово или содержание.';
    found.forEach((section) => {
      const item = document.createElement('li');
      const link = document.createElement('a');
      link.href = `#${section.id}`;
      link.textContent = section.title;
      item.append(link);
      list.append(item);
    });
  };
  if (form && query && results && status && list) {
    form.addEventListener('submit', (event) => { event.preventDefault(); search(); });
    query.addEventListener('input', search);
  }
  if ('IntersectionObserver' in window) {
    const links = document.querySelectorAll('.help-index a[href^="#"]');
    const observer = new IntersectionObserver((entries) => {
      entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
        links.forEach((link) => {
          if (link.getAttribute('href') === `#${entry.target.id}`) link.setAttribute('aria-current', 'location');
          else link.removeAttribute('aria-current');
        });
      });
    }, { rootMargin: '-15% 0px -60% 0px' });
    document.querySelectorAll('[data-help-section]').forEach((section) => observer.observe(section));
  }
})();
