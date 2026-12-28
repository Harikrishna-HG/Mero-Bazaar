@props(['account'])

<x-form.input name="name" label="Name" :value="$account->name" required maxlength="120" />
<x-form.input name="email" label="E-mail" type="email" :value="$account->email" required maxlength="190" />
<x-form.input name="phone" label="Phone" type="tel" :value="$account->phone" />
{{ $slot }}
<x-form.input name="password" label="{{ $account->exists ? 'New password' : 'Password' }}" type="password" autocomplete="new-password" :required="! $account->exists" :help="$account->exists ? 'Leave empty to keep the current password.' : null" />
<x-form.input name="password_confirmation" label="Repeat password" type="password" autocomplete="new-password" :required="! $account->exists" />
<x-form.checkbox name="is_active" label="Can log in" :checked="$account->is_active" />
