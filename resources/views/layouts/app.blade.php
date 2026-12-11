<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if(config('ads.enabled') && config('ads.publisher_id'))
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ config('ads.publisher_id') }}"
     crossorigin="anonymous"></script>
    @endif

     <!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-95ZYXBPQF8"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-95ZYXBPQF8');
</script>
    
    <x-seo />

    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"></noscript>
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">

    @stack('schema')
</head>
<body>

@include('components.header')

<main class="@yield('main_class', 'container py-4')">
    @yield('content')
</main>

@include('components.footer')

<script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}" defer></script>

@yield('scripts')

</body>
</html>