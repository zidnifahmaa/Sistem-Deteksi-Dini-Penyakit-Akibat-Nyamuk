<div class="card" @if(!empty($cardStyle)) style="{{ $cardStyle }}" @endif>
    <h3 style="font-size:14px;margin-bottom:16px;">{{ $judulTren ?? 'Tren Laporan Bulanan' }}</h3>
    <div class="trend">
        @foreach ($tren as $t)
            <div class="bar-col">
                <div class="bar" style="height: {{ $t['tinggi'] }}%;" title="{{ $t['jumlah'] }} laporan">
                    <span class="bar-value">{{ $t['jumlah'] }}</span>
                </div>
                <span class="bar-label">{{ $t['label'] }}</span>
            </div>
        @endforeach
    </div>
</div>
