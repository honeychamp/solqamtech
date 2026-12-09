<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page not found | SolqamTech</title>
    <style>
        :root { color-scheme: dark; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px 16px;
            background:
                radial-gradient(900px 420px at 10% -10%, rgba(77, 240, 227, 0.16), transparent 55%),
                radial-gradient(700px 380px at 100% 0%, rgba(123, 97, 255, 0.16), transparent 50%),
                #05070a;
            color: #c9d2d1;
            font-family: Outfit, Poppins, system-ui, sans-serif;
        }
        .wrap {
            width: min(560px, 100%);
            padding: 36px 28px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            background: rgba(8, 10, 12, 0.86);
            text-align: center;
        }
        p.kicker {
            margin: 0 0 8px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            font-size: 12px;
            font-weight: 700;
            color: #4df0e3;
        }
        h1 {
            margin: 0 0 12px;
            font-size: clamp(40px, 8vw, 64px);
            letter-spacing: -0.04em;
            color: #fff;
        }
        p { margin: 0 0 22px; line-height: 1.6; }
        nav { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 8px 18px;
            border-radius: 999px;
            text-decoration: none;
            font-weight: 600;
        }
        a.primary { background: linear-gradient(90deg, #4df0e3, #7b61ff); color: #04110f; }
        a.ghost { border: 1px solid rgba(255, 255, 255, 0.16); color: #fff; }
        @media (max-width: 480px) {
            a { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <p class="kicker">SolqamTech</p>
        <h1>404</h1>
        <p>
            <?php if (ENVIRONMENT !== 'production') : ?>
                <?= nl2br(esc($message)) ?>
            <?php else : ?>
                That page is not on solqamtech.com. The Institute catalogue and the office desk are still here.
            <?php endif; ?>
        </p>
        <nav>
            <a class="primary" href="<?= function_exists('base_url') ? esc(base_url('/')) : '/' ?>">Home</a>
            <a class="ghost" href="<?= function_exists('base_url') ? esc(base_url('institute')) : '/institute' ?>">Institute</a>
            <a class="ghost" href="<?= function_exists('base_url') ? esc(base_url('contact')) : '/contact' ?>">Contact</a>
        </nav>
    </div>
</body>
</html>
