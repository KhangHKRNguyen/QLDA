<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 18mm 12mm;
        }

        body {
            color: #1f2937;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        h1 {
            color: #111827;
            font-size: 18px;
            margin: 0 0 8px;
        }

        h2 {
            color: #111827;
            font-size: 13px;
            margin: 18px 0 8px;
        }

        p {
            margin: 4px 0;
        }

        table {
            border-collapse: collapse;
            margin-top: 8px;
            width: 100%;
        }

        th,
        td {
            border: 1px solid #d1d5db;
            padding: 5px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f3f4f6;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        .statistics {
            width: 60%;
        }

        .filters {
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p>Ngày xuất: {{ now()->format('d/m/Y H:i') }}</p>

    @if ($filters)
        <div class="filters">
            @foreach ($filters as $label => $value)
                <p>{{ $label }}: {{ $value }}</p>
            @endforeach
        </div>
    @endif

    @if ($statistics)
        <h2>Thống kê</h2>
        <table class="statistics">
            <thead>
                <tr>
                    <th>Chỉ số</th>
                    <th>Giá trị</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($statistics as $label => $value)
                    <tr>
                        <td>{{ $label }}</td>
                        <td>{{ $value }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @foreach ($sections as $section)
        <h2>{{ $section['title'] }}</h2>
        <table>
            <thead>
                <tr>
                    @foreach ($section['headings'] as $heading)
                        <th>{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($section['rows'] as $row)
                    <tr>
                        @foreach ($row as $value)
                            <td>{{ $value }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($section['headings']) }}">
                            Không có dữ liệu phù hợp.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endforeach
</body>
</html>
