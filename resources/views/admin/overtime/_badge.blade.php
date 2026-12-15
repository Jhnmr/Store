<span @class(['badge',
    'text-bg-warning' => $entry->status === 'pending',
    'text-bg-success' => $entry->status === 'approved',
    'text-bg-secondary' => $entry->status === 'rejected',
])>{{ $entry->statusLabel() }}</span>
