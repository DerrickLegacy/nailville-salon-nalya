<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Kenvies | Loading</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @vite(['resources/css/app.css', 'resources/js/splash.js'])
    @vite(['resources/css/app.css', 'resources/js/splash.js', 'resources/js/app.js'])

</head>

<body class="h-screen flex flex-col items-center justify-center bg-gray-50 text-gray-900">
    <!-- Header -->
    <div class="flex items-center justify-between h-20 sm:h-24 lg:h-32 px-4 sm:px-4 lg:px-8 mt-2">
        <!-- Logo -->
        <a class="block" href="{{ route('dashboard') }}">
            <img class="object-cover object-center w-16 h-16 sm:w-20 sm:h-20 lg:w-24 lg:h-24 rounded-full border-2 border-purple-600"
                src="{{ asset('images/nailville_logo_100x100.jpg') }}" alt="Authentication image" />
        </a>
    </div>

    <h1 class="text-2xl sm:text-3xl md:text-4xl font-bold text-[#8200DB] text-center mb-2">Nailville Salon Nalya</h1>
    <p class="text-sm sm:text-base md:text-lg text-[#8200DB] text-center mb-6">Opposite Quality Supermarket — Namugongo</p>

    <!-- Loading SVG Animation -->
    <div class="flex flex-col items-center justify-center mb-6">
        <div style="width: 160px; height: 160px;">
            <img src="{{ asset('svg/loading.svg') }}" 
                 alt="Loading..." 
                 style="width: 100%; height: 100%;"
                 onerror="this.parentElement.style.display='none'; document.getElementById('fallback-loading').style.display='flex';">
        </div>
    </div>
    
    <!-- Fallback loading animation (bouncing dots) -->
    <div id="fallback-loading" class="hidden flex-col items-center justify-center mb-6">
        <div class="flex space-x-2 sm:space-x-3 justify-center">
            <span class="dot w-3 h-3 sm:w-4 sm:h-4 bg-[#8200DB] rounded-full animate-bounce"></span>
            <span class="dot w-3 h-3 sm:w-4 sm:h-4 bg-[#D90082] rounded-full animate-bounce" style="animation-delay: 0.15s"></span>
            <span class="dot w-3 h-3 sm:w-4 sm:h-4 bg-[#00DB82] rounded-full animate-bounce" style="animation-delay: 0.3s"></span>
        </div>
    </div>
    
    <p class="text-[#8200DB] font-medium">Loading ...</p>

    <script>
        setTimeout(() => {
            window.location.href = "{{ route('login') }}";
        }, 6000);
    </script>

</body>

</html>