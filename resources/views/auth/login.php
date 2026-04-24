<?php

declare(strict_types=1);

$companyName = app_company_name();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Login - ICP Business Suite</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-blue-900: #122a42;
            --sidebar-blue-800: #163650;
            --sidebar-blue-700: #1b4465;
            --sidebar-blue-600: #144d7f;
            --sidebar-blue-500: #1d649d;
            --sidebar-blue-100: #eaf2fa;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            height: 100%;
            font-family: 'Poppins', sans-serif;
            background: #ededed;
            color: #141414;
            -webkit-font-smoothing: antialiased;
        }

        body {
            padding: 8px;
            background: var(--sidebar-blue-100);
        }

        .page-shell {
            min-height: calc(100vh - 16px);
        }

        .login-frame {
            min-height: calc(100vh - 16px);
            border: 1px solid #c8d6e5;
            border-radius: 10px;
            overflow: hidden;
            display: grid;
            grid-template-columns: minmax(54%, 1fr) minmax(46%, 520px);
            background: #ffffff;
        }

        .hero-panel {
            position: relative;
            overflow: hidden;
            background-image:
                linear-gradient(180deg, rgba(12, 38, 62, 0.22) 0%, rgba(18, 42, 66, 0.7) 100%),
                url('https://images.unsplash.com/photo-1534237710431-e2fc698436d0?auto=format&fit=crop&w=1700&q=80');
            background-size: cover;
            background-position: center;
        }

        .hero-panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 28% 36%, rgba(29, 100, 157, 0.42), transparent 56%);
        }

        .hero-copy {
            position: absolute;
            z-index: 2;
            left: 64px;
            right: 68px;
            bottom: 186px;
        }

        .hero-copy h2 {
            margin: 0;
            color: #f4f7f8;
            font-size: clamp(34px, 3.15vw, 50px);
            line-height: 1.07;
            font-weight: 700;
            letter-spacing: -0.02em;
            text-shadow: 0 14px 34px rgba(0, 0, 0, 0.46);
        }

        .hero-rings {
            position: absolute;
            left: -118px;
            bottom: -118px;
            width: 312px;
            height: 312px;
            border: 2px solid rgba(255, 255, 255, 0.66);
            border-radius: 50%;
            z-index: 2;
        }

        .hero-rings::before,
        .hero-rings::after {
            content: '';
            position: absolute;
            border: 2px solid rgba(255, 255, 255, 0.58);
            border-radius: 50%;
        }

        .hero-rings::before {
            inset: 19px;
        }

        .hero-rings::after {
            inset: 38px;
        }

        .form-panel {
            position: relative;
            background: linear-gradient(180deg, #ffffff 0%, #f4f9ff 100%);
            padding: 18px 66px 40px 102px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            overflow: hidden;
        }

        .form-panel::before {
            content: '';
            position: absolute;
            z-index: 0;
            left: -146px;
            top: -44px;
            bottom: -44px;
            width: 246px;
            background: #f0f6fd;
            border-radius: 56% 44% 62% 38% / 34% 58% 42% 66%;
            box-shadow: inset -18px 0 26px rgba(20, 77, 127, 0.08);
        }

        .form-panel > * {
            position: relative;
            z-index: 1;
        }

        .menu-btn {
            width: 28px;
            height: 20px;
            position: absolute;
            right: 24px;
            top: 18px;
            border: none;
            background: transparent;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 4px;
            padding: 0;
            pointer-events: none;
        }

        .menu-btn span {
            display: block;
            height: 2px;
            margin-left: auto;
            background: var(--sidebar-blue-700);
            border-radius: 999px;
        }

        .menu-btn span:nth-child(1),
        .menu-btn span:nth-child(3) {
            width: 18px;
        }

        .menu-btn span:nth-child(2) {
            width: 12px;
        }

        .form-wrap {
            width: min(100%, 355px);
            margin: 0 auto;
        }

        .form-wrap h1 {
            margin: 0 0 24px;
            font-size: clamp(44px, 4.2vw, 58px);
            line-height: 0.92;
            letter-spacing: -0.03em;
            font-weight: 700;
            color: var(--sidebar-blue-900);
        }

        .alert {
            margin-bottom: 12px;
            padding: 9px 11px;
            border-radius: 6px;
            font-size: 12px;
            line-height: 1.35;
        }

        .alert-success {
            color: #155724;
            background: #e7f6ea;
            border: 1px solid #b9e2c0;
        }

        .alert-error {
            color: #7f1d1d;
            background: #fdeeee;
            border: 1px solid #f5c2c2;
        }

        .signin-form {
            display: grid;
            gap: 12px;
        }

        .field-group label {
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
            font-weight: 500;
            color: #27425a;
        }

        .field-group input {
            width: 100%;
            height: 38px;
            padding: 0 12px;
            border: 1px solid #b8cada;
            border-radius: 5px;
            font-family: inherit;
            font-size: 12px;
            color: #13253a;
            background: #fbfdff;
            outline: none;
            transition: border-color .18s, box-shadow .18s;
        }

        .field-group input:focus {
            border-color: var(--sidebar-blue-500);
            box-shadow: 0 0 0 2px rgba(29, 100, 157, 0.18);
        }

        .field-group input::placeholder {
            color: #7b8ea2;
        }

        .input-wrap {
            position: relative;
        }

        .field-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            width: 16px;
            height: 10px;
            border: 1.4px solid #597a98;
            border-radius: 10px / 6px;
            transform: translateY(-50%);
        }

        .field-icon::after {
            content: '';
            position: absolute;
            width: 4px;
            height: 4px;
            border-radius: 50%;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            background: #597a98;
        }

        .utility-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: -2px;
            font-size: 11px;
            color: #36516a;
        }

        .remember {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
        }

        .remember input[type="checkbox"] {
            margin: 0;
            width: 12px;
            height: 12px;
            accent-color: var(--sidebar-blue-600);
        }

        .forgot-link {
            color: var(--sidebar-blue-600);
            text-decoration: none;
        }

        .forgot-link:hover {
            text-decoration: underline;
        }

        .primary-btn {
            height: 40px;
            border: none;
            border-radius: 5px;
            background: linear-gradient(135deg, var(--sidebar-blue-600), var(--sidebar-blue-500));
            color: #ffffff;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            transition: filter .16s ease;
        }

        .primary-btn:hover {
            filter: brightness(1.06);
        }

        .auth-footnote {
            margin-top: 16px;
            text-align: center;
            font-size: 11px;
            color: #5e7892;
        }

        .panel-rings {
            position: absolute;
            right: -86px;
            bottom: -96px;
            width: 252px;
            height: 252px;
            border-radius: 50%;
            border: 2px solid var(--sidebar-blue-600);
            opacity: 0.95;
        }

        .panel-rings::before,
        .panel-rings::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            border: 2px solid var(--sidebar-blue-600);
        }

        .panel-rings::before {
            inset: 13px;
        }

        .panel-rings::after {
            inset: 26px;
        }

        @media (max-width: 1120px) {
            .form-panel {
                padding: 16px 44px 36px 78px;
            }

            .hero-copy {
                left: 44px;
                right: 44px;
                bottom: 150px;
            }
        }

        @media (max-width: 920px) {
            body {
                padding: 0;
                background: #f2f8ff;
            }

            .login-frame {
                min-height: 100vh;
                border: none;
                border-radius: 0;
                grid-template-columns: 1fr;
            }

            .hero-panel {
                min-height: 320px;
                order: 2;
            }

            .hero-copy {
                left: 28px;
                right: 24px;
                bottom: 34px;
            }

            .hero-copy h2 {
                font-size: clamp(26px, 8vw, 38px);
            }

            .hero-rings {
                width: 230px;
                height: 230px;
                left: -94px;
                bottom: -94px;
            }

            .form-panel {
                padding: 16px 20px 26px;
                justify-content: flex-start;
            }

            .form-panel::before {
                display: none;
            }

            .form-wrap {
                margin-top: 20px;
                width: 100%;
            }

            .form-wrap h1 {
                margin-bottom: 18px;
            }

            .panel-rings {
                width: 170px;
                height: 170px;
                right: -54px;
                bottom: -58px;
            }
        }
    </style>
</head>
<body>
    <div class="page-shell">
        <main class="login-frame">
            <section class="hero-panel" aria-hidden="true">
                <div class="hero-copy">
                    <h2>
                        <?= e($companyName) ?>
                        <br>delivering fast and stable connectivity
                        <br>for homes and businesses
                    </h2>
                </div>
                <div class="hero-rings"></div>
            </section>

            <section class="form-panel">
                <button class="menu-btn" type="button" aria-hidden="true" tabindex="-1">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <div class="form-wrap">
                    <h1>Welcome<br>Back</h1>

                    <?php if (isset($success) && is_string($success) && $success !== ''): ?>
                        <div class="alert alert-success"><?= e($success) ?></div>
                    <?php endif; ?>

                    <?php if (isset($error) && is_string($error) && $error !== ''): ?>
                        <div class="alert alert-error"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="post" action="/login" autocomplete="off" class="signin-form">
                        <?= $csrf_field ?>

                        <div class="field-group">
                            <label for="email">Email</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                required
                                placeholder="Enter your email"
                                value="<?= e((string) ($old_email ?? '')) ?>"
                                autocomplete="username"
                            >
                        </div>

                        <div class="field-group">
                            <label for="password">Password</label>
                            <div class="input-wrap">
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    required
                                    minlength="8"
                                    maxlength="72"
                                    placeholder="Enter your password"
                                    autocomplete="current-password"
                                >
                                <span class="field-icon" aria-hidden="true"></span>
                            </div>
                        </div>

                        <div class="utility-row">
                            <label class="remember">
                                <input type="checkbox" name="remember_me" value="1">
                                Remember me
                            </label>
                            <a class="forgot-link" href="#">Forgot Password</a>
                        </div>

                        <button type="submit" class="primary-btn">Sign in</button>
                    </form>

                    <p class="auth-footnote">&copy; <?= date('Y') ?> <?= e($companyName) ?></p>
                </div>

                <div class="panel-rings" aria-hidden="true"></div>
            </section>
        </main>
    </div>
</body>
</html>