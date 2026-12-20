<section>
    <header>
        <h2 class="h4">
            {{ __('Delete Account') }}
        </h2>

        <p class="text-secondary">
            Khi xóa tài khoản, nhật ký sản xuất đã ghi nhận vẫn được giữ để bảo toàn hồ sơ; thông tin người ghi sẽ được gỡ liên kết.
        </p>
    </header>

    <x-danger-button
        data-bs-toggle="modal"
        data-bs-target="#confirm-user-deletion"
    >{{ __('Delete Account') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="modal-content">
            @csrf
            @method('delete')

            <div class="modal-header">
                <h2 class="modal-title fs-5" id="confirm-user-deletion-title">
                    {{ __('Are you sure you want to delete your account?') }}
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <div class="modal-body">
                <p>Nhật ký sản xuất sẽ được giữ lại nhưng không còn gắn với tài khoản này. Nhập mật khẩu để xác nhận xóa tài khoản.</p>
                <x-input-label for="password" value="{{ __('Password') }}" class="visually-hidden" />
                <x-text-input id="password" name="password" type="password" placeholder="{{ __('Password') }}" />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="modal-footer">
                <x-secondary-button data-bs-dismiss="modal">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    {{ __('Delete Account') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
