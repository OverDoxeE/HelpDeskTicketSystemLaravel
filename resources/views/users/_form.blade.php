<label for="name">Imię i nazwisko</label>
<input id="name" name="name" type="text" value="{{ old('name', $user->name ?? '') }}" maxlength="255" autocomplete="name" required>

<label for="username">Login</label>
<input id="username" name="username" type="text" value="{{ old('username', $user->username ?? '') }}" minlength="3" maxlength="30" autocomplete="username" required>

<label for="email">E-mail</label>
<input id="email" name="email" type="email" value="{{ old('email', $user->email ?? '') }}" maxlength="255" autocomplete="email" required>

<label for="role">Rola</label>
<select id="role" name="role" required>
    @foreach (['USER' => 'USER — użytkownik', 'TECHNICIAN' => 'TECHNICIAN — technik', 'ADMIN' => 'ADMIN — administrator'] as $role => $label)
        <option value="{{ $role }}" @if (old('role', $user->role ?? 'USER') === $role) selected @endif>{{ $label }}</option>
    @endforeach
</select>

<label for="password">Hasło</label>
@if ($editing)
    <p>Pozostaw oba pola hasła puste, aby zachować obecne hasło.</p>
@endif
<input id="password" name="password" type="password" minlength="8" maxlength="255" autocomplete="new-password" @if (! $editing) required @endif>

<label for="password_confirmation">Powtórz hasło</label>
<input id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="255" autocomplete="new-password" @if (! $editing) required @endif>
