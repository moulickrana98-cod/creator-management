<x-page :title="config('app.name')">
  <x-slot:head>
    <script type="module" src="{{ asset('app.js') }}?v={{ filemtime(public_path('app.js')) }}"></script>
  </x-slot:head>
  <header>
    <h1 class="brand">{{ config('app.name') }}</h1>
    <nav aria-label="Views">
      <button type="button" data-view="timeline" aria-pressed="true"><svg class="icon" aria-hidden="true"><use href="#i-calendar"/></svg>Timeline</button>
      <button type="button" data-view="instagram" aria-pressed="false"><svg class="icon" aria-hidden="true"><use href="#i-instagram"/></svg>Instagram</button>
    </nav>
    <button type="button" class="primary" id="new"><svg class="icon" aria-hidden="true"><use href="#i-plus"/></svg>New item</button>
    <details class="account" id="account">
      <summary aria-label="Account: {{ auth()->user()->name }}">
        <b aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</b>
        <span>{{ auth()->user()->name }}</span>
        <svg class="icon" aria-hidden="true"><use href="#i-down"/></svg>
      </summary>
      <div class="menu">
        <p><strong>{{ auth()->user()->name }}</strong>{{ auth()->user()->email }}</p>
        <a href="{{ route('password.change') }}"><svg class="icon" aria-hidden="true"><use href="#i-lock"/></svg>Change password</a>
        <form method="post" action="{{ route('logout') }}">
          @csrf
          <button><svg class="icon" aria-hidden="true"><use href="#i-out"/></svg>Log out</button>
        </form>
      </div>
    </details>
  </header>

  <main id="timeline">
    <section class="hero" aria-label="Overview">
      <div class="next">
        <p id="next-when"></p>
        <h2 id="next-title"></h2>
        <button type="button" class="primary" id="next-open">Open it</button>
        <dl>
          <div><dt>Scheduled</dt><dd id="n-scheduled"></dd></div>
          <div><dt>Published</dt><dd id="n-published"></dd></div>
          <div><dt>Ideas and drafts</dt><dd id="n-ideas"></dd></div>
        </dl>
      </div>
      <div class="calendar">
        <div class="month">
          <h2 id="month-name" aria-live="polite"></h2>
          <button type="button" id="month-back" aria-label="Previous month">&larr;</button>
          <button type="button" id="month-next" aria-label="Next month">&rarr;</button>
        </div>
        <div id="weekdays" aria-hidden="true"></div>
        <div id="days"></div>
      </div>
    </section>
    <div class="chips" id="chips" role="group" aria-label="Type"></div>
    <div class="filters">
      <input type="search" id="search" placeholder="Search titles, notes, tags" aria-label="Search">
      <select id="filter-status" aria-label="Status"><option value="">All statuses</option></select>
      <select id="order" aria-label="Order">
        <option value="asc">Oldest first</option>
        <option value="desc">Newest first</option>
      </select>
      <button type="button" id="today">Go to today</button>
    </div>
    <div class="columns">
      <section id="dated" aria-label="Dated content"></section>
      <aside aria-labelledby="undated-title">
        <h2 id="undated-title">Waiting for a date</h2>
        <div id="undated"></div>
      </aside>
    </div>
  </main>

  <main id="instagram" hidden>
    <div class="ig-bar">
      <div>
        <h2>Your Instagram grid</h2>
        <p id="ig-status"></p>
      </div>
      <div class="ig-actions">
        <button type="button" id="go-live" aria-expanded="false" aria-controls="connect">Connect live account</button>
        <button type="button" id="disconnect">Disconnect</button>
        <button type="button" id="sync">Sync now</button>
      </div>
    </div>
    <div class="ig-body">
    <form id="connect" novalidate>
      <h2>Bring in your posts</h2>
      <label>Instagram access token
        <input type="password" name="token" autocomplete="off" maxlength="2000">
        <small>Needs a Business or Creator account. Create the token at
          <a href="https://developers.facebook.com/apps" target="_blank" rel="noopener noreferrer">Meta for Developers</a>
          with the instagram_business_basic permission. It is stored encrypted.</small>
      </label>
      <p id="connect-error" class="error" role="alert"></p>
      <button class="primary">Connect Instagram</button>
    </form>
    <div id="grid"></div>
    </div>
  </main>

  <p id="notice" role="status">{{ session('status') }}</p>

  <dialog id="editor" aria-labelledby="editor-title">
    <form id="form" novalidate>
      <h2 id="editor-title"></h2>
      <label>Title <input name="title" autocomplete="off" maxlength="255" required></label>
      <div class="pair">
        <label>Type <select name="type"></select></label>
        <label>Status <select name="status"></select></label>
      </div>
      <label>Date and time <input name="date" type="datetime-local" min="2000-01-01T00:00" max="2100-12-31T23:59"></label>
      <label>Content or notes <textarea name="body" rows="5" maxlength="200000"></textarea></label>
      <label>Link <input name="url" type="url" placeholder="https://" maxlength="2048"></label>
      <label>Tags <input name="tags" placeholder="Separate with commas" autocomplete="off" maxlength="500"></label>
      <label id="link-field">Instagram post <select name="ig_post_id"></select>
        <small>Linking marks the item as published and uses the post's date.</small>
      </label>
      <div class="actions">
        <p id="form-error" class="error" role="alert"></p>
        <button type="button" id="delete" class="danger">Delete</button>
        <button type="button" id="cancel">Cancel</button>
        <button type="submit" class="primary">Save</button>
      </div>
    </form>
  </dialog>
</x-page>
