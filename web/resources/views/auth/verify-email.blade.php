<x-guest-layout>
    <div class="mb-6">
        <h2 class="hd-page-title !text-[2.4rem]">E-postanızı Doğrulayın</h2>
        <p class="text-sm text-gray-500 mt-1">
            {{ __('Kayıt olduğunuz için teşekkürler! Başlamadan önce, size gönderdiğimiz bağlantıya tıklayarak e-posta adresinizi doğrular mısınız? E-postayı almadıysanız, memnuniyetle tekrar gönderebiliriz.') }}
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 text-sm font-medium text-emerald-700 bg-emerald-50 border-l-4 border-emerald-600 p-3">
            {{ __('Kayıt sırasında verdiğiniz e-posta adresine yeni bir doğrulama bağlantısı gönderildi.') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="hd-btn-primary">
                {{ __('Doğrulama E-postasını Tekrar Gönder') }}
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-gray-500 hover:text-navy-900 underline">
                {{ __('Çıkış Yap') }}
            </button>
        </form>
    </div>
</x-guest-layout>
