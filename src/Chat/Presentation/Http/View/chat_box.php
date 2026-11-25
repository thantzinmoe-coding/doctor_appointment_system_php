<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DAS Healthcare — Live Chat Support</title>
    <?php require dirname(__DIR__, 4) . '/Shared/Presentation/Http/View/head_assets.php'; ?>
    <link rel="stylesheet" href="/DAS/assets/css/chat.css?v=9">
</head>
<body>
    <nav class="das-navbar navbar navbar-expand-lg">
        <div class="container">
            <a class="das-brand" href="/DAS/Home">
                <span class="das-brand-mark"><i class="fa-solid fa-heart-pulse"></i></span>
                <span>DAS <span class="das-brand-sub" data-i18n="brand_tagline">Healthcare Made Simple</span></span>
            </a>
            <div class="das-nav-actions">
                <div class="das-lang-toggle" role="group" aria-label="Language switcher">
                    <button type="button" class="das-lang-btn active" data-lang="en">EN</button>
                    <button type="button" class="das-lang-btn" data-lang="my">မြန်မာ</button>
                </div>
                <a href="/DAS/Home" class="das-btn das-btn-secondary das-btn-sm">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span data-i18n="emg_back_home">Back to Home</span>
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4 py-md-5">
        <div class="chat-container">
            <div class="chat-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="chat-status-dot"></span>
                    <div>
                        <div class="fw-bold" data-i18n="nav_chat">Live Chat</div>
                        <small class="opacity-75">Hospital &amp; Patient Support</small>
                    </div>
                </div>
                <span class="badge bg-white bg-opacity-25 rounded-pill px-3 py-2">Live</span>
            </div>

            <div class="chat-box" id="chat-box">
                <div class="p-3 rounded-3 border bg-white das-skeleton-item" style="max-width: 62%;">
                    <div class="das-skeleton das-skeleton-line xs mb-2" style="width: 90px;"></div>
                    <div class="das-skeleton das-skeleton-line" style="width: 100%;"></div>
                </div>
                <div class="p-3 rounded-3 border bg-white das-skeleton-item" style="max-width: 48%;">
                    <div class="das-skeleton das-skeleton-line xs mb-2" style="width: 90px;"></div>
                    <div class="das-skeleton das-skeleton-line" style="width: 100%;"></div>
                </div>
                <div class="p-3 rounded-3 border bg-white das-skeleton-item" style="max-width: 74%;">
                    <div class="das-skeleton das-skeleton-line xs mb-2" style="width: 90px;"></div>
                    <div class="das-skeleton das-skeleton-line" style="width: 100%;"></div>
                </div>
            </div>

            <div class="chat-input">
                <input type="text" id="username" class="form-control" placeholder="Your name...">
                <input type="text" id="message" class="form-control" placeholder="Type a message..." onkeypress="handleKeyPress(event)">
                <button type="button" id="chatSendBtn" class="das-btn das-btn-primary" onclick="sendMessage()">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>Send</span>
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/DAS/assets/js/das-ui.js?v=9"></script>
    <script src="/DAS/assets/js/chat.js?v=9"></script>
</body>
</html>
