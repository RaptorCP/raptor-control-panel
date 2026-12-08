@php($shopDesign=app(\Pterodactyl\Services\Raptor\Designer::class)->profiles()['shop'])
<script>window.RaptorDesignerScope='shop';window.RaptorDesigner={!! json_encode($shopDesign,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!};</script>
<script defer src="/raptor/designer-runtime.js?v=rc2-ticker-auto-8"></script>
