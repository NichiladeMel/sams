<header class="ap09-heading"><div><h1>Notifications Center</h1><p>Recorded updates about your applications and admissions.</p></div><button type="button" class="btn btn-outline" id="ap09Refresh">Refresh</button></header>
<p class="ap09-info" role="note">The system does not store read/unread flags. Opening a notification does not mark it as read.</p>
<div class="ap09-metrics"><article class="ap09-box"><strong id="ap09Total">—</strong><span>Matching notifications</span></article><article class="ap09-box"><strong id="ap09Page">—</strong><span>Current page</span></article></div>
<form class="ap09-filters" id="ap09Filters" role="search">
  <label>Search <input id="ap09Search" type="search" placeholder="Event, child, message" maxlength="100"></label>
  <label>Category <select id="ap09Category"><option value="all">All categories</option><option value="applications">Applications</option><option value="admissions">Admissions</option><option value="appeals">Appeals</option><option value="other">Other</option></select></label>
  <label>Period <select id="ap09Period"><option value="all">All time</option><option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="year">This year</option></select></label>
  <button type="submit" class="btn btn-primary">Search</button>
</form>
<div id="ap09Error" class="ap09-error" hidden role="alert"></div>
<div class="ap09-notifications-layout"><section class="ap09-box" aria-labelledby="ap09ListTitle"><h2 id="ap09ListTitle">Recorded messages</h2><div id="ap09Items" aria-live="polite"><p>Loading…</p></div><footer class="ap09-pagination"><button type="button" id="ap09Prev" class="btn btn-outline">Previous</button><span id="ap09Pages">—</span><button type="button" id="ap09Next" class="btn btn-outline">Next</button></footer></section>
<section class="ap09-box" aria-labelledby="ap09DetailsTitle"><h2 id="ap09DetailsTitle">Notification details</h2><div id="ap09Detail">Select a notification to view the recorded message.</div><a id="ap09ApplicationLink" class="btn btn-outline" href="/applicant/applications" hidden>Open application</a></section></div>
