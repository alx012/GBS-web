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
        <login error-message="{{ $errors->first('login') }}">
            @csrf

            @if ($errors->has('login'))
                <template #error="{ errorMessage }">
                    <v-alert type="error" class="mb-4">
                        @{{ errorMessage }}
                    </v-alert>
                </template>
            @endif
        </login>
    </div>

    @vite(['resources/js/green-building.js'])
</body>

</html>
