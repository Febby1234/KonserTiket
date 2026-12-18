import { createClient } from '@supabase/supabase-js';

const callbackElement = document.querySelector('#supabase-auth-callback');
if (callbackElement) {
    const status = document.querySelector('#supabase-callback-status');
    const finish = async () => {
        const callbackParams = new URLSearchParams(window.location.search || window.location.hash.slice(1));
        const callbackError = callbackParams.get('error_description') || callbackParams.get('error');
        if (callbackError) throw new Error(callbackError);

        const supabase = createClient(callbackElement.dataset.supabaseUrl, callbackElement.dataset.supabaseKey, {
            auth: { autoRefreshToken: true, detectSessionInUrl: true, persistSession: true },
        });
        const { data, error } = await supabase.auth.getSession();
        if (error) throw error;
        if (!data.session?.access_token) throw new Error('Login atau verifikasi belum selesai. Coba lagi atau minta tautan verifikasi baru.');

        const response = await fetch(callbackElement.dataset.sessionUrl, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': callbackElement.dataset.csrf },
            body: JSON.stringify({ access_token: data.session.access_token, refresh_token: data.session.refresh_token }),
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Sesi akun gagal dibuat.');
        window.location.assign(result.redirect);
    };

    finish().catch((error) => {
        console.error('Supabase callback failed.', error);
        status.textContent = error.message || 'Verifikasi gagal. Minta tautan baru lalu coba lagi.';
        const link = document.createElement('a');
        link.href = callbackElement.dataset.loginUrl;
        link.textContent = ' Kembali ke halaman masuk';
        status.append(link);
    });
}

document.querySelectorAll('[data-supabase-google-sign-in]').forEach((button) => {
    const status = button.parentElement.querySelector('[data-google-auth-error]');

    if (!button.dataset.supabaseUrl || !button.dataset.supabaseKey || !button.dataset.redirectUrl) {
        button.disabled = true;
        status.textContent = 'Login Google belum dikonfigurasi. Hubungi pengelola aplikasi.';
        status.hidden = false;
        return;
    }

    button.addEventListener('click', async () => {
        button.disabled = true;
        status.hidden = true;
        status.textContent = '';

        try {
            const supabase = createClient(button.dataset.supabaseUrl, button.dataset.supabaseKey, {
                auth: {
                    flowType: 'implicit',
                    autoRefreshToken: true,
                    detectSessionInUrl: true,
                    persistSession: true,
                },
            });
            const { error } = await supabase.auth.signInWithOAuth({
                provider: 'google',
                options: { redirectTo: button.dataset.redirectUrl },
            });

            if (error) {
                throw error;
            }
        } catch (error) {
            console.error('Google sign-in failed.', error);
            status.textContent = error instanceof Error ? error.message : 'Login Google gagal. Coba lagi.';
            status.hidden = false;
            button.disabled = false;
        }
    });
});

const bookingForm = document.querySelector('#booking-form');
const eventSelect = document.querySelector('#event-select');
const ticketQuantity = document.querySelector('#ticket-quantity');

const formatPrice = (amount) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(amount);

if (bookingForm && eventSelect && ticketQuantity) {
    const status = document.querySelector('#concert-sync-status');
    let realtimeConnected = false;
    let realtimeUnavailable = false;
    let refreshInterval = null;

    function updateSyncStatus() {
        if (realtimeConnected) {
            status.textContent = 'Daftar konser tersinkron langsung.';
        } else if (realtimeUnavailable) {
            status.textContent = 'Realtime tidak tersambung; sinkronisasi berkala aktif.';
        } else {
            status.textContent = 'Menghubungkan Supabase Realtime…';
        }
    }

    function startFallbackPolling() {
        if (refreshInterval !== null) return;

        refreshInterval = window.setInterval(() => {
            if (!document.hidden) refreshConcerts();
        }, 4000);
    }

    function stopFallbackPolling() {
        if (refreshInterval === null) return;

        window.clearInterval(refreshInterval);
        refreshInterval = null;
    }

    function getSelectedEvent() { return eventSelect.selectedOptions[0]; }
    function getTicketPrice() {
        const selectedEvent = getSelectedEvent();
        return Number(selectedEvent.dataset[bookingForm.elements.ticket_type.value === 'vip' ? 'vip' : 'regular'] || 0);
    }
    function updateOrderSummary() {
        const selectedEvent = getSelectedEvent();
        const hasEvent = Boolean(selectedEvent.value);
        const ticketPrice = hasEvent ? getTicketPrice() : 0;
        const quantity = Math.min(5, Math.max(1, Number(ticketQuantity.value) || 1));
        const ticketType = bookingForm.elements.ticket_type.value;
        const regularPrice = Number(selectedEvent.dataset.regular || 0);
        const vipPrice = Number(selectedEvent.dataset.vip || 0);
        document.querySelector('#regular-price').textContent = regularPrice > 0 ? formatPrice(regularPrice) : 'Pilih konser';
        document.querySelector('#vip-price').textContent = vipPrice > 0 ? formatPrice(vipPrice) : 'Pilih konser';
        document.querySelector('#summary-event-name').textContent = hasEvent ? selectedEvent.dataset.title : 'Konser pilihanmu';
        document.querySelector('#summary-event-date').textContent = hasEvent ? `${selectedEvent.dataset.date} · ${selectedEvent.dataset.venue}` : 'Pilih konser untuk melihat detail';
        document.querySelector('#summary-ticket').textContent = ticketType === 'vip' ? 'VIP' : 'Reguler';
        document.querySelector('#summary-price').textContent = hasEvent ? formatPrice(ticketPrice) : '—';
        document.querySelector('#summary-quantity').textContent = String(quantity);
        document.querySelector('#summary-total').textContent = hasEvent ? formatPrice(ticketPrice * quantity) : '—';
        document.querySelector('#quantity').textContent = String(quantity);
        ticketQuantity.value = String(quantity);
    }
    async function refreshConcerts() {
        try {
            const response = await fetch(bookingForm.dataset.eventsUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!response.ok) throw new Error(`Concert sync failed with HTTP ${response.status}`);
            const concerts = await response.json();
            if (!Array.isArray(concerts)) throw new Error('Concert sync returned an invalid response');
            const selectedSlug = eventSelect.value;
            const options = concerts.map((concert) => {
                const option = new Option(`${concert.title} — ${concert.venue}`, concert.slug);
                option.dataset.title = concert.title; option.dataset.date = concert.event_date; option.dataset.venue = concert.venue;
                option.dataset.regular = String(concert.regular_price); option.dataset.vip = String(concert.vip_price);
                option.selected = concert.slug === selectedSlug;
                return option;
            });
            const placeholder = new Option('Pilih konser', '', false, !options.some((option) => option.selected));
            placeholder.disabled = true; eventSelect.replaceChildren(placeholder, ...options);
            if (!options.some((option) => option.selected)) eventSelect.value = '';
            updateOrderSummary();
            updateSyncStatus();
        } catch (error) {
            console.error(error);
            status.textContent = 'Sinkronisasi gagal; data terakhir tetap ditampilkan.';
        }
    }

    function subscribeToConcertChanges() {
        const { supabaseUrl, supabaseKey } = bookingForm.dataset;
        if (!supabaseUrl || !supabaseKey) {
            realtimeUnavailable = true;
            updateSyncStatus();
            startFallbackPolling();
            return;
        }

        try {
            const supabase = createClient(supabaseUrl, supabaseKey, {
                auth: {
                    autoRefreshToken: false,
                    detectSessionInUrl: false,
                    persistSession: false,
                },
            });

            supabase.channel('public-concerts')
                .on('postgres_changes', { event: '*', schema: 'public', table: 'concerts' }, () => {
                    if (!document.hidden) refreshConcerts();
                })
                .subscribe((channelStatus) => {
                    if (channelStatus === 'SUBSCRIBED') {
                        realtimeConnected = true;
                        realtimeUnavailable = false;
                        stopFallbackPolling();
                        updateSyncStatus();
                    } else if (['CHANNEL_ERROR', 'TIMED_OUT', 'CLOSED'].includes(channelStatus)) {
                        console.error('Supabase Realtime subscription failed.', channelStatus);
                        realtimeConnected = false;
                        realtimeUnavailable = true;
                        updateSyncStatus();
                        startFallbackPolling();
                    }
                });
        } catch (error) {
            console.error('Supabase Realtime setup failed.', error);
            realtimeUnavailable = true;
            updateSyncStatus();
            startFallbackPolling();
        }
    }

    eventSelect.addEventListener('change', updateOrderSummary);
    bookingForm.querySelectorAll('input[name="ticket_type"]').forEach((input) => input.addEventListener('change', updateOrderSummary));
    document.querySelector('#decrease-quantity').addEventListener('click', () => { ticketQuantity.value = String(Math.max(1, Number(ticketQuantity.value) - 1)); updateOrderSummary(); });
    document.querySelector('#increase-quantity').addEventListener('click', () => { ticketQuantity.value = String(Math.min(5, Number(ticketQuantity.value) + 1)); updateOrderSummary(); });
    updateOrderSummary();
    refreshConcerts();
    subscribeToConcertChanges();
}
