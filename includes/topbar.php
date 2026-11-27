<?php

if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/sessao.php';
}

$isAdm = isset($_SESSION['conta']['tipo']) && $_SESSION['conta']['tipo'] === 'ADM';

$ehAdministrador = $isAdm || (($_SESSION['conta']['tipo_original'] ?? '') === 'ADM');

$nomeUsuario = $_SESSION['conta']['nome'] ?? 'Usuário';

$labelPapelAtual   = $isAdm ? 'Administrador' : 'Estudante';
$labelTrocaPapel   = $isAdm ? 'Estudante'     : 'Administrador';
$linkTrocaPapel    = '../comuns/trocar-modo.php?modo=' . ($isAdm ? 'USER' : 'ADM');
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
    .topbar {
        position: relative;
        z-index: 100;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 24px;
        width: 100%;
        min-height: 76px;
        padding: 14px 30px;
        box-sizing: border-box;
        background: #ffffff;
        border-bottom: 1px solid #e8dfd7;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        visibility: visible;
        opacity: 1;
    }

    .topbar__right {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 20px;
        flex: 0 0 auto;
    }

    .topbar__role-wrapper {
        position: relative;
    }

    .topbar__role-button {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-height: 34px;
        padding: 6px 12px;
        border: 0;
        border-radius: 4px;
        background: #8b1e2d;
        color: #ffffff;
        cursor: pointer;
        font: 600 12px/1.2 'Inter', sans-serif;
    }

    .topbar__role-button:disabled {
        cursor: default;
        opacity: 1;
    }

    .topbar__role-button i {
        transition: transform 0.2s ease;
    }

    .topbar__role-wrapper.is-open .topbar__role-button i {
        transform: rotate(180deg);
    }

    .topbar__dropdown {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        z-index: 110;
        display: none;
        min-width: 170px;
        width: max-content;
        margin: 0;
        padding: 6px;
        list-style: none;
        background: #ffffff;
        border: 1px solid #e8dfd7;
        border-radius: 6px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.14);
    }

    .topbar__role-wrapper.is-open .topbar__dropdown {
        display: block;
    }

    .topbar__dropdown a {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 9px 12px;
        border-radius: 4px;
        color: #333333;
        text-decoration: none;
        font: 500 13px/1.2 'Inter', sans-serif;
        text-align: left;
        white-space: nowrap;
    }

    .topbar__dropdown a:hover {
        background: #f5efe6;
    }

    .topbar__profile {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 4px 6px;
        border-radius: 8px;
        color: #333333;
        text-decoration: none;
    }

    .topbar__profile:hover {
        background: #f5efe6;
    }

    .topbar__name {
        color: #333333;
        font: 500 14px/1.2 'Inter', sans-serif;
        white-space: nowrap;
    }

    .topbar__avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        flex: 0 0 40px;
        border-radius: 50%;
        background: #8b1e2d;
        color: #d4af37;
        font-size: 18px;
    }

    @media (max-width: 700px) {
        .topbar {
            align-items: stretch;
            flex-direction: column;
            gap: 12px;
            padding: 12px 16px;
        }

        .topbar__right {
            justify-content: space-between;
        }
    }
</style>

<header class="topbar" id="topbar" role="banner">
    <label>

    </label>

    <div class="topbar__right">
        <?php if ($ehAdministrador): ?>
        <div class="topbar__role-wrapper" id="topbarRoleWrapper">
            <button
                class="topbar__role-button"
                id="topbarRoleButton"
                type="button"
                aria-expanded="false"
                aria-controls="topbarRoleMenu"
            >
                <span><?= htmlspecialchars($labelPapelAtual) ?></span>
                <i class="fas fa-chevron-down" aria-hidden="true"></i>
            </button>

            <ul class="topbar__dropdown" id="topbarRoleMenu">
                <li>
                    <a href="<?= htmlspecialchars($linkTrocaPapel) ?>">
                        <i class="fas <?= $isAdm ? 'fa-user-graduate' : 'fa-user-shield' ?>" aria-hidden="true"></i>
                        <span>Ver como <?= htmlspecialchars($labelTrocaPapel) ?></span>
                    </a>
                </li>
            </ul>
        </div>
        <?php else: ?>
        <div class="topbar__role-wrapper">
            <button class="topbar__role-button" type="button" disabled aria-disabled="true">
                <span><?= htmlspecialchars($labelPapelAtual) ?></span>
            </button>
        </div>
        <?php endif; ?>

        <a class="topbar__profile" href="../comuns/perfil.php">
            <span class="topbar__name"><?= htmlspecialchars($nomeUsuario) ?></span>
            <span class="topbar__avatar" aria-hidden="true">
                <i class="fas fa-user"></i>
            </span>
        </a>
    </div>
</header>

<script>
(function () {
    function iniciarTopbar() {
        const wrapper = document.getElementById('topbarRoleWrapper');
        const button = document.getElementById('topbarRoleButton');

        if (!wrapper || !button) return;

        button.addEventListener('click', function (event) {
            event.stopPropagation();
            const aberto = wrapper.classList.toggle('is-open');
            button.setAttribute('aria-expanded', String(aberto));
        });

        document.addEventListener('click', function (event) {
            if (!wrapper.contains(event.target)) {
                wrapper.classList.remove('is-open');
                button.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                wrapper.classList.remove('is-open');
                button.setAttribute('aria-expanded', 'false');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciarTopbar);
    } else {
        iniciarTopbar();
    }
})();
</script>