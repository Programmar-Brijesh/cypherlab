<footer class="bg-dark text-white mt-5">
    <div class="container py-4 text-center">
        <p class="mb-1">&copy; {{ now()->year }} <strong>{{ config('site.name') }}</strong>. All rights reserved.</p>
        <p class="small text-light opacity-75 mb-2">
            Developed with <i class="fas fa-heart text-danger" aria-hidden="true"></i> by 
            <a href="{{ route('about') }}" class="text-info text-decoration-none fw-semibold">
                {{ config('site.developer.name') }} ({{ config('site.developer.alias') }})
            </a>
        </p>
        <div>
            <a href="{{ route('about') }}" class="text-light opacity-75 me-3 small py-2 d-inline-block">About</a>
            <a href="{{ route('home') }}" class="text-light opacity-75 me-3 small py-2 d-inline-block">Tools</a>
            <a href="{{ route('blog.index') }}" class="text-light opacity-75 me-3 small py-2 d-inline-block">Blog</a>
            <a href="{{ route('privacy') }}" class="text-light opacity-75 me-3 small py-2 d-inline-block">Privacy Policy</a>
            <a href="{{ route('terms') }}" class="text-light opacity-75 me-3 small py-2 d-inline-block">Terms of Service</a>
            <a href="{{ route('editorial.policy') }}" class="text-light opacity-75 me-3 small py-2 d-inline-block">Editorial Policy</a>
            <a href="{{ route('contact') }}" class="text-light opacity-75 small py-2 d-inline-block">Contact</a>
        </div>
    </div>
</footer>