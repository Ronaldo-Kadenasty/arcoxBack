<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">

        <title>Qr</title>

        <style>
            body {
                display: flex;
                justify-content: center;
                align-items: center;
            }

            img {
                margin-top: 30px!important;
                width: 100%;
            }
        </style>
    </head>
    <body>
        <img src="data:image/png;base64, {!! $qr !!}">
    </body> 
</html>