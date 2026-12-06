<div class="max-w-md mx-auto py-10">
    <h1 class="text-2xl font-bold mb-6">Prijava polaznika</h1>
    <form wire:submit.prevent="login">
        <div class="mb-4">
            <label class="block text-sm font-medium">Email</label>
            <input type="email" wire:model="email" class="mt-1 block w-full border rounded p-2" required />
            @error('email') <span class="text-red-500 text-sm">{{ $message }}</span>@enderror
        </div>
        <div class="mb-6">
            <label class="block text-sm font-medium">Lozinka</label>
            <input type="password" wire:model="password" class="mt-1 block w-full border rounded p-2" required />
        </div>
        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded">Prijavi se</button>
    </form>
</div>
