<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">

        <title>Qr</title>

        <style>
            body div {
                width: 100%!important;
                display: flex!important;
                justify-content: center!important;
                align-items: center!important;
                margin: auto!important;
            }

            img {
                width: 25%;
                margin: auto!important;
            }
        </style>
    </head>
    <body>
        <div>
            <img src="data:image/png;base64, {!! $qr !!}" loading="lazy">
        </div>
    </body>
</html>
