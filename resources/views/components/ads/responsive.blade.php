@props([
    'slotId' => null,
    'class' => '',
])

@php
    $enabled = config('ads.enabled', false);
    $publisherId = config('ads.publisher_id');
    $showPlaceholder = config('ads.show_placeholders', false);
    $resolvedSlotId = $slotId ?: config('ads.slots.responsive');
    $canServeLiveAd = $enabled && !empty($publisherId) && !empty($resolvedSlotId);
@endphp

@if ($canServeLiveAd)
    <div class="ad-slot-wrapper ad-responsive-wrapper {{ $class }}" role="region" aria-label="Advertisement">
        <span class="ad-disclosure-label">ADVERTISEMENT</span>
        <div class="ad-responsive-container">
            <ins class="adsbygoogle"
                 style="display:block"
                 data-ad-client="{{ $publisherId }}"
                 data-ad-slot="{{ $resolvedSlotId }}"
                 data-ad-format="auto"
                 data-full-width-responsive="true"></ins>
            <script>
                 (adsbygoogle = window.adsbygoogle || []).push({});
            </script>
        </div>
    </div>
@elseif ($showPlaceholder)
    <div class="ad-slot-wrapper ad-responsive-wrapper ad-placeholder-wrapper {{ $class }}" role="region" aria-label="Advertisement Placeholder">
        <span class="ad-disclosure-label">ADVERTISEMENT</span>
        <div class="ad-responsive-container ad-placeholder-box">
            <div class="ad-placeholder-content">
                <i class="fas fa-layer-group me-2 text-muted"></i>
                <span class="ad-placeholder-title">In-Content Responsive Slot</span>
                <span class="ad-placeholder-status">Fluid Width &bull; Cumulative Layout Shift Safe</span>
            </div>
        </div>
    </div>
@endif
