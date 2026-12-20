<form method="POST" action="{{ route('tickets.update', $ticket) }}" class="status-form">
    @csrf
    @method('PUT')
    <label for="status-{{ $ticket->id }}">Status zgłoszenia</label>
    <select id="status-{{ $ticket->id }}" name="status" required>
        @foreach (['Nowe', 'W trakcie', 'Zamknięte'] as $status)
            <option value="{{ $status }}" @selected($ticket->status === $status)>{{ $status }}</option>
        @endforeach
    </select>
    <button type="submit">Zapisz</button>
</form>
