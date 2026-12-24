<table class="table table-bordered tindak-lanjut">
    <thead>
        <tr>
            <th style="width: 5%;">No</th>
            <th>Uraian</th>
            <th style="width: 28%;">Penanggung Jawab</th>
            <th style="width: 20%;">Tenggat</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($baris as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item['uraian'] }}</td>
                <td>{{ $item['penanggung_jawab'] ?: '-' }}</td>
                <td>{{ $item['tenggat'] ? \Carbon\Carbon::parse($item['tenggat'])->locale('id')->isoFormat('D MMMM YYYY') : '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
