<!DOCTYPE html>
<html>

<head>
    <title>LAPORAN REKAP DATA KETIDAK HADIRAN PENDATANG BARU</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@200&display=swap" rel="stylesheet">
    <style>
        body {
            font-size: 10px;
            font-family: Arial, Helvetica, sans-serif;
        }

        table {
            border-collapse: collapse;
            padding: 1;
            width: 100%;
        }

        th,
        td {
            text-align: left;
            padding: 5px;
            border: 1px solid;
        }

        th {
            border: 1px solid;
        }

        /* .noborder table {
            border-bottom: 0;
        } */

        .noborder td {
            border-top: 0;
            border-bottom: 0;
            border-left: 0;
            padding: 4;
            border-right: 0;
        }

        .noborder th {
            border-top: 0.8;
            border-bottom: 0.8;
            border-left: 0;
            padding: 4;
            border-right: 0;
        }

        .text-bold {
            font-weight: bold;
        }

        .text-lg {
            font-size: 12px;
        }

        .text-sm {
            font-size: 8px;
        }

        .text-center {
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="text-bold text-lg">KAIROS MANADO</div>
    <div>a House of everyone</div>
    <div class="text-sm">Jl. Bethesda 4 N0. 18 Kel. Sario Kotabaru, Kec. Sario, Kota Manado, Propinsi Sulawesi Utara</div>
    <p>&nbsp;</p>
    <div class="text-center">
        <div class="text-lg text-bold">LAPORAN REKAP KETIDAK HADIRAN PENDATANG BARU</div>
        <div class="text-lg text-bold">{{ strtoupper($attendance_type->name) ?? null }}</div>
        <div class="text-lg">{{ $tanggal != '' ? \Carbon\Carbon::parse($tanggal)->format('d F Y') : '' }} s/d
            {{ $tanggal_akhir != '' ? \Carbon\Carbon::parse($tanggal_akhir)->format('d F Y') : '' }} </div>
    </div><br />

    <table class="noborder">
        <tr style="border-top: 1px solid; border-bottom: 1px solid;">
            <th>No</th>
            <th>Nama</th>
            {{-- <th>Absen</th> --}}
            <th>Jumlah<br />Ketidak hadiran</th>
        </tr>
        @foreach ($items as $i => $item)
            <tr>
                <td style="width: 5%">{{ ++$i }}</td>
                <td>{{ $item->nama_lengkap ?? null }}</td>
                {{-- <td>{{ $item->attendances[0]->attendance_type->name ?? null }}</td> --}}
                <td>{{ $item->absence_count }} minggu</td>
            </tr>
        @endforeach
    </table>
</body>

</html>
