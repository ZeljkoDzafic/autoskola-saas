<div class="max-w-4xl mx-auto py-10">
    <h1 class="text-2xl font-bold mb-6">Studentski portal</h1>
    @if ($student)
        <p>Dobrodošli, {{ $student->first_name }} {{ $student->last_name }}</p>
        <p>Email: {{ $student->email }}</p>
    @else
        <p class="text-red-500">Nema pronađenog polaznika za ovaj nalog.</p>
    @endif
</div>
