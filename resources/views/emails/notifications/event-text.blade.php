FruitExpress

{{ $eventNotification->title }}
{{ $eventNotification->getTypeLabel() }}

Hello {{ $recipientName }},

{{ $eventNotification->message }}

Open FruitExpress: {{ route('home') }}

This update was sent to the email address linked to your FruitExpress account.
