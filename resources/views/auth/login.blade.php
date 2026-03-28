<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SEO Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Syne:wght@400;500;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #09090f;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* Background orbs */
        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            pointer-events: none;
        }
        .orb-1 {
            width: 500px;
            height: 500px;
            background: rgba(99, 60, 255, 0.18);
            top: -10%;
            left: -5%;
        }
        .orb-2 {
            width: 400px;
            height: 400px;
            background: rgba(0, 210, 140, 0.12);
            bottom: -5%;
            right: -5%;
        }
        .orb-3 {
            width: 300px;
            height: 300px;
            background: rgba(255, 90, 120, 0.08);
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        /* Grid overlay */
        .grid-overlay {
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.025) 1px, transparent 1px);
            background-size: 40px 40px;
            -webkit-mask-image: radial-gradient(ellipse at center, rgba(0,0,0,0.6) 0%, transparent 70%);
            mask-image: radial-gradient(ellipse at center, rgba(0,0,0,0.6) 0%, transparent 70%);
            pointer-events: none;
        }

        /* Content layer */
        .content {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 2rem 1rem;
            width: 100%;
        }

        /* Pulse animation for badge dot */
        @keyframes pulse-dot {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }

        /* Badge pill */
        .badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 999px;
            border: 1px solid rgba(99, 60, 255, 0.4);
            background: rgba(99, 60, 255, 0.1);
            padding: 6px 16px;
            margin-bottom: 1.5rem;
        }
        .badge-pill-text {
            font-family: 'DM Sans', sans-serif;
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #a78bfa;
        }
        .badge-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #a78bfa;
            animation: pulse-dot 2s infinite;
        }

        /* Logo icon */
        .logo-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: linear-gradient(135deg, #6330ff, #4f46e5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }

        /* Product name */
        .product-name {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 2.2rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: -0.03em;
            line-height: 1.1;
            text-align: center;
        }

        /* Tagline */
        .tagline {
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 300;
            color: rgba(255, 255, 255, 0.4);
            letter-spacing: 0.02em;
            text-align: center;
            margin-top: 6px;
        }

        /* Login card */
        .login-card {
            max-width: 540px;
            width: 100%;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 2.5rem;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            margin-top: 2rem;
        }

        /* Card header */
        .card-heading {
            font-family: 'Syne', sans-serif;
            font-size: 1.15rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: -0.02em;
        }
        .card-subtext {
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 300;
            color: rgba(255, 255, 255, 0.4);
            margin-top: 4px;
        }
        .card-header {
            margin-bottom: 1.75rem;
        }

        /* Error alert */
        .error-alert {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .error-alert svg {
            width: 16px;
            height: 16px;
            color: #f87171;
            flex-shrink: 0;
        }
        .error-alert p {
            font-size: 13px;
            font-weight: 400;
            color: #fca5a5;
        }

        /* Google button */
        .google-btn {
            display: flex;
            width: 100%;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 13px 20px;
            border-radius: 12px;
            background: #ffffff;
            border: none;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 500;
            color: #1a1a2e;
            letter-spacing: -0.01em;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s, transform 0.15s;
        }
        .google-btn:hover {
            background: #f0f0f5;
            transform: translateY(-1px);
        }
        .google-btn:active {
            transform: translateY(0);
        }

        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 1.75rem 0;
        }
        .divider-line {
            flex: 1;
            height: 1px;
            background: rgba(255, 255, 255, 0.07);
        }
        .divider-text {
            font-family: 'DM Sans', sans-serif;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: rgba(255, 255, 255, 0.25);
            white-space: nowrap;
        }

        /* Features grid */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
        }
        .feature-card {
            padding: 14px 10px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.06);
            text-align: center;
        }
        .feature-icon {
            font-size: 20px;
            display: block;
            margin-bottom: 8px;
        }
        .feature-label {
            font-family: 'DM Sans', sans-serif;
            font-size: 11px;
            color: rgba(255, 255, 255, 0.35);
            line-height: 1.3;
        }

        /* Consent text */
        .consent-text {
            font-family: 'DM Sans', sans-serif;
            font-size: 11px;
            font-weight: 300;
            color: rgba(255, 255, 255, 0.25);
            text-align: center;
            line-height: 1.6;
            margin-top: 1.75rem;
        }
        .consent-text a {
            color: rgba(99, 60, 255, 0.8);
            text-decoration: none;
        }
        .consent-text a:hover {
            color: rgba(99, 60, 255, 1);
        }

        /* Stat strip */
        .stat-strip {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-top: 2.5rem;
            position: relative;
            z-index: 1;
        }
        .stat-item {
            text-align: center;
        }
        .stat-number {
            font-family: 'Syne', sans-serif;
            font-size: 1.1rem;
            font-weight: 700;
            color: #fff;
            display: block;
        }
        .stat-label {
            font-family: 'DM Sans', sans-serif;
            font-size: 11px;
            color: rgba(255, 255, 255, 0.3);
            display: block;
            margin-top: 2px;
        }
        .stat-divider {
            width: 1px;
            height: 32px;
            background: rgba(255, 255, 255, 0.08);
            align-self: center;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .features-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .stat-strip {
                gap: 1rem;
            }
            .stat-number {
                font-size: 1rem;
            }
            .stat-label {
                font-size: 10px;
            }
            .login-card {
                padding: 1.75rem;
            }
            .product-name {
                font-size: 1.6rem;
            }
        }
    </style>
</head>
<body>
    <!-- Background effects -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
    <div class="grid-overlay"></div>

    <!-- Content -->
    <div class="content">

        <!-- Section 1: Logo Area -->
        <div class="badge-pill">
            <span class="badge-dot"></span>
            <span class="badge-pill-text">AI-Powered SEO</span>
        </div>

        <div class="logo-icon">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 18L9 13L13 17L20 8"/>
                <circle cx="20" cy="8" r="2" fill="#a78bfa" stroke="none"/>
            </svg>
        </div>

        <h1 class="product-name">SEO Platform</h1>
        <p class="tagline">Search intelligence, reimagined</p>

        <!-- Section 2: Login Card -->
        <div class="login-card">
            @if(session('error'))
                <div class="error-alert">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    <p>{{ session('error') }}</p>
                </div>
            @endif

            <div class="card-header">
                <h2 class="card-heading">Welcome</h2>
                <p class="card-subtext">Sign in to access your SEO dashboard</p>
            </div>

            <a href="{{ route('auth.google') }}" class="google-btn">
                <svg width="18" height="18" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 01-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                Continue with Google
            </a>

            <div class="divider">
                <div class="divider-line"></div>
                <span class="divider-text">connects with</span>
                <div class="divider-line"></div>
            </div>

            <div class="features-grid">
                <div class="feature-card">
                    <span class="feature-icon">&#x1F4CA;</span>
                    <span class="feature-label">AI Content Optimization</span>
                </div>
                <div class="feature-card">
                    <span class="feature-icon">&#x1F4C8;</span>
                    <span class="feature-label">Analytics GA4</span>
                </div>
                <div class="feature-card">
                    <span class="feature-icon">&#x26A1;</span>
                    <span class="feature-label">PageSpeed</span>
                </div>
                <div class="feature-card">
                    <span class="feature-icon">&#x1F50D;</span>
                    <span class="feature-label">AI Keywords Analysis</span>
                </div>
            </div>

            <p class="consent-text">
                By continuing, you agree to our <a href="#">Terms</a> and <a href="#">Privacy Policy</a>.<br>
                We only access data you explicitly authorize.
            </p>
        </div>

        <!-- Section 3: Stat Strip -->
        <div class="stat-strip">
            <div class="stat-item">
                <span class="stat-number">12k+</span>
                <span class="stat-label">Sites audited</span>
            </div>
            <div class="stat-divider"></div>
            <div class="stat-item">
                <span class="stat-number">4.2M</span>
                <span class="stat-label">Keywords tracked</span>
            </div>
            <div class="stat-divider"></div>
            <div class="stat-item">
                <span class="stat-number">98%</span>
                <span class="stat-label">Uptime SLA</span>
            </div>
        </div>

    </div>
</body>
</html>
