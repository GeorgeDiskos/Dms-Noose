<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Changed</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Rajdhani:wght@500;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: #050505;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: #ffffff;
            padding: 20px;
            font-family: 'Rajdhani', sans-serif;
        }

        .box {
            background: rgba(13, 2, 33, 0.75);
            padding: 40px;
            border-radius: 12px;
            border: 2px solid #16dbf8;
            box-shadow: 0 0 25px #16dbf8, inset 0 0 15px rgba(22, 219, 248, 0.1);
            backdrop-filter: blur(8px);
            width: 100%;
            max-width: 420px;
            text-align: center;
        }

        .icon { font-size: 40px; margin-bottom: 12px; }

        h1 {
            font-family: 'Orbitron', sans-serif;
            font-size: 20px;
            font-weight: 700;
            color: #16dbf8;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-shadow: 0 0 5px rgba(22, 219, 248, 0.5);
            margin-bottom: 14px;
        }

        p {
            font-size: 15px;
            font-weight: 500;
            color: #cfcfe0;
            margin-bottom: 26px;
        }

        .actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        a.btn {
            display: block;
            padding: 14px;
            border-radius: 4px;
            font-family: 'Orbitron', sans-serif;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background-color: transparent;
            border: 2px solid #c088f1;
            color: #c088f1;
            box-shadow: 0 0 8px rgba(192, 136, 241, 0.3);
        }

        .btn-primary:hover {
            background-color: #c088f1;
            color: #03001e;
            box-shadow: 0 0 25px #c088f1, 0 0 5px #c088f1;
            transform: translateY(-2px);
        }

        .btn-secondary {
            border: 1px solid #16dbf8;
            color: #16dbf8;
        }

        .btn-secondary:hover {
            box-shadow: 0 0 12px #16dbf8, inset 0 0 4px #16dbf8;
            background-color: #0d0221;
        }
    </style>
</head>
<body>
    <div class="box">
        <div class="icon">✅</div>
        <h1>Password Changed Successfully</h1>
        <p>Your CYBER-NET password has been updated. Use it the next time you log in.</p>
        <div class="actions">
            <a href="Log In.html" class="btn btn-primary">Log In</a>
            <a href="index.html" class="btn btn-secondary">Return to Home Page</a>
        </div>
    </div>
</body>
</html>
