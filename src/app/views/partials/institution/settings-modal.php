<!-- Settings modal -->
    <div class="settings-overlay" id="settingsOverlay">
        <div class="settings-modal" role="dialog" aria-modal="true"
             aria-labelledby="settingsModalTitle">

            <div class="settings-modal-head">
                <h2 id="settingsModalTitle">Settings</h2>
                <button class="settings-modal-close" id="settingsModalClose"
                        type="button" aria-label="Close">
                    <svg class="icon" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="m18 6-12 12M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <div class="settings-tabs">
                <button class="settings-tab-btn active"
                        data-settings-tab="profile" type="button">Profile</button>
                <button class="settings-tab-btn"
                        data-settings-tab="security" type="button">Security</button>
                <button class="settings-tab-btn"
                        data-settings-tab="notifications" type="button">Notifications</button>
            </div>

            <div class="settings-modal-body">

                <div class="settings-tab-panel active" data-settings-panel="profile">
                    <div class="settings-section">
                        <div class="settings-section-head">
                            <h3>Profile details</h3>
                            <button class="settings-edit-btn" id="settingsEditProfile"
                                    type="button" aria-label="Edit profile">
                                <svg class="icon" viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="2"
                                     stroke-linecap="round" stroke-linejoin="round"
                                     aria-hidden="true">
                                    <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path>
                                </svg>
                            </button>
                        </div>

                        <div id="settingsProfileView">
                            <?php foreach ([
                                ['Role', 'settingsRoleValue'],
                                ['Name', 'settingsNameValue'],
                                ['Email', 'settingsEmailValue'],
                                ['Phone', 'settingsPhoneValue'],
                            ] as [$label, $id]): ?>
                                <div class="settings-field">
                                    <span class="settings-field-label">
                                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="settings-field-value"
                                          id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">&mdash;</span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="settingsProfileForm" style="display: none;">
                            <div class="settings-form-row">
                                <label for="settingsName">Name</label>
                                <input type="text" id="settingsName" placeholder="Your full name">
                            </div>
                            <div class="settings-form-row">
                                <label for="settingsEmail">Email</label>
                                <input type="email" id="settingsEmail" placeholder="you@example.com">
                            </div>
                            <div class="settings-form-row">
                                <label for="settingsPhone">Phone</label>
                                <input type="text" id="settingsPhone" placeholder="07XXXXXXXX">
                            </div>
                            <div class="settings-form-actions">
                                <button class="settings-btn-primary"
                                        id="settingsSaveProfile" type="button">Save changes</button>
                                <button class="settings-btn-secondary"
                                        id="settingsCancelProfile" type="button">Cancel</button>
                                <span class="settings-form-message"
                                      id="settingsProfileMessage"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="settings-tab-panel" data-settings-panel="security">
                    <div class="settings-section">
                        <h3>Change password</h3>
                        <div class="settings-form-row">
                            <label for="settingsCurrentPassword">Current password</label>
                            <input type="password" id="settingsCurrentPassword"
                                   autocomplete="current-password">
                        </div>
                        <div class="settings-form-row">
                            <label for="settingsNewPassword">New password</label>
                            <input type="password" id="settingsNewPassword"
                                   autocomplete="new-password">
                        </div>
                        <div class="settings-form-row">
                            <label for="settingsConfirmPassword">Confirm new password</label>
                            <input type="password" id="settingsConfirmPassword"
                                   autocomplete="new-password">
                        </div>
                        <div class="settings-form-actions">
                            <button class="settings-btn-primary"
                                    id="settingsChangePassword" type="button">Change password</button>
                            <span class="settings-form-message" id="settingsPasswordMessage"></span>
                        </div>
                    </div>
                </div>

                <div class="settings-tab-panel" data-settings-panel="notifications">
                    <div class="settings-section">
                        <h3>Notifications</h3>
                        <div class="settings-field">
                            <span class="settings-field-label">Email notifications</span>
                            <button class="settings-toggle on" data-settings-toggle="email"
                                    type="button" aria-label="Email notifications"
                                    aria-pressed="true"></button>
                        </div>
                        <div class="settings-field">
                            <span class="settings-field-label">Desktop notifications</span>
                            <button class="settings-toggle" data-settings-toggle="desktop"
                                    type="button" aria-label="Desktop notifications"
                                    aria-pressed="false"></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="settings-modal-foot">
                <button id="settingsModalDone" type="button">Close</button>
            </div>
        </div>
    </div>