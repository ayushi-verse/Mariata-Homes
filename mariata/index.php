<?php
require __DIR__ . '/includes/bootstrap.php';
if ($u = current_user()) {
    redirect(home_for($u));
}
$pageTitle = 'Welcome';
require __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="<?= h(url('assets/css/home.css')) ?>">

<!-- ============ Hero ============ -->
<section class="hero home-hero">
    <div class="hero-text">
        <p class="eyebrow">Mariata Homes charity</p>
        <h1>A safe place to stay while you get back on your feet.</h1>
        <p class="lead">Apply online for subsidised short-term accommodation. It takes about ten minutes, and our team reviews every application personally.</p>
        <div class="hero-actions">
            <a class="btn btn-accent btn-large" href="<?= h(url('register.php')) ?>">Start your application</a>
            <a class="btn btn-ghost-dark btn-large" href="<?= h(url('login.php')) ?>">I already have an account</a>
        </div>
        <ul class="trust-row" aria-label="Key points">
            <li>Free to apply</li>
            <li>Private &amp; secure</li>
            <li>Track your status online</li>
        </ul>
    </div>
    <div class="hero-art" aria-hidden="true">
        <svg viewBox="0 0 360 300" role="img">
            <circle cx="180" cy="150" r="130" fill="#eeedfb"/>
            <circle cx="290" cy="60" r="26" fill="#fbd3c2"/>
            <path d="M70 170 180 70l110 100v90a8 8 0 0 1-8 8H78a8 8 0 0 1-8-8z" fill="#fff" stroke="#c9ccf2" stroke-width="3" stroke-linejoin="round"/>
            <path d="M52 176 180 60l128 116" fill="none" stroke="#5c63b8" stroke-width="12" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="152" y="190" width="56" height="78" rx="8" fill="#fbd3c2"/>
            <circle cx="198" cy="232" r="4" fill="#7a3a22"/>
            <rect x="96" y="176" width="36" height="36" rx="6" fill="#dff2ec" stroke="#c9ccf2" stroke-width="2"/>
            <rect x="228" y="176" width="36" height="36" rx="6" fill="#dff2ec" stroke="#c9ccf2" stroke-width="2"/>
            <path d="M114 176v36M96 194h36M246 176v36M228 194h36" stroke="#c9ccf2" stroke-width="2"/>
        </svg>
    </div>
</section>

<!-- ============ How it works ============ -->
<section class="home-section" aria-labelledby="how-title">
    <div class="section-head">
        <p class="eyebrow">How it works</p>
        <h2 id="how-title">Three simple steps</h2>
        <p class="muted">You can stop and come back any time. Nothing is submitted until you review it and confirm.</p>
    </div>
    <ol class="how-grid">
        <li class="how-card">
            <span class="hc-num">1</span>
            <h3>Create an account</h3>
            <p>Choose a username and a password. That is all we need to get you started.</p>
        </li>
        <li class="how-card">
            <span class="hc-num">2</span>
            <h3>Tell us about you</h3>
            <p>Your personal details, a passport-style photo, any health conditions we should know about, and who referred you.</p>
        </li>
        <li class="how-card">
            <span class="hc-num">3</span>
            <h3>Review &amp; track</h3>
            <p>Check everything, confirm the declaration, then log in whenever you like to see your application status.</p>
        </li>
    </ol>
</section>

<!-- ============ Who it's for ============ -->
<section class="home-section home-band" aria-labelledby="who-title">
    <div class="band-inner">
        <div class="section-head left">
            <p class="eyebrow">Who can apply</p>
            <h2 id="who-title">Referred to us by someone who knows your situation</h2>
            <p class="muted">When you apply you tell us how you came to us, so the right support can follow.</p>
        </div>
        <ul class="chips">
            <li>Homelessness services</li>
            <li>Police</li>
            <li>Immigration</li>
            <li>Prison / probation</li>
            <li>Another organisation</li>
        </ul>
    </div>
</section>

<!-- ============ What you'll need ============ -->
<section class="home-section" aria-labelledby="need-title">
    <div class="section-head">
        <p class="eyebrow">Before you begin</p>
        <h2 id="need-title">What to have ready</h2>
    </div>
    <div class="need-grid">
        <div class="need-card">
            <h3>Your details</h3>
            <p>Full name, date of birth, and a phone number or email if you have one.</p>
        </div>
        <div class="need-card">
            <h3>A photograph</h3>
            <p>A clear passport-style photo. JPG or PNG, up to 2&nbsp;MB.</p>
        </div>
        <div class="need-card">
            <h3>Referral information</h3>
            <p>The organisation that referred you and its address, if it applies.</p>
        </div>
    </div>
</section>

<!-- ============ Privacy ============ -->
<section class="home-section privacy" aria-labelledby="privacy-title">
    <div class="privacy-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v5c0 4.5 3 8.2 7 10 4-1.8 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4"/></svg>
    </div>
    <div>
        <h2 id="privacy-title">Your information stays private</h2>
        <p class="muted">Passwords are never stored in plain text, your photograph is kept in a protected folder that only you and our administrators can open, and only authorised staff can see your application.</p>
    </div>
</section>

<!-- ============ Final call to action ============ -->
<section class="cta-final">
    <h2>Ready when you are.</h2>
    <p>Start now, it only takes about ten minutes.</p>
    <div class="hero-actions center">
        <a class="btn btn-accent btn-large" href="<?= h(url('register.php')) ?>">Start your application</a>
        <a class="btn btn-ghost btn-large" href="<?= h(url('login.php')) ?>">Log in</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
