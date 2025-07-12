<!DOCTYPE html>
<html lang="zh-TW">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Green Building Station</title>
    <style>
        .blur-background {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: white;
            filter: blur(4px);
            opacity: 0.8;
            border-radius: 4px;
            z-index: 1;
        }
    </style>
</head>

<body>
    <div id="app">
        <index :success-message="'{{ session('success') }}'">
            @if (session('success'))
                <template #default="{ successMessage }">
                    <v-container class="d-flex h-100">
                        <div class="pa-16 h-50 w-50 ma-auto position-relative d-flex">
                            <div class="blur-background"></div>
                            <v-alert class="ma-auto position-relative" type="success" style="z-index: 2;">
                                @{{ successMessage }}
                            </v-alert>
                        </div>
                    </v-container>
                </template>
            @endif
        </index>
    </div>

    @vite(['resources/js/green-building.js'])
</body>

</html>
