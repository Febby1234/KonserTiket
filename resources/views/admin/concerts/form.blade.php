@php($isEditing = isset($concert))

<form class="management-form" method="POST" action="{{ $isEditing ? route('admin.concerts.update', $concert) : route('admin.concerts.store') }}">
    @csrf
    @if ($isEditing)
        @method('PUT')
    @endif

    <label class="field">
        <span>Slug (ID konser)</span>
        <input name="slug" type="text" value="{{ old('slug', $concert->slug ?? '') }}" required maxlength="120" pattern="[A-Za-z0-9_-]+">
        @error('slug')<span class="input-error">{{ $message }}</span>@enderror
    </label>
    <label class="field">
        <span>Nama konser</span>
        <input name="title" type="text" value="{{ old('title', $concert->title ?? '') }}" required maxlength="255">
        @error('title')<span class="input-error">{{ $message }}</span>@enderror
    </label>
    <label class="field">
        <span>Tanggal acara</span>
        <input name="event_date" type="text" value="{{ old('event_date', $concert->event_date ?? '') }}" placeholder="Contoh: 13 Februari 2027" required maxlength="100">
        @error('event_date')<span class="input-error">{{ $message }}</span>@enderror
    </label>
    <label class="field">
        <span>Lokasi</span>
        <input name="venue" type="text" value="{{ old('venue', $concert->venue ?? '') }}" required maxlength="255">
        @error('venue')<span class="input-error">{{ $message }}</span>@enderror
    </label>
    <div class="fields-grid">
        <label class="field">
            <span>Harga reguler (Rp)</span>
            <input name="regular_price" type="number" min="1" max="999999999" value="{{ old('regular_price', $concert->regular_price ?? '') }}" required>
            @error('regular_price')<span class="input-error">{{ $message }}</span>@enderror
        </label>
        <label class="field">
            <span>Harga VIP (Rp)</span>
            <input name="vip_price" type="number" min="1" max="999999999" value="{{ old('vip_price', $concert->vip_price ?? '') }}" required>
            @error('vip_price')<span class="input-error">{{ $message }}</span>@enderror
        </label>
    </div>
    <label class="remember-option">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $concert->is_active ?? true))>
        <span>Tampilkan di form pemesanan</span>
    </label>
    @error('is_active')<span class="input-error">{{ $message }}</span>@enderror

    <div class="form-actions">
        <a class="secondary-button" href="{{ route('admin.concerts.index') }}">Batal</a>
        <button class="submit-button" type="submit">{{ $isEditing ? 'Simpan perubahan' : 'Tambah konser' }}</button>
    </div>
</form>
