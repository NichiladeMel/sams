<main class="content bm-management">
    <div class="page-head bm-management-heading">
        <div>
            <h1>Board Member Management</h1>
            <p>View and edit board members belonging to your institution.</p>
        </div>

        <a class="btn btn-primary bm-management-add"
           href="/institution/board-member-onboarding">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            Add Board Member
        </a>
    </div>

    <section class="panel bm-management-card" aria-labelledby="iaMembersTitle">
        <div class="bm-management-card-header">
            <h2 class="panel-title" id="iaMembersTitle">Board Members</h2>
            <p id="iaMembersMessage" role="status" aria-live="polite">
                Loading board members…
            </p>
        </div>

        <div class="bm-management-table-wrap" tabindex="0"
             role="region" aria-label="Board members table">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">NIC</th>
                        <th scope="col">Email</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody id="iaMembersTableBody"></tbody>
            </table>
        </div>

        <div class="action-buttons bm-management-pagination">
            <button type="button" class="btn bm-management-secondary"
                    id="iaMembersPrevious" disabled>
                Previous
            </button>
            <span id="iaMembersPageInfo"></span>
            <button type="button" class="btn bm-management-secondary"
                    id="iaMembersNext" disabled>
                Next
            </button>
        </div>
    </section>

    <section class="panel bm-management-card bm-management-editor"
             id="iaMemberEditPanel" aria-labelledby="iaMemberEditTitle"
             style="display: none;">
        <div class="bm-management-card-header">
            <h2 class="panel-title" id="iaMemberEditTitle">Edit Board Member</h2>
        </div>

        <div class="bm-management-edit-body">
            <p id="iaMemberEditMessage" role="status" aria-live="polite"></p>

            <form class="onboard-form" id="iaMemberEditForm">
                <div class="form-group">
                    <label for="iaMemberEditNic">NIC / Passport</label>
                    <input type="text" id="iaMemberEditNic" readonly>
                </div>

                <div class="form-group">
                    <label for="iaMemberEditName">Name</label>
                    <input type="text" id="iaMemberEditName" maxlength="100" required>
                </div>

                <div class="form-group">
                    <label for="iaMemberEditEmail">Email</label>
                    <input type="email" id="iaMemberEditEmail" maxlength="150" required>
                </div>

                <div class="form-group">
                    <label for="iaMemberEditPhone">Phone (optional)</label>
                    <input type="text" inputmode="tel" id="iaMemberEditPhone"
                           maxlength="10" pattern="0[0-9]{9}" placeholder="0771234567">
                </div>

                <div class="action-buttons bm-management-edit-actions">
                    <button type="button" class="btn bm-management-secondary"
                            id="iaMemberEditCancel">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary"
                            id="iaMemberEditSave">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </section>
</main>
