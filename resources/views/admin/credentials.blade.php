<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Student Credentials</title>
<style>
body{font-family:Arial,sans-serif;margin:24px;font-size:12px}
table{width:100%;border-collapse:collapse}
th,td{border:1px solid #999;padding:6px;text-align:left}
td.mono{font-family:monospace;font-size:13px}
section{break-after:page;margin-bottom:32px}
section:last-of-type{break-after:auto}
@page{size:A4;margin:12mm}
@media print{.no-print{display:none}body{margin:0}}
</style>
</head>
<body>
@if (is_null($sections))
<form method="POST" action="{{ route('admin.credentials.export') }}">
    @csrf
    <label>Admin password <input type="password" name="password" required autofocus></label>
    <button type="submit">Export</button>
    @error('password')<p style="color:red">{{ $message }}</p>@enderror
</form>
@else
<button class="no-print" onclick="window.print()">Print / Save as PDF</button>
@foreach ($sections as $section)
<section>
    <h2>{{ $section->name }} {{ $section->subject ? '- '.$section->subject : '' }}</h2>
    <table>
        <thead><tr><th>#</th><th>Name</th><th>Username</th><th>Password</th></tr></thead>
        <tbody>
        @foreach ($section->students as $student)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $student->full_name }}</td>
                <td class="mono">{{ $student->student_number }}</td>
                <td class="mono">{{ rescue(fn () => $student->password, 'Cannot decrypt', false) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</section>
@endforeach
@endif
</body>
</html>
