const toggle = document.querySelector('.menu-toggle');
const navigation = document.querySelector('#navigation');
function closeMenu() {
  navigation.classList.remove('open');
  toggle.setAttribute('aria-expanded', 'false');
}
toggle.addEventListener('click', () => {
  const open = toggle.getAttribute('aria-expanded') !== 'true';
  toggle.setAttribute('aria-expanded', String(open));
  navigation.classList.toggle('open', open);
});
navigation.addEventListener('click', (event) => {
  if (event.target.closest('a')) closeMenu();
});
document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
    closeMenu();
    toggle.focus();
  }
});
window.matchMedia('(min-width: 651px)').addEventListener('change', closeMenu);
document.querySelector('#year').textContent = new Date().getFullYear();

const contactForm = document.querySelector('#contact-form');
if (contactForm) {
  const status = document.querySelector('#form-status');
  const submit = contactForm.querySelector('button[type="submit"]');
  async function prepareForm() {
    const response = await fetch('api/contact.php', {credentials:'same-origin', cache:'no-store'});
    const data = await response.json();
    if (!response.ok || !data.ok) throw new Error(data.message || 'The form is unavailable. Please email contact@nlfkarwar.org.');
    contactForm.elements.csrf.value = data.csrf;
    contactForm.elements.token.value = data.token;
    submit.disabled = false;
    status.textContent = '';
  }
  prepareForm().catch(() => { status.textContent = 'The form is unavailable right now. Please email contact@nlfkarwar.org.'; });
  contactForm.addEventListener('submit', async event => {
    event.preventDefault(); if (!contactForm.reportValidity()) return;
    submit.disabled = true; status.textContent = 'Sending your message…';
    let saved = false;
    try {
      const response = await fetch('api/contact.php', {method:'POST', body:new FormData(contactForm), credentials:'same-origin'});
      const data = await response.json();
      if (!response.ok || !data.ok) throw new Error(data.message || 'Could not send your message. Please try again.');
      saved = true; contactForm.reset(); status.textContent = data.message;
      // Keep the form disabled after success to prevent accidental duplicate messages.
      submit.textContent = 'Message received';
    } catch (error) { status.textContent = error.message || 'Connection lost. Try again, or email contact@nlfkarwar.org.'; }
    finally { if (!saved) submit.disabled = false; }
  });
}
const audioList = document.querySelector('#audio-list');
if (audioList) {
  const status = document.querySelector('#audio-status');
  const language = document.querySelector('#audio-language');
  const search = document.querySelector('#audio-search');
  let recordings = [];
  function element(tag, text, className) {
    const node = document.createElement(tag); if (text) node.textContent = text; if (className) node.className = className; return node;
  }
  function render() {
    const term = search.value.trim().toLocaleLowerCase();
    const items = recordings.filter(item => (!language.value || item.language === language.value) && [item.title,item.reference,item.topic].join(' ').toLocaleLowerCase().includes(term));
    audioList.replaceChildren();
    status.textContent = recordings.length ? `${items.length} recording${items.length === 1 ? '' : 's'}` : '';
    if (!items.length) { const box = element('div', null, 'audio-empty'); box.append(element('h2', recordings.length ? 'No matching recordings' : 'Promises to carry with you')); box.append(element('p', recordings.length ? 'Try a different language or search.' : 'Audio Bible promises will appear here as they are published.')); audioList.append(box); return; }
    for (const item of items) {
      const card = element('article', null, 'audio-card');
      card.append(element('span', item.language + (item.topic ? ' · '+item.topic : ''), 'label'),element('h2', item.title),element('p', item.reference));
      if (item.verse_text) card.append(element('p', item.verse_text, 'verse'));
      const audio = document.createElement('audio'); audio.controls = true; audio.preload = 'none'; audio.src = 'media.php?id='+encodeURIComponent(item.id); audio.setAttribute('aria-label','Listen to '+item.title);
      audio.addEventListener('play',()=>{audioList.querySelectorAll('audio').forEach(other=>{if(other!==audio)other.pause();});});
      audio.addEventListener('error',()=>{if(!card.querySelector('.play-error'))card.append(element('p','This recording could not be played. Please try again later.','play-error'));});
      const download=element('a','Download audio ↓','download'); download.href=audio.src+'&download=1';
      card.append(audio,download,element('p',(Number(item.bytes)/1048576).toFixed(1)+' MB · Save for offline listening','note'));audioList.append(card);
    }
  }
  language.addEventListener('change',render); search.addEventListener('input',render);
  fetch('api/promises.php',{cache:'no-store'}).then(async response=>{const data=await response.json();if(!response.ok||!data.ok)throw new Error();recordings=data.items;render();}).catch(()=>{status.textContent='Recordings are temporarily unavailable. Please try again later.';});
}

const promiseGrid = document.querySelector('#promise-grid');
if (promiseGrid) {
  const promiseSearch = document.querySelector('#promise-search');
  const promiseCards = [...promiseGrid.querySelectorAll('.promise-day')];
  const promiseCount = document.querySelector('#promise-count');
  const noPromises = document.querySelector('#promise-no-results');
  function filterPromises() {
    const term = promiseSearch.value.trim().toLocaleLowerCase();
    let visible = 0;
    for (const card of promiseCards) {
      const matches = card.textContent.toLocaleLowerCase().includes(term);
      card.hidden = !matches;
      if (matches) visible++;
    }
    promiseCount.textContent = visible + ' promise' + (visible === 1 ? '' : 's');
    noPromises.hidden = visible !== 0;
  }
  promiseSearch.addEventListener('input', filterPromises);

  const booklet = document.querySelector('#booklet-download');
  const bookletStatus = document.querySelector('#booklet-status');
  fetch('api/booklet.php', {cache:'no-store'}).then(async response => {
    const data = await response.json();
    if (response.ok && data.available) {
      booklet.hidden = false;
      bookletStatus.hidden = true;
    }
  }).catch(() => {});

  function normalizeReference(value) {
    return value.toLocaleLowerCase().replace(/[^a-z0-9]/g, '');
  }
  fetch('api/promises.php', {cache:'no-store'}).then(async response => {
    const data = await response.json();
    if (!response.ok || !data.ok) return;
    const english = data.items.filter(item => item.language === 'English');
    for (const card of promiseCards) {
      const target = card.querySelector('.promise-audio');
      const reference = normalizeReference(target.dataset.reference);
      const item = english.find(record => normalizeReference(record.reference) === reference);
      if (!item) continue;
      target.replaceChildren();
      const audio = document.createElement('audio');
      audio.controls = true;
      audio.preload = 'none';
      audio.src = 'media.php?id=' + encodeURIComponent(item.id);
      audio.setAttribute('aria-label', 'Listen to ' + item.reference);
      const download = document.createElement('a');
      download.className = 'download';
      download.href = audio.src + '&download=1';
      download.textContent = 'Download audio ↓';
      target.append(audio, download);
    }
  }).catch(() => {});
}
