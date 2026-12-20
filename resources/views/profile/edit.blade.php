<x-app-layout>
    <x-slot name="header">
        <h1 class="h2 mb-0">Thông tin tài khoản</h1>
    </x-slot>

    <div class="row g-4">
        <div class="col-12">
            <section class="card border-0 shadow-sm">
                <div class="card-body">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </section>
        </div>

        <div class="col-12">
            <section class="card border-0 shadow-sm">
                <div class="card-body">
                    @include('profile.partials.update-password-form')
                </div>
            </section>
        </div>

        <div class="col-12">
            <section class="card border-0 shadow-sm">
                <div class="card-body">
                    @include('profile.partials.delete-user-form')
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
