{{--
    resources/views/skripsi/partials/navbar.blade.php

    Cara pakai di tiap halaman (skripsi/index, skripsi/staff, skripsi/koha):
    Ganti blok <div class="flex items-center gap-3 flex-wrap"> ... </div>
    yang berisi <a class="nav-link"> dengan baris di bawah ini:

        @include('skripsi.partials.navbar', ['active' => 'skripsi'])   // untuk index.blade.php
        @include('skripsi.partials.navbar', ['active' => 'staff'])     // untuk staff.blade.php
        @include('skripsi.partials.navbar', ['active' => 'koha'])      // untuk koha.blade.php
        @include('skripsi.partials.navbar', ['active' => 'monitoring']) // untuk monitoring.blade.php

    Variabel $active menentukan link mana yang diberi class "active".
--}}
<div class="flex items-center gap-3 flex-wrap">
    <a href="{{ url('/skripsi') }}" class="nav-link {{ ($active ?? '') === 'skripsi' ? 'active' : '' }}">
        Repositori Skripsi
    </a>
    <a href="{{ url('/staff') }}" class="nav-link {{ ($active ?? '') === 'staff' ? 'active' : '' }}">
        Kinerja Staff (Eprints)
    </a>
    <a href="{{ url('/koha') }}" class="nav-link {{ ($active ?? '') === 'koha' ? 'active' : '' }}">
        Aktivitas Pustakawan (Koha)
    </a>
    <a href="{{ url('/monitoring') }}" class="nav-link {{ ($active ?? '') === 'monitoring' ? 'active' : '' }}">
        Monitoring Terpadu
    </a>
</div>