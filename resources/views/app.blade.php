<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title inertia>{{ config('app.name', 'Laravel') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Icons --}}
    <link rel="icon" href="/pcir.ico" sizes="any">
    <link rel="icon" href="/pcir.ico" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/pcir.ico">

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
   <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600&display=swap" rel="stylesheet" />


    {{-- Inertia + Vite --}}
    @routes
    @vite(['resources/js/app.ts'])
    @inertiaHead
</head>
<body class="font-sans antialiased">
    <!-- Interactive Dots Canvas Background -->
    <canvas id="interactive-dots-bg" class="global-canvas-bg"></canvas>

    <!-- Highly Complex White Cyber IT Background -->
    <div class="cyber-complex-bg">
        <!-- 3D Perspective Floor Grid -->
        <div class="perspective-grid"></div>
        <!-- Huge Spinning Cyber Circles -->
        <div class="cyber-circle outer-spin" style="top: -100px; left: -100px; width: 400px; height: 400px;"></div>
        <div class="cyber-circle inner-spin" style="top: -50px; left: -50px; width: 300px; height: 300px;"></div>
        
        <div class="cyber-circle outer-spin" style="bottom: -150px; right: -150px; width: 600px; height: 600px;"></div>
        <div class="cyber-circle inner-spin" style="bottom: -50px; right: -50px; width: 400px; height: 400px;"></div>

        <!-- Circuit Board Lines (SVG) -->
        <!-- Left Side Circuit -->
        <svg class="circuit-board" style="width: 500px; height: 100%; right: auto;">
            <path d="M0,200 L100,200 L150,250 L150,500 L200,550 L350,550" class="circuit-line" style="animation-delay: 0s;" />
            <circle cx="350" cy="550" r="6" class="circuit-node" style="animation-delay: 0s;" />
            
            <path d="M0,400 L50,400 L100,350 L100,100 L150,50 L300,50" class="circuit-line" style="animation-delay: 1s;" />
            <circle cx="300" cy="50" r="6" class="circuit-node" style="animation-delay: 1s;" />
        </svg>

        <!-- Right Side Circuit -->
        <svg class="circuit-board" style="width: 500px; height: 100%; left: auto; right: 0;">
            <path d="M500,150 L400,150 L350,200 L350,400 L250,500 L100,500" class="circuit-line" style="animation-delay: 2s;" />
            <circle cx="100" cy="500" r="6" class="circuit-node" style="animation-delay: 2s;" />

            <path d="M500,600 L350,600 L300,550 L300,300 L200,200 L50,200" class="circuit-line" style="animation-delay: 0.5s;" />
            <circle cx="50" cy="200" r="6" class="circuit-node" style="animation-delay: 0.5s;" />
        </svg>

        <!-- Floating High-Tech Hexagons -->
        <div class="tech-hex" style="top: 20%; left: 30%; animation-duration: 4s;">
            <div class="hex-inner"></div>
        </div>
        <div class="tech-hex" style="top: 60%; left: 70%; animation-duration: 5s; animation-delay: 1s;">
            <div class="hex-inner"></div>
        </div>
        <div class="tech-hex" style="top: 40%; left: 50%; animation-duration: 6s; animation-delay: 2s;">
            <div class="hex-inner"></div>
        </div>
    </div>

    @inertia
</body>

</html>
