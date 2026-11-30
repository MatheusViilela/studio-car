<x-layouts::auth title="Convite indisponível">
    <div class="flex flex-col gap-6 text-center">
        <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800">
            <flux:icon.link-slash class="size-6 text-zinc-500" />
        </div>

        <x-auth.header title="Este convite não está mais disponível" description="O link expirou, foi revogado ou já foi usado para criar uma conta. Peça um novo link para quem te convidou." />

        <div class="flex flex-col gap-2">
            <flux:button :href="route('login')" variant="primary" class="w-full">Já tenho conta</flux:button>
        </div>
    </div>
</x-layouts::auth>
