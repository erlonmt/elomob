@props(['title', 'description', 'columns', 'rows', 'empty'])

<section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
    <h2 class="text-xl font-bold text-slate-900">{{ $title }}</h2>
    <p class="mt-1 text-sm text-slate-600">{{ $description }}</p>
    @if (count($rows))
        <div class="mt-4 overflow-x-auto">
            <table aria-label="{{ $title }}" class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-700">
                    <tr>
                        @foreach ($columns as $column)
                            <th scope="col" class="px-3 py-2 font-semibold">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rows as $row)
                        <tr>
                            @foreach ($row as $value)
                                <td class="px-3 py-2 {{ $loop->first ? 'font-semibold text-slate-900' : 'tabular-nums text-slate-700' }}">{{ $value }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">{{ $empty }}</p>
    @endif
</section>
