<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Application System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<header class="navbar">
    <a href="index.php" class="logo">Job<span>Application.</span></a>

    <nav>
        <a href="#home">Home</a>
        <a href="#about">About</a>
        <a href="#jobs">Opportunities</a>
    </nav>

    <div class="nav-buttons">
        <a href="login.php" class="login-btn">Login</a>
        <a href="register.php" class="register-btn">Get Started</a>
    </div>
</header>

<section class="hero" id="home">
    <div class="hero-content">
        <span class="eyebrow">YOUR NEXT OPPORTUNITY STARTS HERE</span>

        <h1>Find the job.<br>
            Build your <span>future.</span>
        </h1>

        <p>
            Discover exciting career opportunities, apply with confidence,
            and take the next step toward your professional future.
        </p>

        <div class="hero-buttons">
            <a href="register.php" class="primary-btn">Explore Opportunities →</a>
            <a href="#about" class="secondary-btn">Learn More</a>
        </div>

        <div class="hero-note">
            <span>✓</span> Simple application process
            <span>✓</span> Track your applications
        </div>
    </div>

    <div class="hero-visual">
        <img src="assets/images/hero.jpg" alt="Professional working in an office">
        <div class="floating-card">
            <div class="check-icon">✓</div>
            <div>
                <strong>Your future awaits</strong>
                <small>Start your application today</small>
            </div>
        </div>
    </div>
</section>

<section class="stats">
    <div>
        <h2>01</h2>
        <p>Create your account</p>
    </div>
    <div>
        <h2>02</h2>
        <p>Discover opportunities</p>
    </div>
    <div>
        <h2>03</h2>
        <p>Apply and track progress</p>
    </div>
</section>

<section class="about-section" id="about">
    <div class="section-heading">
        <span class="eyebrow">WHY CHOOSE US</span>
        <h2>Your career journey,<br>made <span>simpler.</span></h2>
        <p>Everything you need to manage your job application journey in one place.</p>
    </div>

    <div class="feature-grid">
        <div class="feature-card">
            <img src="assets/images/team.jpg" alt="Team working together">
            <div class="feature-text">
                <span>01 / DISCOVER</span>
                <h3>Explore opportunities</h3>
                <p>Find job opportunities that match your interests and skills.</p>
            </div>
        </div>

        <div class="feature-card">
            <img src="assets/images/interview.jpg" alt="Professional job interview">
            <div class="feature-text">
                <span>02 / APPLY</span>
                <h3>Apply with confidence</h3>
                <p>Submit your applications through a simple and organized process.</p>
            </div>
        </div>

        <div class="feature-card">
            <img src="assets/images/career.jpg" alt="Career opportunities">
            <div class="feature-text">
                <span>03 / GROW</span>
                <h3>Track your progress</h3>
                <p>Keep up with your application status from your account.</p>
            </div>
        </div>
    </div>
</section>

<section class="cta" id="jobs">
    <div>
        <span class="eyebrow">TAKE THE NEXT STEP</span>
        <h2>Your next chapter<br>starts with one click.</h2>
        <p>Create your account and start exploring opportunities.</p>
        <a href="register.php" class="cta-button">Create Your Account →</a>
    </div>
    <img src="assets/images/office.jpg" alt="Modern office workspace">
</section>

<footer>
    <a href="index.php" class="logo">Job<span>Application.</span></a>
    <p>Connecting people with opportunities.</p>
    <small>© 2026 Job Application System. All rights reserved.</small>
</footer>

</body>
</html>