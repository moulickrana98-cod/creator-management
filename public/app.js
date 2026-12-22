const TYPES = {
  blog: 'Blog',
  instagram: 'Instagram',
  video: 'Video',
  newsletter: 'Newsletter',
  other: 'Other',
};
const STATUSES = { idea: 'Idea', draft: 'Draft', scheduled: 'Scheduled', published: 'Published' };

const $ = (id) => document.getElementById(id);
const form = $('form');
const csrf = document.querySelector('meta[name=csrf-token]').content;
let state = { items: [], posts: [], instagram: {} };
let editingId = null;
let typeFilter = '';
let monthOffset = 0;

// Builds elements with textContent only, so saved text can never run as HTML.
function el(tag, props = {}, ...children) {
  const node = document.createElement(tag);
  Object.assign(node, props);
  node.append(...children.filter((c) => c !== null && c !== ''));
  return node;
}

function icon(type) {
  const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
  const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
  use.setAttribute('href', `#i-${type}`);
  svg.setAttribute('class', 'icon');
  svg.setAttribute('aria-hidden', 'true');
  svg.append(use);
  return svg;
}

// The field name lets a form point at the input that needs a change.
const fieldError = (field, message) => Object.assign(new Error(message), { field });

async function api(method, path, body) {
  let res;
  try {
    res = await fetch(path, {
      method,
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: body && JSON.stringify(body),
    });
  } catch {
    throw new Error('Could not reach the app. Check that it is running, then try again.');
  }
  if (res.status === 401 || res.status === 419) {
    throw new Error('Your session has ended. Copy any unsaved text, then reload the page and log in again.');
  }
  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    const [field, messages] = Object.entries(data.errors ?? {})[0] ?? [];
    throw fieldError(field, messages?.[0] ?? (data.message || 'Something went wrong. Try again.'));
  }
  return data;
}

const pad = (n) => String(n).padStart(2, '0');
const dayKey = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const localInput = (iso) => {
  const d = new Date(iso);
  return `${dayKey(d)}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
};
const format = (date, options) => new Intl.DateTimeFormat(undefined, options).format(date);
const captionTitle = (post) => post.caption.split('\n')[0].trim() || 'Untitled post';

let noticeTimer;
function notify(message) {
  $('notice').textContent = message;
  clearTimeout(noticeTimer);
  noticeTimer = setTimeout(() => ($('notice').textContent = ''), 6000);
}

// One entry per piece of content: an item, a synced post, or both when linked.
function entries() {
  const posts = new Map(state.posts.map((p) => [p.id, p]));
  const result = state.items.map((item) => {
    const post = posts.get(item.ig_post_id) ?? null;
    posts.delete(item.ig_post_id);
    return { ...item, item, post };
  });
  for (const post of posts.values()) {
    result.push({
      title: captionTitle(post),
      type: 'instagram',
      status: 'published',
      date: post.posted_at,
      body: post.caption,
      tags: '',
      url: post.permalink,
      item: null,
      post,
    });
  }
  return result;
}

function openEntry(entry) {
  const code = entry.post?.permalink.match(/^https:\/\/www\.instagram\.com\/(?:[\w.]+\/)?(?:p|reel|tv)\/([\w-]+)/)?.[1];
  if (code) openViewer(entry, code);
  else editEntry(entry);
}

// Instagram's own player shows the real post, so nothing is copied and the caption is the original.
function openViewer(entry, code) {
  $('viewer-title').textContent = entry.title;
  $('viewer-stats').textContent = [format(new Date(entry.date), { dateStyle: 'medium' }), stats(entry.post)].filter(Boolean).join(' · ');
  $('viewer-open').href = entry.post.permalink;
  $('viewer-edit').textContent = entry.item ? 'Edit item' : 'Save as item';
  $('viewer-edit').onclick = () => {
    $('viewer').close();
    editEntry(entry);
  };
  const frame = el('iframe', {
    src: `https://www.instagram.com/p/${code}/embed/captioned/`,
    title: `Instagram post: ${entry.title}`,
    allow: 'encrypted-media; fullscreen; picture-in-picture',
    referrerPolicy: 'strict-origin-when-cross-origin',
  });
  $('viewer-frame').replaceChildren(frame);
  $('viewer').showModal();
}

function editEntry(entry) {
  if (entry.item) return openEditor(entry.item);
  openEditor({
    title: entry.title,
    type: 'instagram',
    status: 'published',
    date: entry.date,
    body: entry.body,
    url: entry.url,
    tags: '',
    ig_post_id: entry.post.id,
  });
}

const count = (n, word) => `${n} ${word}${n === 1 ? '' : 's'}`;

function stats(post) {
  const parts = [];
  if (post.likes !== null) parts.push(count(post.likes, 'like'));
  if (post.comments !== null) parts.push(count(post.comments, 'comment'));
  return parts.join(', ');
}

function card(entry) {
  const overdue = isOverdue(entry);
  const meta = [
    TYPES[entry.type],
    entry.date && format(new Date(entry.date), { timeStyle: 'short' }),
    entry.post && stats(entry.post),
    entry.tags,
  ].filter(Boolean);
  const node = el(
    'article',
    { className: 'card' },
    el(
      'div',
      { className: 'cover' },
      thumb(entry)
    ),
    el(
      'div',
      { className: 'card-text' },
      el('button', { type: 'button', className: 'title', textContent: entry.title, onclick: () => openEntry(entry) }),
      el('p', { className: 'meta', textContent: meta.join(' · ') })
    ),
    el('span', {
      className: `status ${overdue ? 'overdue' : entry.status}`,
      textContent: overdue ? 'Overdue' : STATUSES[entry.status],
    }),
    entry.url
      ? el('a', { href: entry.url, target: '_blank', rel: 'noopener noreferrer', textContent: 'Open' })
      : null
  );
  node.dataset.type = entry.type;
  return node;
}

const DAY = 86_400_000;
const byDate = (a, b) => Date.parse(a.date) - Date.parse(b.date);
const isOverdue = (entry) => entry.status === 'scheduled' && new Date(entry.date) < new Date();
const thumb = (entry) =>
  entry.post?.has_image
    ? el('img', { src: `/instagram/${entry.post.id}/image`, alt: '', loading: 'lazy' })
    : icon(entry.type);

function row(entry, note, pill) {
  const node = el(
    'button',
    { type: 'button', className: 'row', onclick: () => openEntry(entry) },
    el('span', { className: 'cover' }, thumb(entry)),
    el('span', { className: 'row-text' }, el('strong', { textContent: entry.title }), el('small', {}, note, pill ? el('span', { className: 'pill bad', textContent: pill }) : null))
  );
  node.dataset.type = entry.type;
  return node;
}

function stat(label, value, note, pill, tone = '') {
  return el(
    'div',
    { className: 'stat' },
    el('h2', { textContent: label }),
    el('strong', { textContent: value }),
    el('p', {}, pill ? el('span', { className: `pill ${tone}`, textContent: pill }) : null, note)
  );
}

function renderHome() {
  const all = entries();
  const now = new Date();
  const scheduled = all.filter((e) => e.status === 'scheduled').sort(byDate);
  const overdue = scheduled.filter(isOverdue);
  const upcoming = scheduled.filter((e) => !isOverdue(e));
  const week = upcoming.filter((e) => new Date(e.date) - now < 7 * DAY);

  $('home-date').textContent = format(now, { weekday: 'long', day: 'numeric', month: 'long' });
  const late = overdue.length ? `${overdue.length} ${overdue.length === 1 ? 'is' : 'are'} overdue` : '';
  const soon = week.length
    ? `${count(week.length, 'post')} ${week.length === 1 ? 'goes' : 'go'} out in the next 7 days`
    : 'Nothing goes out in the next 7 days';
  $('home-summary').textContent = all.length
    ? `${[soon, late].filter(Boolean).join(' and ')}.`
    : 'Nothing here yet. Choose New item to plan your first post.';
  $('side-overdue').hidden = !overdue.length;
  $('side-overdue').textContent = overdue.length;
  $('side-overdue').title = `${overdue.length} overdue`;

  const publishedIn = (offset) => {
    const from = new Date(now.getFullYear(), now.getMonth() + offset, 1);
    const to = new Date(now.getFullYear(), now.getMonth() + offset + 1, 1);
    return all.filter((e) => e.status === 'published' && new Date(e.date) >= from && new Date(e.date) < to).length;
  };
  const change = publishedIn(0) - publishedIn(-1);
  const ideas = all.filter((e) => e.status === 'idea').length;
  const drafts = all.filter((e) => e.status === 'draft').length;
  const liked = all.filter((e) => typeof e.post?.likes === 'number').sort((a, b) => b.post.likes - a.post.likes);
  const average = liked.length ? Math.round(liked.reduce((sum, e) => sum + e.post.likes, 0) / liked.length) : null;
  $('stats').replaceChildren(
    stat('Scheduled', scheduled.length, overdue.length ? 'past their date' : `${week.length} in the next 7 days`, overdue.length ? `${overdue.length} overdue` : '', 'bad'),
    stat('Published this month', publishedIn(0), 'vs last month', change ? `${change > 0 ? '+' : '−'}${Math.abs(change)}` : 'Same', change > 0 ? 'good' : change < 0 ? 'bad' : ''),
    stat('Ideas and drafts', ideas + drafts, `${count(ideas, 'idea')}, ${count(drafts, 'draft')}`),
    stat('Average likes', average ?? '–', average === null ? 'Sync Instagram to see this' : `across ${count(liked.length, 'post')}`)
  );

  const next = [...overdue, ...upcoming].slice(0, 5);
  $('next-note').textContent = [count(upcoming.length, 'post') + ' planned', overdue.length && `${overdue.length} overdue`].filter(Boolean).join(' · ');
  $('next').replaceChildren(
    ...(next.length
      ? next.map((e) => row(e, format(new Date(e.date), { weekday: 'short', day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }), isOverdue(e) ? 'Overdue' : ''))
      : [el('p', { className: 'quiet', textContent: 'Schedule a post and it shows up here.' })])
  );
  $('best').replaceChildren(
    ...(liked.length
      ? liked.slice(0, 5).map((e) => row(e, stats(e.post)))
      : [el('p', { className: 'quiet', textContent: 'Connect Instagram to see which posts people like most.' })])
  );

  renderChart(all, week.length, overdue.length);
  renderSidebar(all);
  renderCalendar(all);
}

// Weekly columns: published at the bottom, scheduled on top.
function renderChart(all, soon, late) {
  const now = new Date();
  const monday = new Date(now.getFullYear(), now.getMonth(), now.getDate() - ((now.getDay() + 6) % 7));
  const weeks = Array.from({ length: 8 }, (_, i) => {
    const at = (days) => new Date(monday.getFullYear(), monday.getMonth(), monday.getDate() + (i - 5) * 7 + days);
    const inside = all.filter((e) => e.date && new Date(e.date) >= at(0) && new Date(e.date) < at(7));
    return {
      from: at(0),
      to: at(6),
      current: i === 5,
      published: inside.filter((e) => e.status === 'published').length,
      scheduled: inside.filter((e) => e.status === 'scheduled').length,
    };
  });
  const sum = (key) => weeks.reduce((total, w) => total + w[key], 0);
  $('activity-total').textContent = `${sum('published')} published`;
  $('activity-planned').textContent = `and ${sum('scheduled')} scheduled`;
  $('activity-pill').textContent = late ? 'Behind' : soon ? 'On track' : 'Nothing this week';
  $('activity-pill').className = `pill ${late ? 'bad' : soon ? 'good' : ''}`;

  // An even top value keeps the middle grid line on a whole number.
  const top = Math.max(2, Math.ceil(Math.max(...weeks.map((w) => w.published + w.scheduled)) / 2) * 2);
  const short = (date) => format(date, { day: 'numeric', month: 'short' });
  $('chart').replaceChildren(
    ...[top, top / 2, 0].map((value) => {
      const line = el('span', { className: 'grid-line', textContent: value });
      line.style.setProperty('--at', value / top);
      line.setAttribute('aria-hidden', 'true');
      return line;
    }),
    el(
      'ul',
      { className: 'cols' },
      ...weeks.map((w) => {
        const text = `${count(w.published, 'post')} published, ${w.scheduled} scheduled`;
        const bar = (key) => {
          const node = el('i', { className: `is-${key}` });
          node.style.height = `${(w[key] / top) * 100}%`;
          return node;
        };
        const col = el(
          'li',
          { tabIndex: 0, className: w.current ? 'current' : '' },
          el('span', { className: 'bars' }, w.scheduled ? bar('scheduled') : null, w.published ? bar('published') : null),
          el('span', { className: 'label', textContent: w.current ? 'This week' : short(w.from) }),
          el('span', { className: 'tip' }, el('strong', { textContent: `${short(w.from)} to ${short(w.to)}` }), text)
        );
        col.setAttribute('aria-label', `Week of ${short(w.from)}: ${text}`);
        return col;
      })
    )
  );
}

function renderSidebar(all) {
  $('side-types').replaceChildren(
    ...Object.entries(TYPES).map(([type, label]) => {
      const node = el(
        'button',
        {
          type: 'button',
          onclick: () => {
            typeFilter = type;
            renderTimeline();
            showView('timeline');
          },
        },
        icon(type),
        el('span', { textContent: type === 'instagram' ? 'Instagram posts' : label }),
        el('small', { textContent: all.filter((e) => e.type === type).length })
      );
      node.dataset.type = type;
      return node;
    })
  );
  const recent = all.filter((e) => e.item).sort((a, b) => b.updated_at.localeCompare(a.updated_at)).slice(0, 4);
  $('recents-group').hidden = !recent.length;
  $('recents').replaceChildren(
    ...recent.map((e) => el('button', { type: 'button', title: e.title, onclick: () => openEntry(e) }, el('span', { textContent: e.title })))
  );
}

function renderCalendar(all) {
  const now = new Date();
  const byDay = Map.groupBy(all.filter((e) => e.date), (e) => dayKey(new Date(e.date)));
  const first = new Date(now.getFullYear(), now.getMonth() + monthOffset, 1);
  const length = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();
  $('month-name').textContent = format(first, { month: 'long', year: 'numeric' });
  const cells = [];
  for (let n = 1; n <= length; n++) {
    const date = new Date(first.getFullYear(), first.getMonth(), n);
    const key = dayKey(date);
    const list = byDay.get(key) ?? [];
    const cell = list.length
      ? el('button', { type: 'button', onclick: () => showDay(key) }, el('span', { textContent: n }))
      : el('div', {}, el('span', { textContent: n }));
    if (list.length) {
      const label = `${format(date, { dateStyle: 'long' })}: ${list.map((e) => e.title).join(', ')}`;
      cell.setAttribute('aria-label', label);
      cell.title = label;
      // Two types on one day share the cell.
      const types = [...new Set(list.map((e) => e.type))];
      cell.style.setProperty('--a', `var(--${types[0]})`);
      cell.style.setProperty('--b', `var(--${types[1] ?? types[0]})`);
    }
    if (key === dayKey(now)) cell.classList.add('now');
    // Weeks start on Monday.
    if (n === 1) cell.style.gridColumnStart = ((date.getDay() + 6) % 7) + 1;
    cells.push(cell);
  }
  $('days').replaceChildren(...cells);
}

// The day may be hidden by a filter, so filters are cleared before scrolling to it.
function showDay(key) {
  $('search').value = '';
  $('filter-status').value = '';
  typeFilter = '';
  renderTimeline();
  showView('timeline');
  const row = $(`day-${key}`);
  row.scrollIntoView({ block: 'center' });
  row.querySelector('.title').focus({ preventScroll: true });
}

function renderChips() {
  const all = entries();
  $('chips').replaceChildren(
    ...['', ...Object.keys(TYPES)].map((type) => {
      const n = type ? all.filter((e) => e.type === type).length : all.length;
      const chip = el(
        'button',
        {
          type: 'button',
          onclick: () => {
            typeFilter = type;
            renderTimeline();
            $('chips').querySelector('[aria-pressed=true]').focus();
          },
        },
        type ? icon(type) : null,
        `${TYPES[type] ?? 'Everything'} `,
        el('b', { textContent: n })
      );
      chip.dataset.type = type;
      chip.setAttribute('aria-pressed', String(type === typeFilter));
      return chip;
    })
  );
}

function renderTimeline() {
  renderChips();
  const query = $('search').value.trim().toLowerCase();
  const type = typeFilter;
  const status = $('filter-status').value;
  const direction = $('order').value === 'asc' ? 1 : -1;
  const filtered = Boolean(query || type || status);
  const visible = entries().filter(
    (e) =>
      (!type || e.type === type) &&
      (!status || e.status === status) &&
      (!query || `${e.title}\n${e.body}\n${e.tags}`.toLowerCase().includes(query))
  );
  const dated = visible
    .filter((e) => e.date)
    .sort((a, b) => direction * (Date.parse(a.date) - Date.parse(b.date)));

  const days = new Map();
  for (const entry of dated) {
    const key = dayKey(new Date(entry.date));
    days.set(key, [...(days.get(key) ?? []), entry]);
  }
  const today = dayKey(new Date());
  if (dated.length && !days.has(today)) days.set(today, []);
  const keys = [...days.keys()].sort((a, b) => direction * a.localeCompare(b));

  const out = [];
  let month = '';
  for (const key of keys) {
    const date = new Date(`${key}T00:00`);
    if (key.slice(0, 7) !== month) {
      month = key.slice(0, 7);
      out.push(el('h2', { textContent: format(date, { month: 'long', year: 'numeric' }) }));
    }
    const cards = days.get(key).map(card);
    if (!cards.length) cards.push(el('p', { className: 'quiet', textContent: 'Nothing for today' }));
    const day = el(
      'div',
      { className: key === today ? 'day is-today' : 'day' },
      el(
        'div',
        { className: 'date' },
        el('strong', { textContent: date.getDate() }),
        el('span', { textContent: key === today ? 'Today' : format(date, { weekday: 'short' }) })
      ),
      el('div', { className: 'cards' }, ...cards)
    );
    day.id = `day-${key}`;
    out.push(day);
  }
  if (!out.length) {
    out.push(
      el('p', {
        className: 'empty',
        textContent: filtered
          ? 'Nothing matches these filters.'
          : 'No dated content yet. Choose New item to add your first post, or sync Instagram.',
      })
    );
  }
  $('dated').replaceChildren(...out);
  $('today').disabled = !$(`day-${today}`);

  const undated = visible.filter((e) => !e.date).sort((a, b) => b.updated_at.localeCompare(a.updated_at));
  $('undated').replaceChildren(
    ...(undated.length
      ? undated.map(card)
      : [el('p', { className: 'quiet', textContent: 'Ideas and drafts without a date appear here.' })])
  );
}

function renderInstagram() {
  const { connected, username, syncedAt } = state.instagram;
  // Sample accounts have saved posts but no token, so the form waits behind a button.
  const sample = !connected && Boolean(username);
  $('connect').hidden = connected || (sample && $('go-live').getAttribute('aria-expanded') === 'false');
  $('go-live').hidden = !sample;
  $('sync').hidden = !connected;
  $('disconnect').hidden = !connected;
  $('ig-status').textContent = sample
    ? `@${username}, posts saved ${format(new Date(syncedAt), { dateStyle: 'medium' })}`
    : !connected
    ? 'Not connected'
    : syncedAt
      ? `@${username}, last synced ${format(new Date(syncedAt), { dateStyle: 'medium', timeStyle: 'short' })}`
      : `Connected to @${username}. Choose Sync now to bring in your posts.`;

  // Same order as an Instagram profile, with planned posts ahead of live ones.
  const tiles = entries()
    .filter((e) => e.date && (e.post || (e.type === 'instagram' && e.status !== 'published')))
    .sort((a, b) => Boolean(a.post) - Boolean(b.post) || Date.parse(b.date) - Date.parse(a.date))
    .map((entry) =>
      el(
        'button',
        { type: 'button', className: entry.post ? 'tile' : 'tile planned', onclick: () => openEntry(entry) },
        entry.post?.has_image
          ? el('img', { src: `/instagram/${entry.post.id}/image`, alt: entry.title, loading: 'lazy' })
          : el('span', { className: 'tile-title' }, icon(entry.type), entry.title),
        entry.post?.media_type === 'VIDEO' ? el('span', { className: 'play' }, icon('play')) : null,
        el('span', {
          className: 'tile-meta',
          textContent: [
            entry.post ? null : STATUSES[entry.status],
            format(new Date(entry.date), { day: 'numeric', month: 'short' }),
            entry.post && stats(entry.post),
          ].filter(Boolean).join(' · '),
        })
      )
    );
  $('grid').replaceChildren(
    ...(tiles.length
      ? tiles
      : [el('p', { className: 'empty', textContent: 'Planned and live Instagram posts appear here.' })])
  );
}

function render() {
  renderHome();
  renderTimeline();
  renderInstagram();
}

async function load() {
  state = await api('GET', '/api/content');
  render();
}

function goToToday() {
  $(`day-${dayKey(new Date())}`)?.scrollIntoView({ block: 'center' });
}

function updateLinkedFields() {
  const linked = Boolean(form.ig_post_id.value);
  form.status.disabled = linked;
  form.date.disabled = linked;
  if (linked) {
    form.status.value = 'published';
    form.date.value = localInput(state.posts.find((p) => String(p.id) === form.ig_post_id.value).posted_at);
  }
}

function paintEditor() {
  $('editor').dataset.type = form.type.value;
}

function showFormError(err) {
  $('form-error').textContent = err.message;
  const input = err.field && form.elements[err.field];
  if (!input) return;
  input.setAttribute('aria-invalid', 'true');
  input.focus();
}

function clearInvalid() {
  for (const input of form.querySelectorAll('[aria-invalid]')) input.removeAttribute('aria-invalid');
}

function openEditor(item = {}) {
  editingId = item.id ?? null;
  form.reset();
  clearInvalid();
  $('form-error').textContent = '';
  $('editor-title').textContent = editingId ? 'Edit item' : item.ig_post_id ? 'Save Instagram post as item' : 'New item';
  $('delete').hidden = !editingId;

  const taken = new Set(
    state.items.filter((i) => i.id !== editingId).map((i) => i.ig_post_id)
  );
  const free = state.posts.filter((p) => !taken.has(p.id));
  form.ig_post_id.replaceChildren(
    new Option('Not linked', ''),
    ...free.map(
      (p) => new Option(`${format(new Date(p.posted_at), { dateStyle: 'medium' })}: ${captionTitle(p).slice(0, 60)}`, p.id)
    )
  );
  $('link-field').hidden = !free.length;

  for (const key of ['title', 'body', 'url', 'tags', 'ig_post_id']) form[key].value = item[key] ?? '';
  form.type.value = item.type ?? 'blog';
  form.status.value = item.status ?? 'idea';
  form.date.value = item.date ? localInput(item.date) : '';
  updateLinkedFields();
  paintEditor();
  $('editor').showModal();
  form.title.focus();
}

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  const save = form.querySelector('[type=submit]');
  save.disabled = true;
  clearInvalid();
  $('form-error').textContent = '';
  try {
    const body = {};
    if (!form.title.value.trim()) throw fieldError('title', 'Add a title.');
    for (const key of ['title', 'type', 'status', 'body', 'url', 'tags', 'ig_post_id']) body[key] = form[key].value;
    if (form.date.validity.badInput) throw fieldError('date', 'Complete the date and time, or clear it.');
    body.date = form.date.value ? new Date(form.date.value).toISOString() : '';
    await api(editingId ? 'PUT' : 'POST', editingId ? `/api/items/${editingId}` : '/api/items', body);
    $('editor').close();
    await load();
    notify('Saved');
  } catch (err) {
    showFormError(err);
  } finally {
    save.disabled = false;
  }
});

$('delete').addEventListener('click', async () => {
  if (!confirm('Delete this item? This cannot be undone.')) return;
  try {
    await api('DELETE', `/api/items/${editingId}`);
    $('editor').close();
    await load();
    notify('Deleted');
  } catch (err) {
    $('form-error').textContent = err.message;
  }
});

$('sync').addEventListener('click', async () => {
  $('sync').disabled = true;
  $('sync').textContent = 'Syncing';
  try {
    const result = await api('POST', '/api/instagram/sync');
    await load();
    notify(`Synced ${count(result.count, 'Instagram post')}`);
  } catch (err) {
    notify(err.message);
  } finally {
    $('sync').textContent = 'Sync now';
    $('sync').disabled = false;
  }
});

$('connect').addEventListener('submit', async (event) => {
  event.preventDefault();
  const button = event.target.querySelector('button');
  button.disabled = true;
  $('connect-error').textContent = '';
  try {
    await api('PUT', '/api/instagram', { token: event.target.token.value });
    event.target.reset();
    await load();
    $('sync').click();
  } catch (err) {
    $('connect-error').textContent = err.message;
  } finally {
    button.disabled = false;
  }
});

$('go-live').addEventListener('click', () => {
  const open = $('go-live').getAttribute('aria-expanded') === 'false';
  $('go-live').setAttribute('aria-expanded', String(open));
  renderInstagram();
  if (open) $('connect').token.focus();
});

$('disconnect').addEventListener('click', async () => {
  if (!confirm('Disconnect Instagram? Synced posts leave this app. Your own items and your Instagram account are not changed.')) return;
  try {
    await api('DELETE', '/api/instagram');
    await load();
    notify('Instagram disconnected');
  } catch (err) {
    notify(err.message);
  }
});

function showView(name) {
  for (const button of document.querySelectorAll('[data-view]')) {
    const active = button.dataset.view === name;
    button.setAttribute('aria-pressed', String(active));
    $(button.dataset.view).hidden = !active;
    if (active) $('view-name').textContent = button.querySelector('span').textContent;
  }
  window.scrollTo({ top: 0, behavior: 'instant' });
}
for (const button of document.querySelectorAll('[data-view]')) {
  button.addEventListener('click', () => showView(button.dataset.view));
}

const addOptions = (select, options) =>
  select.append(...Object.entries(options).map(([value, label]) => new Option(label, value)));
addOptions($('filter-status'), STATUSES);
addOptions(form.type, TYPES);
addOptions(form.status, STATUSES);

for (const id of ['search', 'filter-status', 'order']) {
  $(id).addEventListener('input', renderTimeline);
}
form.type.addEventListener('change', paintEditor);
for (const [id, step] of [['month-back', -1], ['month-next', 1]]) {
  $(id).addEventListener('click', () => {
    monthOffset += step;
    renderCalendar(entries());
  });
}
$('weekdays').append(
  // 5 January 2026 was a Monday.
  ...Array.from({ length: 7 }, (_, i) => el('span', { textContent: format(new Date(2026, 0, 5 + i), { weekday: 'narrow' }) }))
);
form.ig_post_id.addEventListener('change', updateLinkedFields);
$('new').addEventListener('click', () => openEditor());
$('cancel').addEventListener('click', () => $('editor').close());
$('viewer-close').addEventListener('click', () => $('viewer').close());
// Removing the frame stops the video.
$('viewer').addEventListener('close', () => {
  if (!$('viewer').open) $('viewer-frame').replaceChildren();
});
// The account menu closes like a normal menu: on Escape, or on a click or focus elsewhere.
const account = $('account');
for (const type of ['click', 'focusin']) {
  document.addEventListener(type, ({ target }) => {
    if (!account.contains(target)) account.open = false;
  });
}
account.addEventListener('keydown', ({ key }) => {
  if (key !== 'Escape' || !account.open) return;
  account.open = false;
  account.querySelector('summary').focus();
});
$('today').addEventListener('click', goToToday);

// A message from the page before this one, such as a confirmed email.
if ($('notice').textContent) notify($('notice').textContent);
load().catch((err) => notify(err.message));
