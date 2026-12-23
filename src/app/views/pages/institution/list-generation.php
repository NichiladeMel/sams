            <main class="content">
                <div class="page-head">
                    <h1>List Generation</h1>
                    <p>
                        Generate the provisional and final admission lists
                        once quotas and interviews are complete.
                    </p>
                </div>

                <!-- Admission summary -->
                <div class="ia-dash-grid">
                    <div class="stat-card">
                        <div class="stat-card-left">
                            <span class="stat-label">Seat Capacity</span>
                            <span class="stat-number" id="iaListSeatCapacity">—</span>
                            <span class="stat-subtext" id="iaListSeatCapacityNote">Loading seat capacity…</span>
                        </div>

                        <div class="stat-icon-wrap blue">
                            <svg viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round"
                                 aria-hidden="true">
                                <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                            </svg>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-left">
                            <span class="stat-label">Applicants Ranked</span>
                            <span class="stat-number" id="iaListApplicantsRanked">—</span>
                            <span class="stat-subtext" id="iaListApplicantsRankedNote">Loading rankings…</span>
                        </div>

                        <div class="stat-icon-wrap green">
                            <svg viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round"
                                 aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Generation form: UI only -->
                <section class="panel" aria-labelledby="generateListTitle">
                    <div class="panel-header">
                        <h2 class="panel-title" id="generateListTitle">
                            Generate List
                        </h2>
                    </div>

                  <form class="onboard-form" id="iaListGenerationForm">
                    <div class="form-group">
                        <label for="list_quota">Quota Category</label>
                        <select id="list_quota" name="list_quota" required disabled>
                            <option value="">Loading categories…</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary" disabled>Preview Ranking</button>
                    <p id="iaRankingMessage" role="status"></p>
                    <div class="form-group">
                        <label for="iaRankingDraft">Save to draft</label>
                        <select id="iaRankingDraft" disabled>
                            <option value="">Select a saved draft</option>
                        </select>
                    </div>

                    <button id="iaSaveRanking" type="button" class="btn btn-primary" disabled>
                        Save Ranking to Draft
                    </button>
                    <p id="iaSaveRankingMessage" role="status"></p>
                </form>
                </section>

                <!-- List preview -->
                <section class="panel" aria-labelledby="generatedListsTitle">
                    <div class="panel-header">
                        <h2 class="panel-title" id="generatedListsTitle">
                            Generated Lists
                        </h2>
                    </div>

                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Rank</th>
                                <th scope="col">Application ID</th>
                                <th scope="col">Quota Category</th>
                                <th scope="col">Score</th>
                            </tr>
                        </thead>
                        <tbody id="iaRankingRows">
                            <tr>
                                <td colspan="4">Select a category and click Preview Ranking.</td>
                            </tr>
                        </tbody>
                    </table>
                </section>
                <section class="panel" aria-labelledby="savedDraftsTitle">
                    <h2 class="panel-title" id="savedDraftsTitle">Saved Draft Lists</h2>
                    <p id="iaListDraftStatus" role="status">Loading drafts…</p>

                    <form id="iaCreateListDraftForm" method="post">
                        <label for="iaDraftName">Draft name</label>
                        <input id="iaDraftName" name="list_name" type="text" maxlength="150" required>
                        <button type="submit" class="btn btn-primary" disabled>Create Draft</button>
                        <p id="iaCreateDraftMessage" role="status"></p>
                    </form>

                    <ul id="iaListDrafts"></ul>

                    <div id="iaSavedRankingPanel" hidden>
                        <h3 id="iaSavedRankingTitle">Saved Ranking</h3>
                        <p id="iaSavedRankingMessage" role="status"></p>

                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">Rank</th>
                                    <th scope="col">Application ID</th>
                                    <th scope="col">Quota Category</th>
                                    <th scope="col">Saved Score</th>
                                </tr>
                            </thead>
                            <tbody id="iaSavedRankingRows"></tbody>
                        </table>
                    </div>
                </section>

                <section class="panel" aria-labelledby="publishedListsTitle">
                <h2 class="panel-title" id="publishedListsTitle">Published Lists</h2>
                <p id="iaPublishedListStatus" role="status">Loading published lists…</p>

                <table class="data-table" id="iaPublishedListsTable"
                    aria-labelledby="publishedListsTitle" hidden>
                    <thead>
                        <tr>
                            <th scope="col">List ID</th>
                            <th scope="col">List Name</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody id="iaPublishedLists"></tbody>
                </table>

                <div id="iaPublishedRankingPanel" hidden>
                    <h3 id="iaPublishedRankingTitle">Published Ranking</h3>
                    <p id="iaPublishedRankingMessage" role="status"></p>

                    <table class="data-table" aria-labelledby="iaPublishedRankingTitle">
                        <thead>
                            <tr>
                                <th scope="col">Rank</th>
                                <th scope="col">Application ID</th>
                                <th scope="col">Quota Category</th>
                            </tr>
                        </thead>
                        <tbody id="iaPublishedRankingRows"></tbody>
                    </table>
                </div>
            </section>


            </main>
