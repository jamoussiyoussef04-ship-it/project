<aside class="sidebar-wrapper" id="sidebar">
    <a href="<?= is_admin() ? 'index.php?page=dashboard' : 'index.php?page=partenaires' ?>" class="sidebar-brand">
        <i class="bi bi-leaf-fill"></i>
        <span>GREEN TUNISIA</span>
    </a>
    <div class="flex-grow-1 overflow-y-auto">
        <?php if (is_admin()): ?>
        <div class="sidebar-menu-section">
            <div class="sidebar-menu-title">Administration</div>
            <ul class="sidebar-menu-list">
                <li class="sidebar-menu-item">
                    <a href="index.php?page=dashboard" class="sidebar-menu-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">
                        <i class="bi bi-grid-fill"></i><span>Tableau de bord</span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="index.php?page=users" class="sidebar-menu-link <?= str_starts_with($activePage, 'user') ? 'active' : '' ?>">
                        <i class="bi bi-person-lines-fill"></i><span>Utilisateurs</span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="index.php?page=roles" class="sidebar-menu-link <?= $activePage === 'roles' ? 'active' : '' ?>">
                        <i class="bi bi-shield-lock-fill"></i><span>Rôles</span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="index.php?page=statistics" class="sidebar-menu-link <?= $activePage === 'statistics' ? 'active' : '' ?>">
                        <i class="bi bi-bar-chart-fill"></i><span>Statistiques</span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="index.php?page=gestion_partenaires" class="sidebar-menu-link <?= $activePage === 'partenaires' ? 'active' : '' ?>">
                        <i class="bi bi-buildings"></i><span>Partenaires</span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="index.php?page=gestion_conventions" class="sidebar-menu-link <?= $activePage === 'conventions' ? 'active' : '' ?>">
                        <i class="bi bi-file-earmark-text"></i><span>Conventions</span>
                    </a>
                </li>
            </ul>
        </div>
        <?php else: ?>
        <div class="sidebar-menu-section">
            <div class="sidebar-menu-title">Espace public</div>
            <ul class="sidebar-menu-list">
                <li class="sidebar-menu-item"><a href="index.php?page=partenaires" class="sidebar-menu-link"><i class="bi bi-buildings"></i><span>Partenaires</span></a></li>
                <li class="sidebar-menu-item"><a href="index.php?page=conventions" class="sidebar-menu-link"><i class="bi bi-file-earmark-text"></i><span>Conventions</span></a></li>
            </ul>
        </div>
        <?php endif; ?>
    </div>
    <div class="sidebar-profile">
        <img src="assets/images/avatar.png" alt="" class="sidebar-profile-img">
        <div class="sidebar-profile-info">
            <div class="sidebar-profile-name"><?= e($_SESSION['user_name'] ?? '') ?></div>
            <div class="sidebar-profile-email"><?= e($_SESSION['role'] ?? '') ?></div>
        </div>
    </div>
</aside>
