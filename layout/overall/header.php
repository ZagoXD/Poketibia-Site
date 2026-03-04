<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pokemon Nathso - Official Server</title>

    <!-- Design & Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Stylesheets -->
    <link rel="stylesheet" href="layout/css/style.css?v=1.0.2" type="text/css">
    <link rel="shortcut icon" href="templates/images/xy.ico" type="image/x-icon">

    <!-- Legacy compatibility (minimal) -->
    <script type="text/javascript" src="public/js/jquery-1.4.2.min.js"></script>
    <script type="text/javascript" src="public/js/system.js"></script>
</head>

<body>
    <img id="myBg" src="templates/images/img/bg.jpg" alt="" aria-hidden="true">

    <header class="site-header">
        <nav class="container">
            <button class="site-header__toggle" aria-label="Menu">
                <span></span><span></span><span></span>
            </button>

            <ul id="main-menu" class="site-header__menu">
                <li><a href="index"><i class="fa fa-home"></i> INÍCIO</a></li>
                <li><a href="downloads"><i class="fa fa-download"></i> DOWNLOADS</a></li>
                <li><a href="highscores"><i class="fa fa-trophy"></i> RANKING</a></li>
                <li><a href="myaccount"><i class="fa fa-user"></i> MINHA CONTA</a></li>
                <li><a href="onlinelist"><i class="fa fa-circle text-success"></i> ONLINE</a></li>
                <li><a href="buypoints"><i class="fa fa-shopping-cart"></i> COMPRAR PONTOS</a></li>
                <li><a href="topdonates"><i class="fa fa-star"></i> TOP DOAÇÕES</a></li>
                <li><a href="register"><i class="fa fa-user-plus"></i> REGISTRAR</a></li>
                <li><a href="login"><i class="fa fa-sign-in"></i> LOGIN</a></li>
            </ul>

            <button id="theme-toggle" class="theme-toggle" title="Alternar Tema">
                <i class="fa fa-moon"></i>
            </button>
        </nav>
    </header>

    <script>
        // Theme Management
        (function () {
            const body = document.body;
            const themeToggle = document.getElementById('theme-toggle');
            const themeIcon = themeToggle.querySelector('i');
            const bgImage = document.getElementById('myBg');

            function setTheme(theme, save = true) {
                if (theme === 'light') {
                    body.classList.add('light-theme');
                    themeIcon.classList.remove('fa-moon');
                    themeIcon.classList.add('fa-sun');
                    bgImage.src = 'templates/images/img/bg.jpg';
                } else {
                    body.classList.remove('light-theme');
                    themeIcon.classList.remove('fa-sun');
                    themeIcon.classList.add('fa-moon');
                    bgImage.src = 'templates/images/img/bg-dark.jpg';
                }
                if (save) localStorage.setItem('theme', theme);
            }

            // Initialize Theme
            const savedTheme = localStorage.getItem('theme');
            const systemPrefersLight = window.matchMedia('(prefers-color-scheme: light)').matches;

            if (savedTheme) {
                setTheme(savedTheme, false);
            } else if (systemPrefersLight) {
                setTheme('light', false);
            } else {
                setTheme('dark', false); // Default
            }

            themeToggle.addEventListener('click', () => {
                const isLight = body.classList.contains('light-theme');
                setTheme(isLight ? 'dark' : 'light');
            });
        })();
    </script>

    <div class="main">
        <div class="leftPane">
            <div id="main">