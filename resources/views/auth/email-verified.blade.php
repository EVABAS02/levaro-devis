<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Levaro</title>
    <style>
        body {
            font-family: sans-serif;
            background: #F5F0E6;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            box-sizing: border-box;
        }

        .card {
            background: white;
            border-radius: 18px;
            padding: 36px;
            max-width: 420px;
            text-align: center;
        }

        .card p {
            font-size: 16px;
            line-height: 1.6;
            margin: 0 0 24px;
        }

        .card a {
            display: inline-block;
            background: #C54117;
            color: #FFFFFF;
            font-weight: 700;
            font-size: 16px;
            text-decoration: none;
            padding: 14px 32px;
            min-height: 44px;
            box-sizing: border-box;
            border-radius: 10px;
        }
    </style>
</head>

<body>
    <div class="card">
        <p>Votre adresse e-mail est confirmée. Vous pouvez maintenant vous connecter.</p>
        <a href="{{ $loginUrl }}">Se connecter</a>
    </div>
</body>

</html>
