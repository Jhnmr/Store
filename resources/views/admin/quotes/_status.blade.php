<span @class(['badge',
    'text-bg-primary' => in_array($status, ['new', 'pending'], true),
    'text-bg-warning' => $status === 'reviewing',
    'text-bg-info' => $status === 'quoted',
    'text-bg-success' => in_array($status, ['accepted', 'confirmed', 'completed'], true),
    'text-bg-secondary' => in_array($status, ['rejected', 'cancelled'], true),
])>{{ $label }}</span>
