<main class="content bm-onboarding">
    <div class="page-head">
        <h1>Board Member Onboarding</h1>
        <p>Register a new board member for your institution.</p>
    </div>

    <section class="panel bm-onboarding-card" aria-labelledby="bmOnboardingTitle">
        <div class="bm-onboarding-heading">
            <h2 id="bmOnboardingTitle">Board Member Details</h2>
        </div>

        <div class="bm-onboarding-body">
            <div id="iaOnboardAlert" role="status" aria-live="polite"
                 style="display: none;"></div>

            <div id="iaOnboardFormView">
                <form class="onboard-form" id="iaOnboardForm" method="post"
                      action="/api/institution/board-members">
                    <div class="form-group">
                        <label for="member_name">Board Member Name</label>
                        <input type="text" id="member_name" name="name" maxlength="100"
                               autocomplete="off" required>
                    </div>

                    <div class="form-group">
                        <label for="member_nic">NIC / Passport Number</label>
                        <input type="text" id="member_nic" name="nic"
                               minlength="5" maxlength="15" pattern="[A-Za-z0-9]{5,15}"
                               autocomplete="off" required>
                    </div>

                    <div class="form-group">
                        <label for="member_email">Email</label>
                        <input type="email" id="member_email" name="email" maxlength="150"
                               placeholder="member@example.com" autocomplete="off" required>
                    </div>

                    <div class="form-group">
                        <label for="member_phone">Phone (optional)</label>
                        <input type="tel" id="member_phone" name="phone" maxlength="10"
                               pattern="0[0-9]{9}" placeholder="0771234567" autocomplete="off">
                    </div>

                    <div class="auto-generated-note bm-onboarding-note">
                        <strong>Temporary Password</strong>
                        <p>A password will be generated when the board member is created.</p>
                    </div>

                    <div class="action-buttons bm-onboarding-actions">
                        <button type="submit" class="btn btn-primary" id="iaOnboardSubmitBtn">
                            Create Board Member
                        </button>
                    </div>
                </form>
            </div>

            <div id="iaOnboardSuccessView" style="display: none;">
                <dl class="bm-onboarding-credentials">
                    <div>
                        <dt>Board member</dt>
                        <dd id="iaCreatedMemberName"></dd>
                    </div>
                    <div>
                        <dt>Login NIC / Passport</dt>
                        <dd id="iaCreatedMemberNic"></dd>
                    </div>
                    <div>
                        <dt>Temporary password</dt>
                        <dd><code id="iaCreatedMemberPassword"></code></dd>
                    </div>
                </dl>

                <p class="bm-onboarding-help">
                    Copy this password now and share it privately with the member.
                    It will not be displayed again after leaving this page.
                    No email is sent by this step.
                </p>

                <div class="action-buttons bm-onboarding-actions">
                    <button type="button" class="btn btn-primary" id="iaOnboardAnotherBtn">
                        Create Another Board Member
                    </button>
                    <a class="btn bm-onboarding-secondary"
                       href="/institution/board-member-management">
                        View Board Members
                    </a>
                </div>
            </div>
        </div>
    </section>
</main>
