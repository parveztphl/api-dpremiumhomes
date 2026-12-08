<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>New Form Submission</title>
</head>

<body>
    <h2>New Form Submission</h2>

    <p>
        You received a new submission from:
        <strong>{{ $form->campaign_name }}</strong>
    </p>

    <hr>

    <h3>Submitted Data</h3>

    @foreach ($response->data_json as $key => $value)
        <p>
            <strong>{{ $key }}:</strong>

            @if (is_array($value))
                @if (isset($value['type']) && $value['type'] === 'file' && isset($value['url']))
                    <a href="{{ $value['url'] }}" target="_blank" style="color: #15803d; font-weight: bold; text-decoration: underline;">
                        📎 {{ $value['name'] ?? 'Download Attachment' }}
                    </a>
                @else
                    {{ implode(', ', $value) }}
                @endif
            @else
                {{ $value }}
            @endif
        </p>
    @endforeach

    <hr>

    <p>
        Submission ID: {{ $response->id }}
    </p>

    <p>
        Submitted at: {{ $response->created_at }}
    </p>
</body>
</html>