<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <style>
        table { border-collapse: collapse; font-family: Calibri, Arial, sans-serif; font-size: 11pt; }
        th { background-color: #059669; color: #ffffff; font-weight: bold; border: 1px solid #047857; padding: 6px; }
        td { border: 1px solid #cbd5e1; padding: 5px; }
        .title { font-size: 14pt; font-weight: bold; border: none; }
        .subtitle { font-size: 10pt; color: #475569; border: none; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td colspan="{{ 9 + count($shifts) }}" class="title">LAPORAN REKAP SHIFT DAN CUTI PEGAWAI — RSUD CIBABAT</td>
        </tr>
        <tr>
            <td colspan="{{ 9 + count($shifts) }}" class="subtitle">
                Periode: {{ $filters['start_date'] }} s/d {{ $filters['end_date'] }} |
                Unit Kerja: {{ $filters['department'] ?: 'Semua Unit Kerja' }} |
                Dicetak: {{ $generatedAt }}
            </td>
        </tr>
        <tr><td colspan="{{ 9 + count($shifts) }}" style="border:none;"></td></tr>
        <thead>
            <tr>
                <th>No</th>
                <th>NIP</th>
                <th>Nama Pegawai</th>
                <th>Unit Kerja</th>
                @foreach($shifts as $shift)
                    <th>Shift {{ $shift['name'] }}</th>
                @endforeach
                <th>Total Jadwal</th>
                <th>Tukar Shift Disetujui</th>
                <th>Total Hari Cuti</th>
                <th>Rincian Cuti</th>
                <th>Sisa Saldo Cuti</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $i => $row)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td style="mso-number-format:'\@';">{{ $row['nip'] }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['department'] }}</td>
                    @foreach($shifts as $shift)
                        <td>{{ $row['shift_breakdown'][$shift['name']] ?? 0 }}</td>
                    @endforeach
                    <td>{{ $row['total_schedules'] }}</td>
                    <td>{{ $row['approved_swaps'] }}</td>
                    <td>{{ $row['leave_days'] }}</td>
                    <td>
                        @if(count($row['leave_breakdown']) > 0)
                            @foreach($row['leave_breakdown'] as $typeName => $days)
                                {{ $typeName }} ({{ $days }} hr)@if(!$loop->last), @endif
                            @endforeach
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $row['remaining_quota'] }} / {{ $row['allocated_quota'] }} hari</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
