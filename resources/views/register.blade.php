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
        <register>
            @csrf

            <template #error>
                @if ($errors->any())
                    <v-alert type="error" class="mb-4">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </v-alert>
                @endif
            </template>
        </register>
    </div>

    @vite(['resources/js/green-building.js'])
</body>

</html>
