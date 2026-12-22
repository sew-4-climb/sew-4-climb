<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- NAVBAR CONDIVISA -->
<header class="header">
    <a href="index.php" class="logo">SEW 4 CLIMB</a>

    <nav class="main-nav">
        <a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">Chi Siamo</a>
        <a href="catalogo.php" class="<?= $current_page === 'catalogo.php' ? 'active' : '' ?>">Catalogo</a>
        <a href="donazioni.php" class="<?= $current_page === 'donazioni.php' ? 'active' : '' ?>">Donazioni Stoffe</a>
    </nav>

    <div class="nav-links">
        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true): ?>
            <a href="admin.php" style="color:var(--primary); font-weight:700;">Magazzino Admin</a>
        <?php endif; ?>

        <a href="cart.php" class="cart-icon" aria-label="Carrello">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            <?php if (!empty($_SESSION['cart'])): ?>
                <span class="cart-badge"><?= count($_SESSION['cart']) ?></span>
            <?php endif; ?>
        </a>

        <?php if (isset($_SESSION['user_email'])): ?>
            <a href="reset.php" style="color:#888;">Logout</a>
        <?php else: ?>
            <a href="login_google.php">Accedi</a>
        <?php endif; ?>

        <a href="configuratore.php" class="btn-nav">
            <span>Crea il tuo Sacchetto</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </a>
    </div>
</header>

<style>
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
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
    @media (max-width: 960px) {
        .header { padding: 12px 16px; flex-wrap: wrap; }
        .main-nav { order: 3; width: 100%; justify-content: center; gap: 18px; border-top: 1px solid rgba(0,0,0,0.06); padding-top: 10px; }
        .btn-nav { padding: 8px 14px; font-size: 0.82rem; }
    }
</style>