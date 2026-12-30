<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekap Shift dan Cuti Pegawai - RSUD Cibabat</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #059669; padding-bottom: 8px; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 15px; color: #065f46; }
        .header p { margin: 3px 0 0; font-size: 10px; color: #475569; }
        .meta { margin-bottom: 12px; font-size: 10px; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .summary td { border: 1px solid #cbd5e1; padding: 6px 10px; background: #f8fafc; text-align: center; }
        .summary .num { font-size: 14px; font-weight: bold; color: #059669; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #059669; color: #ffffff; padding: 6px; text-align: left; font-size: 9px; border: 1px solid #047857; }
        table.data td { padding: 5px 6px; border: 1px solid #cbd5e1; font-size: 9px; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .text-center { text-align: center; }
        .footer { margin-top: 16px; text-align: right; font-size: 9px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <h1>RSUD CIBABAT — LAPORAN REKAP SHIFT DAN CUTI PEGAWAI</h1>
        <p>Sistem Informasi Manajemen Absensi (SIMABS RSUD Cibabat)</p>
    </div>

    <div class="meta">
        <strong>Periode:</strong> {{ $filters['start_date'] }} s/d {{ $filters['end_date'] }}
        &nbsp;|&nbsp;
        <strong>Unit Kerja:</strong> {{ $filters['department'] ?: 'Semua Unit Kerja' }}
        &nbsp;|&nbsp;
        <strong>Dicetak:</strong> {{ $generatedAt }}
    </div>

    <table class="summary">
        <tr>
            <td>Total Pegawai<div class="num">{{ $summary['total_employees'] }}</div></td>
            <td>Total Jadwal Shift<div class="num">{{ $summary['total_schedules'] }}</div></td>
            <td>Pertukaran Shift Disetujui<div class="num">{{ $summary['total_swaps_approved'] }}</div></td>
            <td>Total Hari Cuti Disetujui<div class="num">{{ $summary['total_leave_days'] }}</div></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>NIP</th>
                <th>Nama Pegawai</th>
                <th>Unit Kerja</th>
                @foreach($shifts as $shift)
                    <th class="text-center">Shift {{ $shift['name'] }}</th>
                @endforeach
                <th class="text-center">Total Jadwal</th>
                <th class="text-center">Tukar Shift</th>
                <th class="text-center">Cuti (Hari)</th>
                <th>Rincian Cuti</th>
                <th class="text-center">Sisa Saldo Cuti</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $i => $row)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $row['nip'] }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['department'] }}</td>
                    @foreach($shifts as $shift)
                        <td class="text-center">{{ $row['shift_breakdown'][$shift['name']] ?? 0 }}</td>
                    @endforeach
                    <td class="text-center"><strong>{{ $row['total_schedules'] }}</strong></td>
                    <td class="text-center">{{ $row['approved_swaps'] }}</td>
                    <td class="text-center"><strong>{{ $row['leave_days'] }}</strong></td>
                    <td>
                        @if(count($row['leave_breakdown']) > 0)
                            @foreach($row['leave_breakdown'] as $typeName => $days)
                                {{ $typeName }} ({{ $days }} hr)@if(!$loop->last), @endif
                            @endforeach
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-center">{{ $row['remaining_quota'] }} / {{ $row['allocated_quota'] }} hr</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 9 + count($shifts) }}" class="text-center">Tidak ada data pada periode yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen dihasilkan otomatis oleh SIMABS RSUD Cibabat pada {{ $generatedAt }}
    </div>
</body>
</html>
