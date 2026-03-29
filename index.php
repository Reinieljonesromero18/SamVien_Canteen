<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title> SamVien Canteen</title>

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css?family=Inconsolata&text=Hello%20World" rel="stylesheet">

    <!-- Styles -->
    <style>
        html,
        body {
            /*background: #134E5E;
            background: -webkit-linear-gradient(to right, #71B280, #134E5E);
            background: linear-gradient(to right, #71B280, #134E5E);*/
            background: url('Restro/admin/assets/img/backgrounds/karenderya.webp') no-repeat center center fixed;
            background-size: cover;
            color: white;
            font-family:fantasy;
            font-weight: 200;
            height: 50vh;
            margin: 0;
            background-position: right top;
        }

        .full-height {
            height: 100vh;
        }

        .flex-center {
            align-items: center;
            display: flex;
            justify-content: center;
        }

        .position-ref {
            position: relative;
        }

        .top-right {
            position: absolute;
            right: 10px;
            top: 18px;
        }

        .content {
            text-align: center;
        }

        .title {
            font-size: 84px;
        }

        a{
            font-family: nunito;
            font-size: 2.5em;
            font-weight: 800;
            color: white;
            text-shadow: 2px 2px 4px #000000
        }

        .links>a {
            color: white;
            padding: 0 25px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: .1rem;
            text-decoration: none;
            text-transform: uppercase;
        }
        .links>a:hover {
            color: aquamarine;
            font-weight: bold;
        }

        .m-b-md {
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <div class="flex-center position-ref full-height">
        <div class="content">
            <div class="title m-b-md">
                SamVien
            </div>

            <div class="links">
                <a href="Restro/admin/">Admin Log In</a>
                <a href="Restro/cashier/">Cashier Log In</a>
                <a href="Restro/customer">Customer Log In</a>
            </div>
        </div>
    </div>
</body>
</html>