@php
    /** @var \App\Models\NotificationDispatch $record */
@endphp

@livewire(\App\Livewire\NotificationEmailPreview::class, ['record' => $record], key('notification-email-preview-'.$record->id))
