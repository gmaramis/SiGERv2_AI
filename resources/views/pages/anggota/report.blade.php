<!DOCTYPE html>
<html>

<head>
    <title>LAPORAN DATA ANGGOTA JEMAAT</title>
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
        <div class="text-lg text-bold">LAPORAN REKAP DATA ANGGOTA JEMAAT</div>
        {{-- <div class="text-lg">{{ $tanggal != '' ? $tanggal : '' }} s/d {{ $tanggal_akhir != '' ? $tanggal_akhir : '' }} </div> --}}
    </div><br />

    <table class="noborder">
        <tr style="border-top: 1px solid; border-bottom: 1px solid;">
            <th>No</th>
            <th>Nama</th>
            <th>Tempat/Tgl. Lahir</th>
            <th>Pekerjaan</th>
            <th>Status Nikah</th>
            <th>Pendidikan Akhir</th>
        </tr>
        @foreach ($items as $i => $item)
            <tr>
                <td style="width: 5%">{{ ++$i }}</td>
                <td>{{ $item->nama ?? null }}</td>
                <td>{{ $item->tempat_lahir ?? null }}, {{ \Carbon\Carbon::parse($item->tgl_lahir)->format('d F Y') ?? null }}</td>
                <td>{{ $item->pekerjaan ?? null }}</td>
                <td>{{ $item->status_nikah ?? null }}</td>
                <td>{{ $item->pend_akhir ?? null }}</td>
            </tr>
        @endforeach
    </table>
</body>

</html>
