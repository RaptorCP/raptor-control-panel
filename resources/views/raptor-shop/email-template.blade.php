<!doctype html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
</head>

<body style="margin:0;background:{{ $design['background'] }};font-family:Arial,sans-serif;color:#172033">

<table role="presentation" width="100%" cellspacing="0" cellpadding="20">
<tr>
<td align="center">

<table role="presentation" width="600" style="width:100%;max-width:600px;background:#ffffff;border-radius:12px" cellspacing="0" cellpadding="0">

@if($design['banner'])
<tr>
<td style="padding:0">
<img src="{{ $design['banner'] }}" alt="Company banner" width="600" style="width:100%;max-width:600px;height:auto;display:block;border:0">
</td>
</tr>
@endif

<tr>
<td align="center" style="padding:24px 24px 8px">

@if($design['logo'])
<img src="{{ $design['logo'] }}" alt="Company logo" width="110" style="width:110px;max-width:100%;height:auto;display:block;margin:0 auto 18px;border:0">
@endif

<h1 style="font-size:24px;line-height:1.4;margin:0 0 10px;font-weight:bold">
{{ $design['title'] }}
</h1>

</td>
</tr>

<tr>
<td style="padding:12px 24px 30px">

<h2 style="font-size:20px;margin:0 0 20px">
{{ $greeting ?? 'Hello!' }}
</h2>

<p style="white-space:pre-line;line-height:1.6">{{ $design['intro'] }}</p>

@foreach($introLines as $line)
<p style="line-height:1.6">{{ $line }}</p>
@endforeach

@if(!empty($actionUrl))
<p style="text-align:center;margin:30px 0">
<a href="{{ $actionUrl }}" style="background:{{ $design['colour'] }};color:white;padding:14px 22px;border-radius:6px;text-decoration:none;display:inline-block">
{{ $actionText }}
</a>
</p>
@endif

@foreach($outroLines as $line)
<p style="line-height:1.6">{{ $line }}</p>
@endforeach

<p style="white-space:pre-line;line-height:1.6">{{ $design['footer'] ?: config('app.name') }}</p>

@if(!empty($actionUrl))
<p style="font-size:12px;overflow-wrap:anywhere">
If the button does not work:
<a href="{{ $actionUrl }}">{{ $actionUrl }}</a>
</p>
@endif

</td>
</tr>

</table>
</td>
</tr>
</table>

</body>
</html>
