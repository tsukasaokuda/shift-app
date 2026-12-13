<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-900">
            アカウント設定
        </h2>
    </x-slot>

    <div class="py-5 sm:py-10">
        <div class="mx-auto max-w-3xl space-y-5 px-4 sm:px-6 lg:px-8">

            {{-- アカウント情報 --}}
            <section class="rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="px-4 py-5 sm:px-6 sm:py-6">

                    <div class="mb-5">
                        <p class="text-xs font-medium text-gray-500">
                            ACCOUNT
                        </p>

                        <h3 class="mt-0.5 text-lg font-bold text-gray-900">
                            アカウント情報
                        </h3>

                        <p class="mt-1 text-sm leading-relaxed text-gray-500">
                            名前などのアカウント情報を確認・変更できます。
                        </p>
                    </div>

                    <div>
                        @include('profile.partials.update-profile-information-form')
                    </div>

                </div>
            </section>


            {{-- パスワード --}}
            <section class="rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="px-4 py-5 sm:px-6 sm:py-6">

                    <div class="mb-5">
                        <p class="text-xs font-medium text-gray-500">
                            PASSWORD
                        </p>

                        <h3 class="mt-0.5 text-lg font-bold text-gray-900">
                            パスワード変更
                        </h3>

                        <p class="mt-1 text-sm leading-relaxed text-gray-500">
                            ログインに使用するパスワードを変更できます。
                        </p>
                    </div>

                    <div>
                        @include('profile.partials.update-password-form')
                    </div>

                </div>
            </section>

        </div>
    </div>
</x-app-layout>