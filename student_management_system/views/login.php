<?php
/**
 * Login View (FR002 / SDD 3.5.1)
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Student Management System</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo (int) filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
</head>
<body class="login-body">
    <div class="login-wrapper">
        <div class="login-card">
            <div class="login-header">
                <div class="login-logo" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                </div>
                <h1>Student Management System</h1>
                <p class="login-subtitle">Sign in to your academic portal</p>
            </div>

            <div class="login-form-container">
                <?php if (!empty($flash)): ?>
                    <div class="alert alert-<?php echo escape($flash['type']); ?>" role="alert">
                        <?php echo escape($flash['message']); ?>
                    </div>
                <?php endif; ?>

                <form id="loginForm" method="POST" action="index.php?page=login" novalidate>
                    <?php echo csrfField(); ?>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-icon-wrap">
                            <span class="input-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="4" width="20" height="16" rx="2"/>
                                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                                </svg>
                            </span>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="name@example.edu"
                                value="<?php echo escape($emailInput ?? ''); ?>"
                                required
                                autocomplete="email"
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-icon-wrap">
                            <span class="input-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2"/>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                </svg>
                            </span>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                required
                                autocomplete="current-password"
                            >
                            <button
                                type="button"
                                id="togglePassword"
                                class="toggle-password-btn"
                                aria-label="Show or hide password"
                                title="Show or hide password"
                            >
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <p id="loginClientError" class="client-error" hidden></p>

                    <button type="submit" class="btn-primary btn-block">Sign In</button>
                </form>

                <p class="login-footer-note">Contact the administrator if you need account access.</p>
            </div>
        </div>
    </div>
    <script src="assets/js/main.js?v=<?php echo (int) filemtime(__DIR__ . '/../assets/js/main.js'); ?>"></script>
</body>
</html>
