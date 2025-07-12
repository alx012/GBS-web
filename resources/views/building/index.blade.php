<!DOCTYPE html>
<html lang="zh-TW">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Green Building Station</title>
</head>

<body>
    <div id="app">
        <building-browse></building-browse>
    </div>

    <script>
        const buildingsData = @json($buildings);
    </script>
    @vite(['resources/js/green-building.js'])
</body>

</html>
