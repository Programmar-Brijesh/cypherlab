@props([
    'slotId' => null,
    'class' => '',
])

@php
    $enabled = config('ads.enabled', false);
    $publisherId = config('ads.publisher_id');
    $showPlaceholder = config('ads.show_placeholders', false);
    $resolvedSlotId = $slotId ?: config('ads.slots.rectangle');
    $canServeLiveAd = $enabled && !empty($publisherId) && !empty($resolvedSlotId);
@endphp

@if ($canServeLiveAd)
    <div class="ad-slot-wrapper ad-rectangle-wrapper {{ $class }}" role="region" aria-label="Advertisement">
        <span class="ad-disclosure-label">ADVERTISEMENT</span>
        <div class="ad-rectangle-container">
            <ins class="adsbygoogle"
                 style="display:inline-block;width:300px;height:250px"
                 data-ad-client="{{ $publisherId }}"
                 data-ad-slot="{{ $resolvedSlotId }}"></ins>
            <script>
                 (adsbygoogle = window.adsbygoogle || []).push({});
            </script>
        </div>
    </div>
@elseif ($showPlaceholder)
    <div class="ad-slot-wrapper ad-rectangle-wrapper ad-placeholder-wrapper {{ $class }}" role="region" aria-label="Advertisement Placeholder">
        <span class="ad-disclosure-label">ADVERTISEMENT</span>
        <div class="ad-rectangle-container ad-placeholder-box">
            <div class="ad-placeholder-content">
                <i class="fas fa-table-cells me-2 text-muted"></i>
                <span class="ad-placeholder-title">Medium Rectangle (300 × 250)</span>
                <span class="ad-placeholder-status">AdSense Inactive &bull; Safe Placement</span>
            </div>
        </div>
    </div>
@endif
