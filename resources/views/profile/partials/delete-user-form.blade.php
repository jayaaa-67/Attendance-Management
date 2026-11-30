<section>
    <h2 class="h5 text-danger">Hapus Akun</h2>
    <p class="text-muted small mb-3">
        Akun akan dinonaktifkan dan tidak dapat digunakan lagi. Riwayat absensi tetap tersimpan.
    </p>

    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
        Hapus Akun
    </button>

    <div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post" action="{{ route('profile.destroy') }}">
                    @csrf
                    @method('delete')

                    <div class="modal-header">
                        <h2 class="modal-title h5" id="deleteAccountModalLabel">Hapus akun?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        <p class="small text-muted">
                            Masukkan kata sandi Anda untuk mengonfirmasi penonaktifan akun.
                        </p>

                        <x-input-label for="delete_password" value="Kata Sandi" />
                        <x-text-input
                            id="delete_password"
                            name="password"
                            type="password"
                            placeholder="Kata Sandi"
                            :class="$errors->userDeletion->has('password') ? 'is-invalid' : ''"
                            required
                            autocomplete="current-password"
                        />
                        <x-input-error :messages="$errors->userDeletion->get('password')" />
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Hapus Akun</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if ($errors->userDeletion->isNotEmpty())
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    new bootstrap.Modal(document.getElementById('deleteAccountModal')).show();
                });
            </script>
        @endpush
    @endif
</section>
