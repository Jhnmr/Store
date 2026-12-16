<span @class(['badge',
    'text-bg-warning' => $order->status === 'pending',
    'text-bg-primary' => in_array($order->status, ['paid', 'preparing'], true),
    'text-bg-info' => $order->status === 'shipped',
    'text-bg-success' => $order->status === 'delivered',
    'text-bg-danger' => $order->status === 'failed',
    'text-bg-dark' => $order->status === 'returned',
    'text-bg-secondary' => $order->status === 'cancelled',
])>{{ $order->statusLabel() }}</span>
