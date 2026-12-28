<x-account-layout title="Profile">
    <h1 class="text-xl font-extrabold">Profile</h1>
    <div class="mt-5 space-y-5">
        <div class="card p-5 sm:p-6"><div class="max-w-xl">@include('profile.partials.update-profile-information-form')</div></div>
        <div class="card p-5 sm:p-6"><div class="max-w-xl">@include('profile.partials.update-password-form')</div></div>
        <div class="card p-5 sm:p-6"><div class="max-w-xl">@include('profile.partials.delete-user-form')</div></div>
    </div>
</x-account-layout>
