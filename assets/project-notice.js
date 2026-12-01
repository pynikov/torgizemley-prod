(() => {
  const storageKey = 'torgizemley.project-notice.dismissed.v1';
  try {
    if (localStorage.getItem(storageKey)) return;
  } catch {}
  if (document.querySelector('.ct-notice')) return;
  const style = document.createElement('link');
  style.rel = 'stylesheet';
  style.href = new URL('project-notice.css', document.currentScript.src).href;
  document.body.insertAdjacentHTML('beforeend', `<aside class="ct-notice" aria-labelledby="ct-notice-title" hidden>
  <div class="ct-notice__header">
    <span class="ct-notice__mark" aria-hidden="true">&lt;/&gt;</span>
    <h2 id="ct-notice-title">ТоргиЗемлей развивается</h2>
    <button type="button" class="ct-notice__close" aria-label="Закрыть уведомление">×</button>
  </div>
  <p>Вы знакомитесь с рабочей версией проекта. Проект поставляется «как есть».</p>
  <p>Можно сделать форк и бесплатно использовать код в своих проектах, сохранив сведения о правообладателе и соблюдая <a href="https://github.com/pynikov/torgizemley-prod/blob/main/LICENSE">условия лицензии</a>.</p>
  <div class="ct-notice__contact">
    <span>Есть идеи или пожелания?</span>
    <a href="mailto:dmitry@pynikov.ru">dmitry@pynikov.ru <span aria-hidden="true">↗</span></a>
  </div>
</aside>`);
  const notice = document.querySelector('.ct-notice');
  style.addEventListener('load', () => { notice.hidden = false; });
  document.head.append(style);
  function dismiss() {
    notice.hidden = true;
    try { localStorage.setItem(storageKey, '1'); } catch {}
  }
  notice.querySelector('button').addEventListener('click', dismiss);
  notice.addEventListener('keydown', event => {
    if (event.key === 'Escape') dismiss();
  });
})();
