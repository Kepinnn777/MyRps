<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123b74">
    <title>RPS Booking - Selamat Datang</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            color: #fff;
        }

        .landing {
            position: relative;
            display: flex;
            min-height: 100vh;
            min-height: 100svh;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            padding: clamp(1.5rem, 5vw, 3.5rem);
            isolation: isolate;
            background: #123b74 url("uploads/rps-landing.png") center 48% / cover no-repeat;
            text-align: center;
        }

        .landing::before {
            position: absolute;
            z-index: -1;
            inset: 0;
            background: linear-gradient(180deg, rgb(7 26 54 / 38%), rgb(7 26 54 / 8%) 40%, rgb(7 26 54 / 64%));
            content: "";
        }

        .brand {
            align-self: flex-start;
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-shadow: 0 2px 12px rgb(0 0 0 / 30%);
        }

        .intro {
            margin: auto 0;
            padding: 3rem 0 1rem;
            text-shadow: 0 2px 18px rgb(0 0 0 / 45%);
        }

        .intro h1 {
            margin: 0 0 0.75rem;
            font-size: clamp(2.5rem, 8vw, 5rem);
            line-height: 1.05;
        }

        .intro p {
            max-width: 38rem;
            margin: 0 auto;
            font-size: clamp(1rem, 2.5vw, 1.25rem);
            line-height: 1.6;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.85rem;
            width: 100%;
        }

        .button {
            display: inline-flex;
            min-width: 10.5rem;
            min-height: 3.25rem;
            align-items: center;
            justify-content: center;
            padding: 0.8rem 1.5rem;
            border: 2px solid #fff;
            border-radius: 999px;
            background: #fff;
            color: #123b74;
            font: inherit;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 160ms ease, color 160ms ease, transform 160ms ease;
        }

        .button:hover {
            transform: translateY(-2px);
            background: transparent;
            color: #fff;
        }

        .button:focus-visible,
        .dialog-close:focus-visible {
            outline: 3px solid #ffd34e;
            outline-offset: 4px;
        }

        .button-secondary {
            background: rgb(10 31 61 / 28%);
            color: #fff;
        }

        .button-secondary:hover {
            background: #fff;
            color: #123b74;
        }

        .info-dialog {
            width: min(32rem, calc(100% - 2rem));
            padding: 2rem;
            border: 0;
            border-radius: 1.25rem;
            color: #1c2d43;
            box-shadow: 0 1.5rem 4rem rgb(0 0 0 / 30%);
        }

        .info-dialog::backdrop {
            background: rgb(5 20 40 / 68%);
            backdrop-filter: blur(4px);
        }

        .info-dialog h2 {
            margin: 0 0 0.75rem;
            color: #123b74;
        }

        .info-dialog p {
            margin: 0;
            line-height: 1.7;
        }

        .dialog-close {
            margin-top: 1.5rem;
            padding: 0.7rem 1.25rem;
            border: 0;
            border-radius: 999px;
            background: #123b74;
            color: #fff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        @media (max-width: 480px) {
            .actions {
                flex-direction: column;
                align-items: stretch;
                max-width: 22rem;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body>
    <main class="landing">

        <section class="intro" aria-labelledby="welcome-title">
            <h1 id="welcome-title">Selamat Datang</h1>
            <p>Pesan ruangan RPS dengan mudah. Masuk untuk mulai menggunakan layanan booking kami.</p>
        </section>

        <nav class="actions" aria-label="Menu utama">
            <a class="button" href="login.php">Masuk</a>
            <a class="button button-secondary" href="info.php">Info Web</a>
        </nav>
    </main>
</body>
</html>
