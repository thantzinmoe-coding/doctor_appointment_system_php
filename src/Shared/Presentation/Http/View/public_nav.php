<?php
$activeNav = $activeNav ?? '';
$isLoggedIn = $isLoggedIn ?? false;
$profileImage = $profileImage ?? '/DAS/uploads/bx-user-circle.svg';
$showChatLink = $showChatLink ?? true;
?>
<nav class="das-navbar navbar navbar-expand-lg">
    <div class="container">
        <a class="das-brand" href="/DAS/Home">
            <span class="das-brand-mark"><i class="fa-solid fa-heart-pulse"></i></span>
            <span>
                DAS
                <span class="das-brand-sub" data-i18n="brand_tagline">Healthcare Made Simple</span>
            </span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#dasPublicNav" aria-controls="dasPublicNav" aria-expanded="false" aria-label="Toggle navigation">
            <i class="fa-solid fa-bars fs-5 text-dark"></i>
        </button>

        <div class="collapse navbar-collapse justify-content-between" id="dasPublicNav">
            <ul class="das-nav-links mx-lg-auto my-2 my-lg-0 flex-column flex-lg-row align-items-stretch align-items-lg-center">
                <li>
                    <a class="das-nav-link <?php echo $activeNav === 'home' ? 'active' : ''; ?>" href="/DAS/Home">
                        <i class="fa-solid fa-house"></i>
                        <span data-i18n="nav_home">Home</span>
                    </a>
                </li>
                <li>
                    <a class="das-nav-link <?php echo $activeNav === 'doctor' ? 'active' : ''; ?>" href="/DAS/doctor">
                        <i class="fa-solid fa-user-doctor"></i>
                        <span data-i18n="nav_doctors">Find Doctors</span>
                    </a>
                </li>
                <li>
                    <a class="das-nav-link <?php echo $activeNav === 'hospital' ? 'active' : ''; ?>" href="/DAS/hospital">
                        <i class="fa-solid fa-hospital"></i>
                        <span data-i18n="nav_hospitals">Find Hospitals</span>
                    </a>
                </li>
                <?php if ($isLoggedIn): ?>
                    <li>
                        <a class="das-nav-link <?php echo $activeNav === 'appointments' ? 'active' : ''; ?>" href="/DAS/view-appointment">
                            <i class="fa-solid fa-calendar-check"></i>
                            <span data-i18n="nav_appointments">My Appointments</span>
                        </a>
                    </li>
                <?php endif; ?>
                <li>
                    <a class="das-nav-link <?php echo $activeNav === 'emergency' ? 'active' : ''; ?> text-danger" href="/DAS/emergency">
                        <i class="fa-solid fa-truck-medical"></i>
                        <span data-i18n="nav_emergency">Emergency</span>
                    </a>
                </li>
                <?php if ($showChatLink): ?>
                    <li>
                        <a class="das-nav-link <?php echo $activeNav === 'chat' ? 'active' : ''; ?>" href="/DAS/chat">
                            <i class="fa-solid fa-comments"></i>
                            <span data-i18n="nav_chat">Live Chat</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="das-nav-actions justify-content-end mt-2 mt-lg-0">
                <div class="das-lang-toggle" role="group" aria-label="Language switcher">
                    <button type="button" class="das-lang-btn active" data-lang="en">EN</button>
                    <button type="button" class="das-lang-btn" data-lang="my">မြန်မာ</button>
                </div>

                <?php if ($isLoggedIn): ?>
                    <div class="dropdown">
                        <button class="das-avatar-btn dropdown-toggle" type="button" id="dasUserMenuBtn" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="<?php echo htmlspecialchars(\App\Shared\Application\Support\MediaUrl::withCacheBuster($profileImage)); ?>" onerror="this.src='/DAS/uploads/bx-user-circle.svg'" class="das-avatar" alt="Profile">
                            <span class="d-none d-sm-inline" data-i18n="nav_profile">Profile</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end das-dropdown-menu" aria-labelledby="dasUserMenuBtn">
                            <li>
                                <a class="dropdown-item" href="/DAS/profile">
                                    <i class="fa-regular fa-user text-muted"></i>
                                    <span data-i18n="nav_profile">My Profile</span>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="/DAS/view-appointment">
                                    <i class="fa-regular fa-calendar-check text-muted"></i>
                                    <span data-i18n="nav_appointments">My Appointments</span>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="#" id="logout" onclick="event.preventDefault(); DASUI.logout('/DAS/Home');">
                                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                                    <span data-i18n="nav_logout">Sign Out</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="/DAS/login" class="das-btn das-btn-primary das-btn-sm">
                        <i class="fa-solid fa-right-to-bracket"></i>
                        <span data-i18n="nav_login">Sign In</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
