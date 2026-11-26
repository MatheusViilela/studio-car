<x-layouts::app :title="__('Dashboard')">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-8">
        <flux:heading size="xl" level="1">{{ __('Dashboard') }}</flux:heading>

        <div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-zinc-200 px-6 py-20 text-center dark:border-zinc-700">
            <flux:icon.camera class="size-10 text-zinc-300 dark:text-zinc-600" />
            <flux:heading size="lg">Seu estúdio está pronto</flux:heading>
            <flux:text class="max-w-sm">
                Em breve você vai cadastrar veículos e transformar as fotos do pátio em imagens de estúdio.
            </flux:text>
        </div>
    </div>
</x-layouts::app>
