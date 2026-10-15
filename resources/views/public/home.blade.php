<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index,follow,max-image-preview:large">
    <meta name="description" content="MediCore is a clinic management system for patient records, appointments, consultations, prescriptions, pharmacy inventory, billing, and staff access.">
    <meta name="theme-color" content="#f7f8f7">
    <link rel="canonical" href="{{ route('home') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="MediCore">
    <meta property="og:title" content="MediCore Clinic Management System">
    <meta property="og:description" content="Manage clinic records, appointments, consultations, prescriptions, pharmacy inventory, and billing in one web application.">
    <meta property="og:url" content="{{ route('home') }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="MediCore Clinic Management System">
    <meta name="twitter:description" content="Clinic operations software for records, appointments, pharmacy, and billing.">
    <title>MediCore Clinic Management System | Clinic Operations Software</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <script type="application/ld+json">@json([
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'MediCore Clinic Management System',
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web browser',
        'url' => route('home'),
        'description' => 'Clinic management software for patient records, appointments, consultations, prescriptions, pharmacy inventory, billing, and staff access.',
        'featureList' => [
            'Patient records and medical history',
            'Appointment scheduling and doctor availability',
            'Consultations and prescriptions',
            'Pharmacy inventory and expiry tracking',
            'Invoices, payments, and reports',
            'Role-based staff access',
        ],
    ])</script>
    <style>
        :root { color-scheme: light; --mc-ink:#192321; --mc-muted:#596562; --mc-green:#147d78; --mc-border:#e2e8e5; --mc-soft:#f3f7f5; }
        body { background:#fff; color:var(--mc-ink); font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif; }
        .public-nav { border-bottom:1px solid var(--mc-border); background:#fff; }
        .public-brand { color:var(--mc-ink); font-weight:750; letter-spacing:-.03em; text-decoration:none; display:inline-flex; align-items:center; gap:.65rem; }
        .public-brand-mark { display:inline-grid; place-items:center; width:2rem; height:2rem; color:#fff; background:var(--mc-green); border-radius:.65rem; font-weight:800; }
        .public-hero { padding:5rem 0 4.5rem; background:linear-gradient(180deg,#f7f9f8 0%,#fff 100%); }
        .public-kicker { color:var(--mc-green); text-transform:uppercase; letter-spacing:.12em; font-size:.75rem; font-weight:750; }
        .public-title { max-width:760px; font-size:clamp(2.4rem,6vw,4.25rem); font-weight:780; line-height:1.04; letter-spacing:-.055em; }
        .public-lede { max-width:680px; color:var(--mc-muted); font-size:1.15rem; line-height:1.75; }
        .public-section { padding:4rem 0; }
        .public-section h2 { font-weight:750; letter-spacing:-.035em; }
        .public-answer { max-width:850px; color:var(--mc-muted); font-size:1.05rem; line-height:1.8; }
        .feature-card, .role-card, .faq-card { height:100%; border:1px solid var(--mc-border); border-radius:1rem; background:#fff; padding:1.35rem; }
        .feature-card h3, .role-card h3, .faq-card h3 { font-size:1rem; font-weight:720; }
        .feature-card p, .role-card p, .faq-card p { margin:0; color:var(--mc-muted); line-height:1.65; }
        .feature-number { display:inline-grid; place-items:center; width:2.2rem; height:2.2rem; border-radius:.7rem; background:var(--mc-soft); color:var(--mc-green); font-weight:750; margin-bottom:1rem; }
        .public-faq { background:#f7f9f8; }
        .public-footer { border-top:1px solid var(--mc-border); color:var(--mc-muted); }
        @media (max-width:575.98px) { .public-hero { padding:3.5rem 0; } .public-section { padding:3rem 0; } }
    </style>
</head>
<body>
<header class="public-nav">
    <nav class="container d-flex align-items-center justify-content-between py-3" aria-label="Main navigation">
        <a class="public-brand" href="{{ route('home') }}"><span class="public-brand-mark" aria-hidden="true">M</span><span>MediCore</span></a>
        <div class="d-flex align-items-center gap-3"><a class="link-secondary text-decoration-none" href="#features">Features</a><a class="btn btn-sm btn-outline-secondary" href="{{ route('login') }}">Staff sign in</a></div>
    </nav>
</header>

<main>
    <section class="public-hero">
        <div class="container">
            <p class="public-kicker mb-3">Clinic management system</p>
            <h1 class="public-title">Clinic operations, connected in one workspace.</h1>
            <p class="public-lede mt-4">MediCore is a web application for clinic teams to manage patient records, appointments, consultations, prescriptions, pharmacy stock, invoices, and staff access.</p>
            <div class="d-flex flex-wrap gap-2 mt-4"><a class="btn btn-primary btn-lg" href="{{ route('login') }}">Staff sign in</a>@if(config('medicore.public_registration'))<a class="btn btn-outline-secondary btn-lg" href="{{ route('register') }}">Create an account</a>@endif<a class="btn btn-link btn-lg text-decoration-none" href="#features">Explore features <span aria-hidden="true">↓</span></a></div>
        </div>
    </section>

    <section class="public-section" aria-labelledby="about-title">
        <div class="container">
            <p class="public-kicker">What is MediCore?</p>
            <h2 id="about-title" class="mt-2">A clinic management system for day-to-day care operations</h2>
            <p class="public-answer mt-3">MediCore brings administrative and clinical workflows into one role-based system. Clinic staff can coordinate appointments, keep patient and consultation records, issue prescriptions, manage medicine inventory, and record invoices and payments.</p>
        </div>
    </section>

    <section class="public-section pt-0" id="features" aria-labelledby="features-title">
        <div class="container">
            <p class="public-kicker">Core capabilities</p>
            <h2 id="features-title" class="mt-2 mb-4">Clinic workflows MediCore supports</h2>
            <div class="row g-3">
                <div class="col-md-6 col-lg-4"><article class="feature-card"><span class="feature-number">01</span><h3>Patient records</h3><p>Register patients and keep contact details, medical history, allergies, chronic conditions, and visit documents together.</p></article></div>
                <div class="col-md-6 col-lg-4"><article class="feature-card"><span class="feature-number">02</span><h3>Appointments and schedules</h3><p>Book and manage appointments using doctor availability, working hours, and appointment status.</p></article></div>
                <div class="col-md-6 col-lg-4"><article class="feature-card"><span class="feature-number">03</span><h3>Consultations and prescriptions</h3><p>Record consultation notes and diagnoses, then create prescriptions linked to the visit.</p></article></div>
                <div class="col-md-6 col-lg-4"><article class="feature-card"><span class="feature-number">04</span><h3>Pharmacy inventory</h3><p>Manage medicine batches, stock movements, expiry dates, and prescription dispensing.</p></article></div>
                <div class="col-md-6 col-lg-4"><article class="feature-card"><span class="feature-number">05</span><h3>Billing and payments</h3><p>Create invoices, record payments, track balances, and document refunds.</p></article></div>
                <div class="col-md-6 col-lg-4"><article class="feature-card"><span class="feature-number">06</span><h3>Reports and activity</h3><p>Review operational and financial reports, staff sign-in history, and audited account actions.</p></article></div>
            </div>
        </div>
    </section>

    <section class="public-section pt-0" aria-labelledby="roles-title">
        <div class="container">
            <p class="public-kicker">Access by role</p>
            <h2 id="roles-title" class="mt-2 mb-4">Built for clinic staff roles</h2>
            <div class="row g-3">
                <div class="col-sm-6 col-lg-3"><article class="role-card"><h3>Super Admin</h3><p>Manage staff access, permissions, clinic settings, reports, and audit history.</p></article></div>
                <div class="col-sm-6 col-lg-3"><article class="role-card"><h3>Doctor</h3><p>Work with assigned appointments, patient history, consultations, and prescriptions.</p></article></div>
                <div class="col-sm-6 col-lg-3"><article class="role-card"><h3>Receptionist</h3><p>Register patients, schedule appointments, and support clinic billing workflows.</p></article></div>
                <div class="col-sm-6 col-lg-3"><article class="role-card"><h3>Pharmacist</h3><p>Manage medicine inventory, stock, expiry tracking, and prescription dispensing.</p></article></div>
            </div>
        </div>
    </section>

    <section class="public-section public-faq" aria-labelledby="faq-title">
        <div class="container">
            <p class="public-kicker">Common questions</p>
            <h2 id="faq-title" class="mt-2 mb-4">MediCore, in brief</h2>
            <div class="row g-3">
                <div class="col-lg-6"><article class="faq-card"><h3>Which roles can sign in?</h3><p>Super Admins, doctors, receptionists, and pharmacists can sign in when their staff accounts are active and verified.</p></article></div>
                <div class="col-lg-6"><article class="faq-card"><h3>How are staff accounts created?</h3><p>A Super Admin can invite a staff member or approve an eligible verified account. Public registration is configurable and disabled by default.</p></article></div>
                <div class="col-lg-6"><article class="faq-card"><h3>Does MediCore include patient logins?</h3><p>The current application manages patient records through authorized clinic staff; it does not include a patient portal account role.</p></article></div>
                <div class="col-lg-6"><article class="faq-card"><h3>What database does MediCore use?</h3><p>This Laravel project is configured to use MySQL for application records. Database connection details are set in the deployment environment.</p></article></div>
            </div>
        </div>
    </section>
</main>

<footer class="public-footer py-4">
    <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2"><span>MediCore Clinic Management System</span><div class="d-flex gap-3"><a class="link-secondary" href="{{ route('terms') }}">Terms</a><a class="link-secondary" href="{{ route('privacy') }}">Privacy</a><a class="link-secondary" href="{{ route('login') }}">Staff sign in</a></div></div>
</footer>
</body>
</html>
