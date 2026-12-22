<x-page :title="config('app.name')">
  <x-slot:head>
    <script type="module" src="{{ asset('app.js') }}?v={{ filemtime(public_path('app.js')) }}"></script>
  </x-slot:head>
  <div class="app">
  <aside class="side" aria-label="Sidebar">
    <p class="brand"><x-logo />{{ config('app.name') }}</p>
    <nav aria-label="Views">
      <button type="button" data-view="home" aria-pressed="true"><x-icon name="home" /><span>Home</span></button>
      <button type="button" data-view="timeline" aria-pressed="false"><x-icon name="calendar" /><span>Timeline</span><b id="side-overdue" hidden></b></button>
      <button type="button" data-view="instagram" aria-pressed="false"><x-icon name="instagram" /><span>Instagram</span></button>
    </nav>
    <section class="side-group" aria-labelledby="types-title">
      <h2 id="types-title">Content</h2>
      <div id="side-types"></div>
    </section>
    <section class="side-group" id="recents-group" aria-labelledby="recents-title">
      <h2 id="recents-title">Recents</h2>
      <div id="recents"></div>
    </section>
    <details class="account" id="account">
      <summary aria-label="Account: {{ auth()->user()->name }}">
        <b aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</b>
        <span>{{ auth()->user()->name }}</span>
        <x-icon name="down" />
      </summary>
      <div class="menu">
        <p><strong>{{ auth()->user()->name }}</strong>{{ auth()->user()->email }}</p>
        <a href="{{ route('password.change') }}"><x-icon name="lock" />Change password</a>
        <form method="post" action="{{ route('logout') }}">
          @csrf
          <button><x-icon name="out" />Log out</button>
        </form>
      </div>
    </details>
  </aside>

  <div class="work">
  <header class="top">
    <h1 id="view-name">Home</h1>
    <button type="button" class="primary" id="new"><x-icon name="plus" />New item</button>
  </header>

  <main id="home">
    <p class="home-date" id="home-date"></p>
    <p class="home-summary" id="home-summary"></p>
    <div class="stats" id="stats"></div>
    <div class="panels">
      <section class="panel" aria-labelledby="activity-title">
        <div class="panel-head">
          <h2 id="activity-title">Posting activity</h2>
          <span class="pill" id="activity-pill"></span>
        </div>
        <p class="quiet">Posts per week, from 5 weeks ago to 2 weeks ahead</p>
        <p class="figure"><strong id="activity-total"></strong> <span id="activity-planned"></span></p>
        <ul class="legend" aria-hidden="true"><li class="is-published">Published</li><li class="is-scheduled">Scheduled</li></ul>
        <div class="chart" id="chart"></div>
      </section>
      <section class="panel" aria-labelledby="next-title">
        <h2 id="next-title">Up next</h2>
        <p class="quiet" id="next-note"></p>
        <div class="rows" id="next"></div>
      </section>
      <section class="panel" aria-labelledby="month-name">
        <div class="month">
          <h2 id="month-name" aria-live="polite"></h2>
          <button type="button" id="month-back" aria-label="Previous month"><x-icon name="left" /></button>
          <button type="button" id="month-next" aria-label="Next month"><x-icon name="right" /></button>
        </div>
        <div id="weekdays" aria-hidden="true"></div>
        <div id="days"></div>
      </section>
      <section class="panel" aria-labelledby="best-title">
        <h2 id="best-title">Most liked posts</h2>
        <p class="quiet">From your Instagram</p>
        <div class="rows" id="best"></div>
      </section>
    </div>
  </main>

  <main id="timeline" hidden>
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
      <section class="waiting" aria-labelledby="undated-title">
        <h2 id="undated-title">Waiting for a date</h2>
        <div id="undated"></div>
      </section>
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
    <form id="connect" class="panel" novalidate>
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
  </div>
  </div>

  <p id="notice" role="status">{{ session('status') }}</p>

  <dialog id="viewer" aria-labelledby="viewer-title">
    <h2 id="viewer-title"></h2>
    <div id="viewer-frame"></div>
    <div class="viewer-bar">
      <p id="viewer-stats"></p>
      <button type="button" id="viewer-close">Close</button>
      <button type="button" id="viewer-edit"></button>
      <a class="primary" id="viewer-open" target="_blank" rel="noopener noreferrer">Watch on Instagram</a>
    </div>
  </dialog>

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
