<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- NAVBAR CONDIVISA -->
<header class="header">
    <button type="button" class="hamburger-btn" id="hamburgerBtn" onclick="toggleMobileHeaderMenu()" aria-label="Apri menu">
        <span></span>
        <span></span>
        <span></span>
    </button>

    <a href="index.php" class="logo">SEW 4 CLIMB</a>

    <nav class="main-nav" id="mainNav">
        <a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">Chi Siamo</a>
        <a href="catalogo.php" class="<?= $current_page === 'catalogo.php' ? 'active' : '' ?>">Catalogo</a>
        <a href="donazioni.php" class="<?= $current_page === 'donazioni.php' ? 'active' : '' ?>">Donazioni Stoffe</a>
        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true): ?>
            <a href="admin.php" class="mobile-only-link" style="color:#2c5e3b; font-weight:700;">Magazzino Admin</a>
        <?php endif; ?>
        <?php if (isset($_SESSION['user_email'])): ?>
            <a href="reset.php" class="mobile-only-link mobile-account-link">Logout</a>
        <?php else: ?>
            <a href="login_google.php" class="mobile-only-link mobile-account-link">Accedi</a>
        <?php endif; ?>
    </nav>

    <div class="nav-links">
        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true): ?>
            <a href="admin.php" class="desktop-only-link" style="color:var(--primary); font-weight:700;">Magazzino Admin</a>
        <?php endif; ?>

        <a href="cart.php" class="cart-icon" aria-label="Carrello">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            <?php if (!empty($_SESSION['cart'])): ?>
                <span class="cart-badge"><?= count($_SESSION['cart']) ?></span>
            <?php endif; ?>
        </a>

        <?php if (isset($_SESSION['user_email'])): ?>
            <a href="reset.php" class="desktop-only-link" style="color:#888;">Logout</a>
        <?php else: ?>
            <a href="login_google.php" class="desktop-only-link">Accedi</a>
        <?php endif; ?>

        <a href="catalogo.php" class="btn-nav">
            <span>Esplora il Catalogo</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </a>
    </div>
</header>

<script>
function toggleMobileHeaderMenu() {
    document.getElementById('mainNav').classList.toggle('mobile-open');
    document.getElementById('hamburgerBtn').classList.toggle('open');
}
</script>

<style>
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        width: 100%;
        padding: 16px 40px;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-bottom: 1px solid rgba(0,0,0,0.08);
        position: sticky;
        top: 0;
        z-index: 1000;
        gap: 20px;
    }
    .logo {
        font-size: 1.35rem;
        font-weight: 900;
        letter-spacing: 2px;
        color: #1a1a1a;
        text-decoration: none;
        white-space: nowrap;
    }
    .main-nav {
        display: flex;
        align-items: center;
        gap: 28px;
    }
    .main-nav a {
        text-decoration: none;
        color: #444;
        font-weight: 600;
        font-size: 0.95rem;
        position: relative;
        padding-bottom: 4px;
        transition: color 0.2s ease;
        white-space: nowrap;
    }
    .main-nav a:hover, .main-nav a.active {
        color: #2c5e3b;
        font-weight: 700;
    }
    .main-nav a.active::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: -2px;
        width: 100%;
        height: 2.5px;
        background: #2c5e3b;
        border-radius: 2px;
    }
    .nav-links {
        display: flex;
        align-items: center;
        gap: 18px;
        white-space: nowrap;
    }
    .nav-links a {
        text-decoration: none;
        color: #1a1a1a;
        font-weight: 600;
        font-size: 0.92rem;
    }
    .cart-icon {
        position: relative;
        display: flex;
        align-items: center;
        color: #1a1a1a;
        text-decoration: none;
    }
    .cart-badge {
        position: absolute;
        top: -8px;
        right: -10px;
        background: #e53935;
        color: white;
        border-radius: 50%;
        padding: 2px 6px;
        font-size: 0.7rem;
        font-weight: bold;
    }
    .btn-nav {
        background-color: #2c5e3b;
        color: white !important;
        padding: 10px 20px;
        border-radius: 30px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(44, 94, 59, 0.25);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .btn-nav:hover {
        background-color: #1e4228;
        transform: translateY(-2px);
    }
    .hamburger-btn {
        display: none;
        flex-direction: column;
        justify-content: center;
        gap: 5px;
        width: 36px;
        height: 36px;
        padding: 6px;
        background: transparent;
        border: 1px solid rgba(0,0,0,0.1);
        border-radius: 10px;
        cursor: pointer;
    }
    .hamburger-btn span {
        display: block;
        width: 100%;
        height: 2px;
        background: #1a1a1a;
        border-radius: 2px;
        transition: all 0.25s ease;
    }
    .hamburger-btn.open span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
    .hamburger-btn.open span:nth-child(2) { opacity: 0; }
    .hamburger-btn.open span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }
    .mobile-only-link { display: none; }
    @media (max-width: 960px) {
        .header {
            padding: 12px 16px;
            position: sticky;
            top: 0;
            display: grid;
            grid-template-columns: 40px 1fr 40px;
            align-items: center;
        }
        .hamburger-btn { display: flex; justify-self: start; }
        .logo { justify-self: center; font-size: 1.2rem; letter-spacing: 1.8px; }
        .nav-links { justify-self: end; gap: 0; }
        .btn-nav, .desktop-only-link { display: none !important; }
        .mobile-only-link { display: block; }
        .mobile-account-link {
            border-top: 1px solid rgba(0,0,0,0.08);
            margin-top: 6px;
            padding-top: 14px !important;
            color: #2c5e3b !important;
            font-weight: 700 !important;
        }
        .main-nav {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(12px);
            flex-direction: column;
            align-items: center;
            gap: 0;
            padding: 10px 0 18px;
            border-bottom: 1px solid rgba(0,0,0,0.08);
            box-shadow: 0 12px 24px rgba(0,0,0,0.08);
        }
        .main-nav.mobile-open { display: flex; }
        .main-nav a { width: 100%; text-align: center; padding: 12px 20px; font-size: 1rem; }
        .main-nav a.active::after { display: none; }
    }
</style>