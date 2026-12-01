@if ($errors->hasAny(['origin_id', 'destination_id', 'departure_at', 'trip']))
    <div role="alert" style="margin: 12px 0; padding: 12px; border-radius: 8px; color: #991b1b; background: #fee2e2;">
        @foreach (['origin_id', 'destination_id', 'departure_at', 'trip'] as $field)
            @foreach ($errors->get($field) as $message)
                <p>{{ $message }}</p>
            @endforeach
        @endforeach
    </div>
@endif
