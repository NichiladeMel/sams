     <!-- Sidebar -->
        <aside class="sidebar">
            <div class="brand">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                SAMS
            </div>

            <div class="nav-label">MAIN MENU</div>

            <?php foreach ($menuItems as [$label, $url, $icon]): ?>
                <?php $active = $url === $currentPath; ?>
                <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"
                   class="nav-item<?= $active ? ' active' : '' ?>"
                   <?= $active ? 'aria-current="page"' : '' ?>>
                    <i class="icon fa-solid <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"
                       aria-hidden="true"></i>
                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>

            <div class="nav-label">ACCOUNT</div>

            <a href="#" class="nav-item" id="settingsNavBtn">
                <i class="icon fa-solid fa-gear" aria-hidden="true"></i>
                Settings
            </a>

            <a href="#" class="nav-item">
                <i class="icon fa-solid fa-circle-question" aria-hidden="true"></i>
                Help &amp; support
            </a>

            <div class="sidebar-spacer"></div>

            <div class="sidebar-footer">
                <a href="#" class="footer-user" id="profileFooterBtn">
                    <div class="footer-avatar js-admin-avatar">IA</div>
                    <div>
                        <div class="name js-admin-name">&nbsp;</div>
                        <div class="role js-admin-role">&nbsp;</div>
                    </div>
                </a>

                <a href="../../login.html" class="signout">
                    <i class="icon fa-solid fa-right-from-bracket"
                       aria-hidden="true"></i>
                    Sign out
                </a>
            </div>
        </aside>