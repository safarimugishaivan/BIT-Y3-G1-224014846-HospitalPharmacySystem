<?php
declare(strict_types=1);
?>
<section class="landing">
    <div class="landing-hero">
        <div class="hero-copy">
            <span class="eyebrow">Hospital Pharmacy Platform</span>
            <h1>Safer medicine management,<br>from prescription to dispense.</h1>
            <p class="hero-lead">
                Coordinate prescriptions, inventory, patients, and dispensing in one secure
                workspace built for hospital pharmacy teams.
            </p>
            <div class="hero-actions">
                <a class="btn hero-primary" href="<?= BASE_URL ?>/index.php?page=login">Sign in to the system</a>
                <a class="btn-quiet" href="<?= BASE_URL ?>/index.php?page=register">Create a patient account <span aria-hidden="true">&rarr;</span></a>
            </div>
        </div>

        <div class="hero-panel" aria-label="Pharmacy workflow preview">
            <div class="panel-heading">
                <div>
                    <span class="panel-label">Today's overview</span>
                    <strong>Pharmacy operations</strong>
                </div>
                <span class="status-dot">Active</span>
            </div>
            <div class="workflow-list">
                <div class="workflow-item">
                    <span class="workflow-icon prescription-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M8 3h8M12 3v18M6 7h12M7 21h10"/></svg>
                    </span>
                    <div>
                        <strong>Prescriptions</strong>
                        <span>Review and validate orders</span>
                    </div>
                    <span class="workflow-arrow" aria-hidden="true">&rarr;</span>
                </div>
                <div class="workflow-item">
                    <span class="workflow-icon inventory-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M4 7l8-4 8 4-8 4-8-4zm0 0v10l8 4 8-4V7M12 11v10"/></svg>
                    </span>
                    <div>
                        <strong>Medicine inventory</strong>
                        <span>Track stock and restocking</span>
                    </div>
                    <span class="workflow-arrow" aria-hidden="true">&rarr;</span>
                </div>
                <div class="workflow-item">
                    <span class="workflow-icon dispense-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M9 12l2 2 4-4M5 4h14v16H5z"/></svg>
                    </span>
                    <div>
                        <strong>Dispensing</strong>
                        <span>Record secure handovers</span>
                    </div>
                    <span class="workflow-arrow" aria-hidden="true">&rarr;</span>
                </div>
            </div>
        </div>
    </div>

    <div class="feature-strip" aria-label="System highlights">
        <article>
            <span class="feature-number">01</span>
            <div>
                <h2>Role-based access</h2>
                <p>Purpose-built workflows for administrators, pharmacists, doctors, and patients.</p>
            </div>
        </article>
        <article>
            <span class="feature-number">02</span>
            <div>
                <h2>Accurate inventory</h2>
                <p>Keep medicine quantities and availability visible across the pharmacy team.</p>
            </div>
        </article>
        <article>
            <span class="feature-number">03</span>
            <div>
                <h2>Complete records</h2>
                <p>Maintain clear prescription and dispensing history for consistent care.</p>
            </div>
        </article>
    </div>
</section>
