<!DOCTYPE html>
<html lang="zh-TW">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Green Building Station - Urban Climates</title>
</head>

<body>
    <div id="app">
        <urban-climate-create></urban-climate-create>
    </div>

    <script>
        const buildingData = @json($building);
    </script>
    @vite(['resources/js/green-building.js'])
</body>

</html>
