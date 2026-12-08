@extends('raptor-shop.layout')
@section('content')<h1>Order #{{ $order->id }}</h1><section class="shop-card padded"><p>Status: <strong id="raptor-order-status">{{ $order->status }}</strong></p><p>Paid through: <span id="raptor-paid-until">{{ $order->paid_until??'Awaiting verified payment' }}</span></p><p>{{ \Pterodactyl\Services\Raptor\Shop\Money::format($order->total) }} {{ $order->currency }} every {{ $order->months }} month(s)</p>@if(in_array($order->status,['payment_setup','pending']))<form method="post" action="/shop/orders/{{ $order->public_id }}/pay">@csrf<button class="shop-button">Continue payment</button></form><p>Returning from the payment provider does not confirm payment. This page automatically updates when payment is confirmed. Server setup normally starts on the next maintenance run.</p>@endif @foreach($items as $item)@php($product=json_decode($item->product_snapshot,true))<div class="shop-basket-row" data-order-item="{{ $item->id }}"><strong><span data-server-name>{{ $product['customer_server_name'] ?? $product['name'] }}</span> @if(isset($product['purchased_units'])) · {{ $product['purchased_units'] }} {{ $product['purchase_basis']==='slots'?'slots':'GB RAM' }} @endif</strong><span class="raptor-live-badge" data-server-status>{{ $item->status }}</span>@if($item->server_id)@php($server=\Pterodactyl\Models\Server::find($item->server_id))@if($server)<a data-existing-server-link href="/server/{{ $server->uuidShort }}">Open server</a>@endif @endif</div>@endforeach @if(!$order->cancelled_at&&!$order->deleted_at)<form method="post" action="/shop/orders/{{ $order->public_id }}/cancel">@csrf<button class="shop-secondary">Cancel future renewals</button></form>@else<p>Future renewals cancelled.</p>@endif</section><h2>Invoices</h2>@foreach($invoices as $invoice)<p><a href="/shop/invoices/{{ $invoice->id }}">Invoice {{ \Pterodactyl\Services\Raptor\Shop\Settings::invoiceNumber($invoice) }}</a> · {{ $invoice->created_at }} · {{ \Pterodactyl\Services\Raptor\Shop\Money::format($invoice->amount) }} {{ $invoice->currency }}</p>@endforeach 
<style>
.raptor-live-tracker {
    margin-top: 24px;
    padding: 20px;
    border: 1px solid rgba(148,163,184,.25);
    border-radius: 12px;
}
.raptor-live-badge {
    display: inline-block;
    padding: 7px 13px;
    border-radius: 7px;
    font-weight: 600;
    color: white !important;
    background: #64748b !important;
}
.raptor-live-badge[data-state="pending"] {
    background: #a16207 !important;
}
.raptor-live-badge[data-state="provisioning"],
.raptor-live-badge[data-state="installing"],
.raptor-live-badge[data-state="preparing"] {
    background: #2563eb !important;
}
.raptor-live-badge[data-state="installed"] {
    background: #15803d !important;
}
.raptor-live-badge[data-state="failed"],
.raptor-live-badge[data-state="review"],
.raptor-live-badge[data-state="unavailable"],
.raptor-live-badge[data-state="suspended"] {
    background: #b91c1c !important;
}
.raptor-live-track {
    height: 8px;
    border-radius: 20px;
    overflow: hidden;
    background: rgba(148,163,184,.25);
    margin: 16px 0;
}
.raptor-live-track > div {
    height: 100%;
    width: 35%;
    background: #3b82f6;
    border-radius: 20px;
    animation: raptorLiveMove 1.6s ease-in-out infinite alternate;
}
.raptor-live-track.ready > div {
    width: 100%;
    background: #16a34a;
    animation: none;
}
@keyframes raptorLiveMove {
    from { transform: translateX(0); }
    to { transform: translateX(180%); }
}
@media (prefers-reduced-motion: reduce) {
    .raptor-live-track > div { animation: none; }
}
</style>

<section class="shop-card padded raptor-live-tracker">
    <h2 id="raptor-live-title">Preparing your order</h2>

    <div class="raptor-live-track" id="raptor-live-progress">
        <div></div>
    </div>

    <p id="raptor-live-message" role="status" aria-live="polite">
        Checking your server status automatically...
    </p>

    <a id="raptor-open-panel"
       class="shop-button"
       href="/"
       style="display:none;">
        Open Server Control Panel
    </a>
</section>

<script>
(() => {
    const orderId = @json($order->public_id);
    const endpoint = '/shop/orders/' + orderId + '/status';

    const title = document.getElementById('raptor-live-title');
    const message = document.getElementById('raptor-live-message');
    const progress = document.getElementById('raptor-live-progress');
    const openPanel = document.getElementById('raptor-open-panel');

    const redirectKey = 'raptor-order-redirected-' + orderId;

    let redirected = false;
    let redirectTimer = null;
    let errors = 0;

    try {
        redirected = sessionStorage.getItem(redirectKey) === '1';
    } catch (_) {}

    const labels = {
        pending: 'Pending',
        provisioning: 'Provisioning',
        installing: 'Installing',
        installed: 'Installed',
        preparing: 'Preparing',
        provisioned: 'Provisioned',
        failed: 'Installation failed',
        review: 'Under review',
        suspended: 'Suspended',
        restoring: 'Restoring backup',
        unavailable: 'Unavailable',
        cancelled: 'Cancelled',
        deleted: 'Deleted'
    };

    async function checkStatus() {
        try {
            const response = await fetch(endpoint, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' }
            });

            if (response.status === 401 || response.status === 403) {
                title.textContent = 'Session expired';
                message.textContent = 'Please sign in again.';
                progress.style.display = 'none';
                return;
            }

            if (!response.ok) throw new Error('Status unavailable');

            const data = await response.json();
            errors = 0;

            document.getElementById('raptor-order-status')
                .textContent = data.order_status;

            document.getElementById('raptor-paid-until')
                .textContent = data.paid_until || 'Awaiting verified payment';

            data.items.forEach(item => {
                const row = document.querySelector(
                    '[data-order-item="' + Number(item.id) + '"]'
                );

                if (!row) return;

                row.querySelector('[data-server-name]')
                    .textContent = item.name;

                const badge = row.querySelector('[data-server-status]');
                badge.textContent = labels[item.status] || item.status;
                badge.dataset.state = item.status;

                const oldLink = row.querySelector('[data-existing-server-link]');
                if (oldLink) oldLink.remove();

                let link = row.querySelector('[data-live-server-link]');

                if (item.url) {
                    if (!link) {
                        link = document.createElement('a');
                        link.dataset.liveServerLink = '1';
                        link.className = 'shop-button';
                        link.textContent = 'Open Server';
                        row.appendChild(link);
                    }
                    link.href = item.url;
                } else if (link) {
                    link.remove();
                }
            });

            if (data.ready) {
                title.textContent = 'Your server is ready!';
                progress.style.display = '';
                progress.classList.add('ready');

                openPanel.href = data.redirect;
                openPanel.style.display = 'inline-block';

                if (data.auto_redirect && !redirected) {
                    message.textContent =
                        'Installation complete. Opening your control panel in 5 seconds...';

                    if (!redirectTimer) {
                        redirectTimer = setTimeout(() => {
                            redirected = true;
                            try {
                                sessionStorage.setItem(redirectKey, '1');
                            } catch (_) {}
                            window.location.assign(data.redirect);
                        }, 5000);
                    }
                } else {
                    message.textContent =
                        'Installation complete. Your server is ready to use.';
                }

                return;
            }

            if (redirectTimer) {
                clearTimeout(redirectTimer);
                redirectTimer = null;
            }

            openPanel.style.display = 'none';
            progress.classList.remove('ready');
            progress.style.display = '';

            const blocked = data.items.some(item =>
                ['failed','review','suspended','unavailable',
                 'cancelled','deleted'].includes(item.status)
            );

            if (blocked || ['review','cancelled','deleted'].includes(data.order_status)) {
                title.textContent = 'Order requires attention';
                message.textContent =
                    'Please contact our support team if you need assistance.';
                progress.style.display = 'none';
            } else if (data.order_status !== 'paid') {
                title.textContent = 'Awaiting payment confirmation';
                message.textContent =
                    'Your order will update automatically when payment is verified.';
            } else if (data.items.some(item => item.status === 'installing')) {
                title.textContent = 'Installing your server';
                message.textContent =
                    'Your server software is being installed. Please wait.';
            } else {
                title.textContent = 'Provisioning your server';
                message.textContent =
                    'Payment received. Your server is being prepared automatically.';
            }

            setTimeout(checkStatus, 3000);

        } catch (_) {
            errors++;
            message.textContent =
                'Reconnecting to the order status service...';

            setTimeout(checkStatus, Math.min(3000 * errors, 30000));
        }
    }

    checkStatus();
})();
</script>

@endsection
