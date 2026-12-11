<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <x-seo />

    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link href="{{ \App\Services\AssetService::url('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"></noscript>
    <link href="{{ \App\Services\AssetService::url('assets/css/style.css') }}" rel="stylesheet">

    @if(config('ads.enabled') && config('ads.publisher_id'))
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ config('ads.publisher_id') }}"
     crossorigin="anonymous"></script>
    @endif

    <!-- Google tag (gtag.js): queue dataLayer/page_view in head, defer external script download -->
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', 'G-95ZYXBPQF8');

      (function() {
        var loaded = false;
        function loadGtag() {
          if (loaded) return;
          loaded = true;
          var s = document.createElement('script');
          s.async = true;
          s.src = 'https://www.googletagmanager.com/gtag/js?id=G-95ZYXBPQF8';
          document.head.appendChild(s);
        }
        if ('requestIdleCallback' in window) {
          window.addEventListener('load', function() {
            requestIdleCallback(loadGtag, { timeout: 2000 });
          }, { once: true });
        } else {
          window.addEventListener('load', function() {
            setTimeout(loadGtag, 100);
          }, { once: true });
        }
        setTimeout(loadGtag, 2500);
      })();
    </script>

    @stack('schema')
</head>
<body>

@include('components.header')

<main class="@yield('main_class', 'container py-4')">
    @yield('content')
</main>

@include('components.footer')

<script src="{{ \App\Services\AssetService::url('assets/js/bootstrap.bundle.min.js') }}" defer></script>

@yield('scripts')

</body>
</html>