<!DOCTYPE html>
<html lang="zh-TW">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Green Building Station - Project Levels</title>
</head>

<body>
    <div id="app">
        <project-levels-edit></project-levels-edit>
    </div>

    <script>
        const levelData = @json($level);
        const buildingData = @json($building);
        const costsData = @json($costs);
        const translationsData = @json($translations);
    </script>
    @vite(['resources/js/green-building.js'])
</body>

</html>
