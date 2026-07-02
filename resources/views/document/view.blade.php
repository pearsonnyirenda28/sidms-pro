<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $document->title ?? 'Document' }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 20px;
            background: #f9f9f9;
        }
        .document-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }
        .content {
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="document-container">
        <h1>{{ $document->title }}</h1>

        <div class="content">
            {!! $document->content !!}

            <!-- You can also embed PDF, images, etc. -->
            @if($document->file_path)
                @php
                    $extension = pathinfo($document->file_path, PATHINFO_EXTENSION);
                @endphp

                @if(in_array($extension, ['jpg', 'jpeg', 'png', 'gif']))
                    <img src="{{ asset('storage/' . $document->file_path) }}" alt="Document image" style="max-width:100%;">
                @elseif($extension === 'pdf')
                    <embed src="{{ asset('storage/' . $document->file_path) }}" type="application/pdf" width="100%" height="600px">
                @else
                    <a href="{{ asset('storage/' . $document->file_path) }}" target="_blank">Download file</a>
                @endif
            @endif
        </div>
    </div>
</body>
</html>